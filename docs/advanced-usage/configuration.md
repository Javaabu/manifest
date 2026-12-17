---
title: Configuration
sidebar_position: 5
---

You can use manifest without configuring anything. If you do want to change something, publish the config file:

```bash
php artisan vendor:publish --tag="manifest-config"
```

| Option | Default | What it does |
| --- | --- | --- |
| `inject` | `true` | Inject required styles before `</head>` and scripts before `</body>` in HTML responses. With `false`, only the [directives](../basic-usage/loading-assets#placing-assets-yourself) print assets. Directives are filled either way. |
| `overrides_path` | `null` (`resources/vendor`) | Where apps [override](../basic-usage/overriding-assets) package files: `{overrides_path}/{package}/{path}`. An absolute path. |
| `discovery_path` | `null` (`bootstrap/cache/manifest.json`) | Where `manifest:discover` writes the file the Vite plugin reads. An absolute path. Change the plugin's `discovery` option to match. |
| `frontend` | `null` (detected) | The app's Inertia frontend, for packages with pages for several: `'react'`, `'vue'` or `'svelte'`. `null` uses the one whose Inertia adapter is in `package.json`. See [Choosing the frontend](../basic-usage/inertia-pages#choosing-the-frontend). |
| `dist` | `'auto'` | When to use packages' [prebuilt assets](./prebuilt-assets): `'auto'` (when the app's build doesn't have the asset), `'always'` or `'never'`. |
| `dist_url` | `'vendor/manifest'` | The URL path prebuilt files are served from, and published to under `public/`. |

You won't find Vite's own settings here. The build directory, hot file, CSP nonce, integrity key and asset URLs all come from Laravel's `Vite` (`Vite::useBuildDirectory()`, `Vite::useCspNonce()`, …), so whatever you've set there applies to package assets too.

# Vite plugin options

See [Vite](../basic-usage/vite#options): `discover`, `discovery` and `input`.
