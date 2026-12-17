---
title: Overriding assets
sidebar_position: 5
---

Need to change how a package looks or behaves? You don't have to fork it, or copy its whole frontend into your app. Copy just the file you want to change into `resources/vendor/{package}/`, at the same path it has in the package's `resources/` folder, and yours is used instead:

| Package file | Override |
| --- | --- |
| `vendor/javaabu/filters/resources/js/components/FilterBar.tsx` | `resources/vendor/filters/js/components/FilterBar.tsx` |
| `vendor/javaabu/filters/resources/js/Pages/Index.tsx` | `resources/vendor/filters/js/Pages/Index.tsx` |
| `vendor/javaabu/filters/resources/css/filters.css` | `resources/vendor/filters/css/filters.css` |

If you'd like to keep overrides somewhere other than `resources/vendor`, set `manifest.overrides_path`.

# Overriding one file

```bash
php artisan manifest:override filters js/components/FilterBar.tsx
php artisan manifest:override filters::filter-bar     # an asset's entry
```

This copies the package's file to the right place, ready for you to edit. If you've already overridden it, your copy is safe: it's only overwritten if you pass `--force`.

Restart `npm run dev` after adding or removing an override, so Vite picks up the change. Then run `npm run build` as usual.

# Publishing everything

```bash
php artisan vendor:publish --tag=manifest-assets            # every package
php artisan vendor:publish --tag=manifest-assets-filters    # one package
```

This copies the package's asset folders (its JS folder, its pages, and the folders of its entries) into `resources/vendor/{package}/`. Think twice before doing this, because every published file becomes an override, and overrides don't change when the package is updated. If you only copy the files you're changing, you keep getting updates to the rest.

# Resolution order

Whenever a package uses a file, manifest looks in two places and takes the first one it finds:

1. `resources/vendor/{package}/{path}`, the app's override
2. `{package}/resources/{path}`, the package's own file

This works everywhere the file is used:

- **Entries.** The tags Laravel prints, and the Vite build's inputs, point at the override.
- **Imports through the package's alias.** `import { FilterBar } from '@javaabu/filters/components/FilterBar'` gets the override.
- **The package's relative imports.** When the package's `index.ts` does `import { FilterBar } from './components/FilterBar'`, it gets the override too. One overridden component is used everywhere in the package.
- **Stylesheets loaded by stylesheets.** When the package's `theme.scss` does `@use "colors"`, or its CSS does `@import "./base.css"`, your copy of `_colors.scss` or `base.css` is used.
- **The override's own relative imports.** In `resources/vendor/filters/js/components/FilterBar.tsx`, `import { label } from './label'` resolves to the package's `js/components/label.ts`, unless that's overridden too. You copy only what you change.
- **Inertia pages.** `filters::Index` renders the override page.
- **Page types.** `php artisan manifest:types` points the page's type at the override.

Your file needs exactly the same name, extension included. To replace `FilterBar.tsx`, write `FilterBar.tsx`, not `FilterBar.jsx`. Inertia pages are the one exception: a `Pages/Index.vue` override of `Pages/Index.tsx` works, because pages are found by name.

There's one thing to watch for in plain CSS. If your override of a `.css` file uses a relative `url()`, like `url("./icon.svg")`, copy that file next to your override too. Vite looks for it there, not in the package.

Overridden assets are always built by the app's Vite, never served from the package's [prebuilt files](../advanced-usage/prebuilt-assets).

# Seeing what's overridden

Lost track of what you've overridden? `php artisan manifest:list` marks the overridden entries:

```
| filters::filter-bar | ts | resources/vendor/filters/js/filter-bar.ts (override) | widgets::core |
```

# Blade views

Overriding a Blade component's view works the usual Laravel way, in `resources/views/vendor/{package}`. Manifest only handles the frontend assets.
