---
title: Introduction
sidebar_position: 1.0
---

# Manifest

[Manifest](https://github.com/Javaabu/manifest) lets Laravel packages ship CSS, Sass, JavaScript, TypeScript, React and Vue to the apps that install them. If you've registered views or config in a package before, this will feel familiar. You list your assets in the service provider:

```php
$this->registerAssets('filters', __DIR__ . '/../resources', function (Package $package) {
    $package
        ->style('filters', 'css/filters.css')
        ->script('filter-bar', 'js/filter-bar.ts', depends_on: ['filters'])
        ->js()
        ->pages();
});
```

Here's what the app gets from that:

- **Blade components load their own assets.** A component marked `#[RequiresAssets('filters::filter-bar')]` brings its CSS and JS along to every page it renders on. They're added once, in the right order, with styles in `<head>` and scripts before `</body>`. If you'd rather decide where they go, use `@manifestStyles` and `@manifestScripts`.
- **The app's Vite builds them.** One line in `vite.config.js` adds every package's entries to the build, with hot reloading in development, and makes each package importable: `import { FilterBar } from '@javaabu/filters'`.
- **Inertia renders package pages.** `Inertia::render('filters::Index')` works with React and Vue, with TypeScript types for every page.
- **Apps override any single file.** Put your own copy of a component in `resources/vendor/filters/js/FilterBar.tsx`, and it replaces the original everywhere the package uses it.
- **Apps without Vite still work**, as long as the package ships prebuilt files.

The tags come from Laravel's own `Vite` class. That means the dev server, the build manifest, `Vite::useCspNonce()` and integrity hashes all behave just as they do with `@vite`.

| You are | Start with |
| --- | --- |
| Building an app | [Installation & Setup](./installation-and-setup) |
| Building a package that ships assets | [Registering assets](./basic-usage/registering-assets), then [Building a package](./advanced-usage/building-a-package) |

Using an AI coding assistant? See [AI assistants](./ai-assistants).
