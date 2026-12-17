# Changelog

All notable changes to `javaabu/manifest` are documented in this file.

## Unreleased

## v1.0.0-alpha.3 - 2026-12-17

- Packages can ship Inertia pages for several frontends under the same names: `->pages(['react' => ..., 'vue' => ...])`. The app's frontend is detected from its Inertia adapter in `package.json`, or set with `manifest.frontend`, and `->npm(..., frontend: 'react')` declares what each one's pages need.
- Overrides apply to stylesheets that other stylesheets load with `@import`, `@use` or `@forward`, not only to entries and files imported from JavaScript.
- When discovery fails and Vite falls back to the existing file, the warning includes the command's output.
- Registering a package name again from another folder throws, instead of ignoring the second folder.
- [How it works](docs/advanced-usage/how-it-works.md) has a sequence diagram of a request, from components requiring assets to the injected tags.

## v1.0.0-alpha.2 - 2026-12-16

- Under Octane, required assets are recorded in the request's sandbox, so they're injected into the request that required them and don't leak into the next one (#18).
- `manifest:types` writes correct paths for a `baseUrl` of `.`, `./` or one starting with `./` or containing `..`, and for a `--path` starting with `./` (#18).
- `manifest:types` keeps empty objects in `tsconfig.json` as `{}` instead of rewriting them as `[]` (#18).
- `@javaabu/manifest` is published to npm, with provenance, from the same release tags as the Composer package.
- The Vite plugin finds which package a file belongs to with a folder lookup instead of comparing every import with every package, and only calls its `load` hook for the pages module. With 100 packages, a 1,000-module build drops from 1.6 s to 0.3 s.
- When Vite runs outside its root, the plugin no longer fails before reading the config, and warns if packages' Vite plugins weren't loaded from the root.
- Rendering tags checks once per package whether the app has an overrides folder for it, instead of checking twice per asset for an override file.

## v1.0.0-alpha.1 - 2026-11-24

Initial development of v1.0:

- Asset registration for package service providers: CSS, Sass, JS, TS, React and Vue entries, dependencies across packages, npm dependencies, import aliases, Inertia pages and prebuilt dist.
- Automatic injection of required assets into HTML responses, `#[RequiresAssets]`, `DeclaresAssets` and `@manifestRequire`, and the `@manifestStyles` / `@manifestScripts` directives.
- A Vite plugin that discovers packages, builds their assets, resolves `@javaabu/<pkg>` imports and applies single-file overrides.
- `resolvePage()` for Inertia React and Vue apps, and generated TypeScript types for package pages.
- Prebuilt assets for apps without Vite, served from `/vendor/manifest/{package}` and publishable.
- `manifest:list`, `manifest:check`, `manifest:discover`, `manifest:types` and `manifest:override`, in English and Dhivehi.
- `packageBuild()`, a Vite preset for building a package's dist.
- `Manifest::fake()` with assertions for tests.
- `assertInertia()` finds package pages on inertia-laravel v3 as well as v2 (#15).
- Injecting assets keeps the response's view, so `assertViewIs()` and `assertViewHas()` work in Blade apps (#16).
- `npm(..., for: 'pages')` scopes dependencies to Inertia pages and alias imports, and `manifest:check` only checks them when the app uses Inertia (or `--scope=pages`), so Blade apps can run it in CI (#17).
- `->vitePlugin($module, $options)` registers a package's Vite plugin, which `manifest()` runs, so apps don't add one plugin per package to `vite.config.js`. Apps configure or turn them off with `manifest({ plugins: { pkg: {...} | false } })` (#14).
