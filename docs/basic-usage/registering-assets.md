---
title: Registering assets
sidebar_position: 1
---

You register your package's assets in its service provider. Add the `RegistersAssets` trait, then tell it your package's name and where its `resources` folder is:

```php
<?php

namespace Javaabu\Filters;

use Illuminate\Support\ServiceProvider;
use Javaabu\Manifest\Concerns\RegistersAssets;
use Javaabu\Manifest\Package;

class FiltersServiceProvider extends ServiceProvider
{
    use RegistersAssets;

    public function boot(): void
    {
        $this->registerAssets('filters', __DIR__ . '/../resources', function (Package $package) {
            $package
                ->style('filters', 'css/filters.css')
                ->script('filter-bar', 'js/filter-bar.ts', depends_on: ['filters', 'forms::select'])
                ->react('date-range', 'js/date-range.tsx', depends_on: ['filter-bar'])
                ->js()
                ->pages()
                ->npm(['@javaabu/onu' => '^1.0'], peer_dependencies: ['react' => '^19.0']);
        });
    }
}
```

You can call `registerAssets()` from either `register()` or `boot()`, and it doesn't matter which order the providers load in, because the callback only runs when the manifest is first used. Remember to add `javaabu/manifest` to the `require` section of your package's `composer.json`.

If you'd rather not use the trait, use the facade from `boot()`:

```php
use Javaabu\Manifest\Facades\Manifest;

Manifest::package('filters', __DIR__ . '/../resources')
    ->style('filters', 'css/filters.css');
```

Call `Manifest::package('filters')` again without the path and you get the same package back. That's handy for adding assets later, such as optional ones behind a feature check.

Each package needs its own name. If a name is already registered from a different folder, manifest throws an `InvalidAssetException` that shows both folders.

# Names

Every asset's name starts with its package, the same way Laravel's views do: `filters::filter-bar` is the `filter-bar` asset of the `filters` package. Package names are lowercase letters, numbers and dashes. Asset names may also contain dots and slashes (`forms::inputs/select`). Names are unique within a package, so a style and a script can't share one.

# Asset types

You don't have to say what type an asset is. Manifest works it out from the file's extension:

| Method | Extensions | Printed as |
| --- | --- | --- |
| `style($name, $entry)` | `.css`, `.scss`, `.sass` | `<link rel="stylesheet">` in `<head>` |
| `script($name, $entry)` | `.js`, `.mjs`, `.ts`, `.mts`, `.jsx`, `.tsx`, `.vue` | `<script type="module">` before `</body>` |
| `react($name, $entry)` | any script extension | a script, marked as needing React |
| `vue($name, $entry)` | any script extension | a script, marked as needing Vue |

