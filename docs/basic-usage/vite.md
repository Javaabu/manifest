---
title: Vite
sidebar_position: 3
---

With the Vite plugin, your packages' assets are built along with your own, and you can import packages' JavaScript in your code. There's nothing extra to install, because the plugin comes inside the Composer package, at `vendor/javaabu/manifest/dist/vite.js`.

```js
// vite.config.js
import react from "@vitejs/plugin-react"
import vue from "@vitejs/plugin-vue"
import laravel from "laravel-vite-plugin"
import { defineConfig } from "vite"
import manifest from "./vendor/javaabu/manifest/dist/vite.js"

export default defineConfig({
  plugins: [
    laravel({ input: ["resources/css/app.css", "resources/js/app.tsx"], refresh: true }),
    manifest(),
    react(),
    vue(),
  ],
})
```

# What it does

- **Finds the packages.** On start it runs `php artisan manifest:discover`, which writes every registered package and asset to `bootstrap/cache/manifest.json`.
- **Builds every registered asset.** Each style and script entry is added to the build's inputs, so `npm run build` puts them in `public/build/manifest.json`, where Laravel looks for them. Your own `input` can be a string, an array or an object; the entries are added to it. SSR builds (`vite build --ssr`) are left alone.
- **Serves them in development.** With `npm run dev`, Laravel points the tags at the dev server, and package files hot reload like your own. The plugin allows Vite to serve package folders, including packages symlinked from outside the app.
- **Resolves package imports.** `@javaabu/filters` and `@javaabu/filters/...` resolve to the package's JS folder (see [`js()`](./registering-assets#js-for-apps-to-import)).
- **Applies overrides.** An app's copy of a package file in `resources/vendor/{package}/...` is used wherever the package uses that file. See [Overriding assets](./overriding-assets).
- **Shares the app's npm packages.** Bare imports in package files (`react`, `vue`, `@javaabu/onu`) resolve from the app's `node_modules`, so there's a single copy of React or Vue even when a package lives outside the app.
- **Provides `@javaabu/manifest/inertia`** for [Inertia pages](./inertia-pages).
- **Runs packages' Vite plugins.** Some packages need a Vite plugin of their own. `manifest()` runs those for you, so you don't have to add one to `vite.config.js` for each package.

# Options

```js
manifest({
  discover: true,
  discovery: "bootstrap/cache/manifest.json",
  input: true,
  plugins: {},
})
```

| Option | Default | What it does |
| --- | --- | --- |
| `discover` | `true` | Run `php artisan manifest:discover` when Vite starts. A string runs that command instead, in the Vite root, such as `"sail artisan manifest:discover"` or `"docker compose exec -T app php artisan manifest:discover"`. `false` only reads the existing file. When the command fails, the plugin falls back to the existing file with a warning that includes the command's output, or stops with an error if there isn't one. |
| `discovery` | `"bootstrap/cache/manifest.json"` | The discovery file, relative to the Vite root. Change it together with `manifest.discovery_path`. |
| `input` | `true` | Add every registered asset to the build. With `false`, list them yourself: `inputs()` on what `manifest()` returns lists them. |
| `plugins` | `{}` | Packages' Vite plugins, by package name: `false` doesn't run that package's plugins, and an object is merged over the options the package registered, such as `{ "js-localization": { command: "./vendor/bin/sail artisan lang:js --stdout" } }`. |

```js
const assets = manifest({ input: false })

export default defineConfig({
  plugins: [laravel({ input: ["resources/js/app.js", ...assets.inputs()] }), assets],
})
```

If Vite hasn't run discovery yet, `inputs()` runs it from the current directory.

`manifest()` returns an array: its own plugin (also at `.plugin`), then the packages' plugins. Vite flattens it, so use it as one plugin. Packages' plugins are found by running discovery from the directory Vite runs in, before Vite applies a `root` from the config. Run Vite from the app root: when it runs elsewhere, packages' assets and imports still work, but the plugin warns that their Vite plugins weren't loaded from the root.

# Discovery

```bash
php artisan manifest:discover
```

You'll rarely need to run this yourself. It already runs:

- when Vite starts (the `discover` option),
- after `php artisan package:discover`, which Laravel apps run on every `composer install`, `update` and `dump-autoload`. It runs in a fresh process, so newly installed packages are included.

The exception is when you build somewhere without PHP. In that case, run it beforehand, copy `bootstrap/cache/manifest.json` into the build, and set `discover: false`.

The paths in the file are relative to the app's root, so it doesn't matter if PHP runs in a container and Node runs on your machine.

# Docker and Sail

If PHP only runs in a container, tell the plugin how to reach artisan:

```js
manifest({ discover: "./vendor/bin/sail artisan manifest:discover" })
```

# Path repositories

When you're working on a package locally, you'll often install it from a Composer `path` repository, which symlinks it into `vendor/`. This works without any extra setup. The plugin resolves the package's imports from the app, allows Vite to serve the real folder, and writes the build manifest with the `vendor/...` paths Laravel looks up.

# Without Vite

If you don't use Vite, or your build doesn't include a package's asset yet, manifest falls back to the package's [prebuilt assets](../advanced-usage/prebuilt-assets) when the package has them.
