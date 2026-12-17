---
title: Inertia pages
sidebar_position: 4
---

A package can ship whole Inertia pages, not just components. You render them by name, with the package's name in front:

```php
use Inertia\Inertia;

return Inertia::render('filters::Reports/Show', [
    'report' => $report,
]);
```

Here, `filters::Reports/Show` is the file `resources/js/Pages/Reports/Show.tsx` (or `.jsx`, `.vue`, `.ts`, `.js`, `.svelte`) in the `filters` package. If the app has overridden that page, its version is rendered instead.

# In the package

Tell manifest that your package has pages:

```php
$this->registerAssets('filters', __DIR__ . '/../resources', function (Package $package) {
    $package
        ->js()
        ->pages()   // resources/js/Pages
        ->npm(['@javaabu/forms' => 'github:Javaabu/react-forms#main'], peer_dependencies: [
            'react' => '^19.0',
            '@inertiajs/react' => '^2.0',
        ], for: 'pages');   // Blade apps don't need these
});
```

Write each page just as you would in an app, as a component with a default export:

```tsx
// resources/js/Pages/Reports/Show.tsx
import { Head } from "@inertiajs/react"
import { FilterBar } from "../../components/FilterBar"

export default function Show({ report }: { report: { id: number; title: string } }) {
  return (
    <>
      <Head title={report.title} />
      <FilterBar />
      <h1>{report.title}</h1>
    </>
  )
}
```

You can import your package's own code with relative paths, or through its alias (`@javaabu/filters/...`). Anything from npm (`react`, `@inertiajs/react`, `@javaabu/forms`) comes from the app's `node_modules`, so remember to declare it with `->npm()`.

## Pages for React and Vue apps

Some of the apps using your package may be built with React, and others with Vue. Manifest can't turn one into the other, so you'll need to write your pages for both. Put each set in its own folder, and register them together:

```php
$package
    ->pages(['react' => 'js/Pages/React', 'vue' => 'js/Pages/Vue'])
    ->npm(['recharts' => '^3.0'], ['@inertiajs/react' => '^2.0 || ^3.0'], frontend: 'react')
    ->npm(peer_dependencies: ['@inertiajs/vue3' => '^2.0 || ^3.0'], frontend: 'vue');
```

Your controllers stay the same. `Inertia::render('filters::Index')` gives a React app `js/Pages/React/Index.tsx`, and a Vue app `js/Pages/Vue/Index.vue`. Each app only builds the pages for its own frontend, and `manifest:check` only asks for that frontend's npm packages. You can register pages for `react`, `vue` and `svelte`.

A few tips:

- Keep the folders side by side. If one is inside the other (`js/Pages` and `js/Pages/Vue`), the outer one includes both.
- Use the same page names and props in each folder, because your controllers don't know which one will be rendered.
- Put shared logic in plain `.ts` files, so you only write it once.
- Don't export both frontends' components from the same `index.ts`. An app that imports your alias would end up with both.
- Only support React? Register your pages as `->pages(['react' => 'js/Pages'])`. Vue apps then get a message explaining the problem, instead of a confusing build error.

Curious how manifest knows which one the app uses? See [Choosing the frontend](#choosing-the-frontend).

# In the app

## React

```tsx
// resources/js/app.tsx
import { createInertiaApp } from "@inertiajs/react"
import { resolvePage } from "@javaabu/manifest/inertia"
import { createRoot } from "react-dom/client"

createInertiaApp({
  resolve: (name) => resolvePage(name, import.meta.glob("./pages/**/*.tsx")),
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />)
  },
})
```

## Vue

```ts
// resources/js/app.ts
import { createInertiaApp } from "@inertiajs/vue3"
import { resolvePage } from "@javaabu/manifest/inertia"
import { createApp, h, type DefineComponent } from "vue"

createInertiaApp({
  resolve: (name) => resolvePage<DefineComponent>(name, import.meta.glob<DefineComponent>("./pages/**/*.vue")),
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el)
  },
})
```

## Server rendering

Use the same `resolve` function in `resources/js/ssr.tsx`. `@javaabu/manifest/inertia` works there too, and the plugin doesn't add anything to your SSR build's inputs.

# Choosing the frontend

Some packages ship [pages for several frontends](#pages-for-react-and-vue-apps). You normally don't have to choose, because manifest looks for an Inertia adapter in your `package.json`: `@inertiajs/react`, `@inertiajs/vue3` or `@inertiajs/svelte`. It doesn't look at `react` or `vue` themselves, so a React app can still use Vue for the odd widget.

Sometimes manifest can't work it out, and you'll need to set it in `config/manifest.php`:

```php
'frontend' => 'vue',
```

You'll need this if:

- your `package.json` has more than one adapter,
- your `package.json` isn't in the root of your Laravel app, or
- you've turned on inertia-laravel's `inertia.pages.ensure_pages_exist`, and don't deploy `package.json` to production. That option looks for pages during requests. Without it, the frontend only matters when you build.

If a package doesn't have pages for your frontend, or manifest can't tell which one you use, only its pages are affected. The rest of the package keeps working. Vite and `manifest:check` will warn you, and opening one of those pages gives you a `Page not found: …` error that says why.

If you switch adapters or change the setting while `npm run dev` is running, restart it.

# How names resolve

`resolvePage(name, pages, options?)`:

- `package::Page` looks for the app's override in `resources/vendor/{package}/js/Pages/`, then the package's pages. A missing page or package throws `Page not found: …` and says where it looked.
- Any other name is one of the app's pages, looked up in `pages`, the `import.meta.glob()` result (lazy or eager). Without `options.base`, the shortest key ending in `/{name}` wins, so `Dashboard` is `./pages/Dashboard.tsx` and not `./pages/admin/Dashboard.tsx`. Pass `{ base: "./pages/" }` to be exact.
- `pages` can also be a function, so you can keep a resolver you already have:

```ts
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers"

resolve: (name) =>
  resolvePage(name, (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob("./pages/**/*.tsx"))),
```

Package pages don't weigh down the rest of your app. Each one is its own chunk, and is only loaded when someone visits it.

Other helpers from `@javaabu/manifest/inertia`:

| Export | What |
| --- | --- |
| `resolvePackagePage(package, page, options?)` | Resolves `package::page` only |
| `isPackagePage(name)` | Whether a name has `::` |
| `parsePageName(name)` | `{ package, page }`, or `null` |
| `packagePageNames()` | Every package page, like `["filters::Index", "filters::Reports/Show"]` |
| `packagePage(name)` | Returns the name, typed: a compile error for a page no package ships (with [generated types](../advanced-usage/typescript)) |

# Overriding a page

To change a package's page, copy it into your app and edit it:

```bash
php artisan manifest:override filters js/Pages/Reports/Show.tsx
```

Your copy is at `resources/vendor/filters/js/Pages/Reports/Show.tsx`, and it's now used instead of the package's. Its relative imports (`../../components/FilterBar`) still resolve to the package's files, unless you've overridden those too. See [Overriding assets](./overriding-assets).

# Testing

inertia-laravel checks that a page exists in `assertInertia()`, and on v3 also when rendering if `inertia.pages.ensure_pages_exist` is on. Manifest tells that check about package pages, on both inertia-laravel v2 and v3, so your tests need no extra setup:

```php
$this->get('/reports/1')
    ->assertInertia(fn (AssertableInertia $page) => $page
        ->component('filters::Reports/Show')
        ->where('report.title', 'ރިޕޯޓް'));
```

The check uses the page extensions from inertia-laravel's config (`inertia.pages.extensions` on v3). An app's override of a package page is found first.