`react()` and `vue()` print the same tag as `script()`. The difference is that they let [`manifest:check`](../advanced-usage/building-a-package#npm-dependencies) know that the app needs `react`, `react-dom` and `@vitejs/plugin-react`, or `vue` and `@vitejs/plugin-vue`. In the same way, registering a Sass file tells it the app needs `sass`.

Entries are paths relative to the folder you passed to `registerAssets()`. If you register a script as a style, or the other way round, you'll get an exception.

## A script's own CSS

A script can import its CSS:

```ts
// resources/js/select.ts
import "./select.css"
import TomSelect from "tom-select"

document.querySelectorAll<HTMLSelectElement>("[data-select]").forEach((element) => new TomSelect(element))
```

Vite prints the `<link>` for an imported stylesheet next to the script, which can be too late for some styles. If the CSS has to be in `<head>` before the page is first drawn, register it as its own style and make the script depend on it.

# Dependencies

If an asset needs others to load before it, list them in `depends_on`. Use the plain name for assets in your own package, and `package::name` for assets in another:

```php
$package
    ->style('base', 'css/base.css')
    ->script('filter-bar', 'js/filter-bar.ts', depends_on: ['base', 'forms::select']);
```

Requiring `filters::filter-bar` loads `filters::base`, then `forms::select` (and whatever it depends on), then `filters::filter-bar`, each once. If a dependency doesn't exist, or two assets depend on each other, you'll get a clear error when the page renders.

You don't need a dependency just because a script imports another package's code (`import { select } from '@javaabu/forms-blade'`), since Vite takes care of imports. Add one when the order of the tags on the page matters, as it does for stylesheets, or scripts that set up globals.

# Several at once

```php
$package
    ->styles([
        'base' => 'css/base.css',
        'print' => 'css/print.css',
    ])
    ->scripts([
        'filter-bar' => 'js/filter-bar.ts',
        'date-range' => ['js/date-range.ts', ['filter-bar']],
    ]);
```

# HTML attributes

You can add extra attributes to an asset's tag:

```php
$package->script('editor', 'js/editor.ts', attributes: ['data-turbo-track' => 'reload']);
```

App-wide attributes from `Vite::useScriptTagAttributes()` and `Vite::useStyleTagAttributes()` apply too.

# JS for apps to import

`js()` makes the package's JS folder importable in the app's code, as `@javaabu/{name}`:

```php
$package->js();                          // resources/js as @javaabu/filters
$package->js('ts');                      // resources/ts as @javaabu/filters
$package->js('js', '@acme/filters');     // a different alias
$package->alias('@javaabu/forms-blade'); // only change the alias
```

```ts
import { FilterBar } from "@javaabu/filters"
import { useFilters } from "@javaabu/filters/hooks/use-filters"
```

Watch out for aliases that are also the name of an npm package. For example, javaabu/forms (Blade) shouldn't use `@javaabu/forms`, because that's the React library's name on npm. If an app installs both, your alias wins and the Vite plugin shows a warning, so it's best to pick a different alias.

# Inertia pages

`pages()` registers the folder of the package's Inertia pages (`resources/js/Pages` by default). `resources/js/Pages/Reports/Show.tsx` renders as `filters::Reports/Show`:

```php
$package->pages();
$package->pages('js/Inertia/Pages');
$package->pages(['react' => 'js/Pages/React', 'vue' => 'js/Pages/Vue']); // the app's frontend decides
```

See [Inertia pages](./inertia-pages).

# npm dependencies

The app's Vite builds your package's code, so whatever your code imports from npm has to be installed in the app. Declare what you use, so app developers can find out what to install:

```php
$package->npm(
    ['tom-select' => '^2.4', '@javaabu/onu' => '^1.0'],
    peer_dependencies: ['react' => '^19.0'],
);
```

The app has to install both kinds. Use peer dependencies for packages that must be shared with the app's own code, such as React and Vue, where having two copies causes trouble. `php artisan manifest:check` then tells the app developer what's missing. See [Building a package](../advanced-usage/building-a-package).

Some packages may only be needed by your Inertia pages, or by the code apps import through your alias. Declare those with `for: 'pages'`, so Blade apps aren't asked to install things they'll never use. See [Pages-only dependencies](../advanced-usage/building-a-package#pages-only-dependencies). With `frontend: 'react'` (or `'vue'`, `'svelte'`), only apps on that frontend are asked for them.

# Prebuilt assets

`dist()` points at a folder of prebuilt assets, for apps that don't build with Vite:

```php
$package->dist();            // ../dist, next to resources/
$package->dist('../build');
```

See [Prebuilt assets](../advanced-usage/prebuilt-assets).

# Checking what's registered

```bash
php artisan manifest:list
php artisan manifest:list filters   # one package, with its dependencies
php artisan manifest:list --json
```

```
+---------------------+-------+-----------------------------------------------+---------------------------------+
| Asset               | Type  | Entry                                         | Depends on                      |
+---------------------+-------+-----------------------------------------------+---------------------------------+
| widgets::theme      | sass  | vendor/acme/widgets/resources/css/theme.scss  |                                 |
| widgets::core       | js    | vendor/acme/widgets/resources/js/core.js      | widgets::theme                  |
| filters::styles     | css   | vendor/acme/filters/resources/css/filters.css | widgets::theme                  |
| filters::filter-bar | ts    | vendor/acme/filters/resources/js/filter-bar.ts| widgets::core, filters::styles  |
+---------------------+-------+-----------------------------------------------+---------------------------------+
```

Assets are listed in dependency order, and the entry is the file that will be used: an app's override is marked `(override)`.
