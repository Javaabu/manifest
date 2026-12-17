---
title: How it works
sidebar_position: 8
---

You don't need any of this to use manifest. It's here for when you're debugging something, or you're just curious about what happens behind the scenes.

# Registration

`registerAssets()` uses `callAfterResolving(Manifest::class)`, so a package's callback runs when the `Manifest` singleton is first made, whichever order providers load in. `Package` validates names and entry types as you call it.

# A request, end to end

A Blade request goes through two phases. While the view renders, components and directives only record which assets the page needs. Once the response is built, the `InjectAssets` middleware turns that list into tags. In this example, a page renders `<x-filter-bar />`, which requires `filters::filter-bar`, and that asset depends on `filters::filters`:

![Sequence diagram of one request. While the view renders, @manifestStyles prints a placeholder, and the component calls Manifest::requireFor(), which resolves dependencies and adds both assets to AssetRequirements. Afterwards InjectAssets calls Injector::inject(), which fills the placeholders (scoped ones first), gets the tags from TagRenderer and Laravel's Vite, injects what's left before </head> and </body>, and the middleware flushes the requirements.](./img/request-lifecycle.svg)

Directives print placeholders instead of tags because the layout's `<head>` usually renders before the components in the body have declared what they need. The sections below cover each step.

# Requirements

What a request needs lives in `AssetRequirements`, a **scoped** binding, so it resets between requests under Octane and queue workers. Requiring an asset resolves it with its dependencies straight away (a depth-first walk, which detects cycles), so mistakes throw on the line that caused them. `Manifest` itself is a singleton holding the registry, but it resolves `AssetRequirements` (and the `Injector` behind `renderStyles()` and `renderScripts()`) from the current container on every call, so under Octane each request's sandbox gets its own requirements and nothing leaks into the next request.

Blade class components are hooked in two places: a container `afterResolving` callback, and a Blade precompiler that adds `requireFor($component)` right after the component is made. The second is needed because Blade only uses the container when some constructor arguments are missing. Run `php artisan view:clear` after installing manifest if you have compiled views.

# Rendering

`@manifestStyles` and `@manifestScripts` print placeholders (`<!--[manifest:styles:*]-->`). The `InjectAssets` middleware is pushed onto the global middleware stack. After the response is built, it fills the placeholders: scoped ones first, in document order, then catch-alls. With `inject` on, it puts what's left before `</head>` and `</body>`. It keeps the response's original view, so Laravel's view assertions still work. Because it's middleware, rendering errors (an unknown asset, a missing Vite manifest) go through the exception handler like any other error.

Each batch of tags is printed by a clone of the app's `Illuminate\Foundation\Vite`, with each asset's entry path relative to the app root as the entrypoint. That's what Vite's build manifest is keyed by. Prebuilt assets use `DistVite`, a subclass that reads the package's own manifest and copies the app's Vite settings. To find overrides, `TagRenderer` checks once per package per request whether the app has an overrides folder for it, and only checks for the asset's file when it does.

# The Vite plugin

`manifest:discover` writes `bootstrap/cache/manifest.json`:

```json
{
  "version": 1,
  "frontends": ["react"],
  "packages": {
    "filters": {
      "path": "vendor/javaabu/filters/resources",
      "alias": "@javaabu/filters",
      "js": "js",
      "pages": "js/Pages",
      "pageFrontends": [],
      "dist": "../dist",
      "overrides": "resources/vendor/filters",
      "dependencies": { "@javaabu/onu": "^1.0" },
      "peerDependencies": { "react": "^19.0" },
      "vitePlugins": [{ "module": "../dist/vite.js", "options": { "watch": ["lang"] } }]
    }
  },
  "assets": [
    {
      "id": "filters::filter-bar",
      "package": "filters",
      "name": "filter-bar",
      "type": "ts",
      "entry": "js/filter-bar.ts",
      "input": "vendor/javaabu/filters/resources/js/filter-bar.ts",
      "dependencies": ["filters::filters"]
    }
  ]
}
```

`frontends` is `manifest.frontend`, or every frontend with an Inertia adapter in `package.json`. For a package with a pages folder per frontend, `pageFrontends` lists them, and `pages` is the folder for the app's, or `null` when there isn't one or `frontends` has several. PHP makes this choice once and writes it down, so the plugin, the generated types and Inertia's page checks can't disagree.

`manifest()` returns its plugin and a promise-like of the packages' plugins. Vite awaits it while it flattens the config's plugins, before it says what its root is, so this runs discovery from the current directory (and `configResolved` warns when that wasn't the root and packages register Vite plugins). It imports each package's `vitePlugins` module and calls its default export with the options, the app's `plugins` settings merged in.

The plugin (`enforce: "pre"`):

- `config`: runs discovery (unless the package plugins already have, from the same root), and adds package and override folders to `server.fs.allow`.
- `configResolved`: warns about failed discovery, package plugins discovered outside the root, aliases that shadow npm packages, `plugins` settings for unknown packages, package plugins also added in `vite.config.js`, and packages without pages for the app's frontend. It also wraps `config.createResolver()`, which Vite uses for stylesheets' `@import`, `@use` and `@forward`, because those never reach `resolveId`. The same override rules then apply to them.
- `options`: in a client build, adds every asset's entry to Rollup's `input`, with overrides checked at build time (the same rule PHP applies at request time).
- `resolveId` (Vite calls it for every import in the app, so it finds a file's package by looking its folders up in a map of package and override folders, not by comparing it with every package):
  - `@javaabu/{pkg}[/path]` maps to the package's JS folder, then overrides apply.
  - Relative imports from package files are overridden.
  - Relative imports from override files resolve as if from the package's copy.
  - Bare imports from package files resolve from the app root.
- `load` (with a hook filter, so Vite only calls it for this module): the `virtual:javaabu-manifest/pages` module, with lazy `import.meta.glob()`s over each package's pages folder and its overrides, and why other packages' pages aren't available.
- `writeBundle`: rewrites manifest keys of symlinked packages (`../filters/resources/...`) to `vendor/...`.

# Paths

Every path PHP writes or compares is relative to the app root. Symlinked packages make that harder than it sounds, because PHP's `__DIR__` gives you their real path, outside the app. That's why `relativeToBase()` maps it back to `vendor/{name}` using `vendor/composer/installed.json`.
