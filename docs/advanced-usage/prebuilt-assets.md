---
title: Prebuilt assets
sidebar_position: 2
---

Some apps don't build with Vite, and others have just installed a package and haven't rebuilt yet. So that your package works for them too, you can ship its assets already built. Build them with the [`packageBuild()` preset](./building-a-package#6-prebuilt-assets-optional) and register the folder:

```php
$package->dist();            // resources/../dist
$package->dist('../build');  // relative to the resources folder
```

The folder must have a Vite manifest, at `.vite/manifest.json` (where Vite 5+ writes it) or `manifest.json`. Its keys are the registered entries (`js/filter-bar.ts`), as the preset writes them. Keys relative to the package root (`resources/js/filter-bar.ts`) work too.

# When they're used

That's up to the app's `manifest.dist` setting, which is applied to each asset separately:

| Value | Uses the package's prebuilt files |
| --- | --- |
| `auto` (default) | when the app's Vite isn't running hot and its build (`public/build/manifest.json`) doesn't have the asset |
| `always` | whenever the package has the asset prebuilt |
| `never` | never; a missing asset is Vite's usual error |

If the app [overrides](../basic-usage/overriding-assets) an asset, it always comes from the app's Vite.

In practice, `auto` does what you'd hope. An app with the Vite plugin builds everything itself, and an app without it, or one that has installed a package since its last build, still gets working pages.

Tags for prebuilt files go through the same Vite code as the app's: CSP nonce, integrity, preloading, tag attributes and `Vite::createAssetPathsUsing()` all apply. File names are hashed, so they're safe to cache forever.

# Where they're served from

Prebuilt files have the same URL whether or not you publish them:

```
/vendor/manifest/{package}/assets/filter-bar-4kD8s1.js
```

- **Published**, with `php artisan vendor:publish --tag=manifest-dist` (or `--tag=manifest-dist-{package}`), they're copied to `public/vendor/manifest/{package}`, and the web server serves them directly. This is faster, so do it in production, as part of your deploy.
- **Not published**, a route at the same URL serves them from the package, with `Cache-Control: public, max-age=31536000, immutable`. It only serves files inside the package's dist folder.

Change the URL with `manifest.dist_url`:

```php
'dist_url' => 'assets/packages',   // /assets/packages/{package}/...
```

With route caching, the route is part of the cache like any other package route.

The file names change when a package is updated, so you'll need to publish them again. Composer can do that for you:

```json
"scripts": {
    "post-update-cmd": [
        "@php artisan vendor:publish --tag=laravel-assets --ansi --force",
        "@php artisan vendor:publish --tag=manifest-dist --ansi --force"
    ]
}
```

# Bundling

Apps without Vite load these files as they are, with nothing to resolve their imports, so the preset bundles everything in. Only leave a module out (`external`) if the page provides it another way, such as an import map:

```js
packageBuild({ input: ["js/editor.ts"], external: ["vue"] })
```
