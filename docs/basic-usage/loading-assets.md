---
title: Loading assets in Blade
sidebar_position: 2
---

A page only loads the assets that something on it **requires**. Usually that something is a Blade component, and you don't have to do anything beyond using it. Each asset is printed once, after the assets it depends on. You can choose where the tags go, or leave it to manifest.

# Requiring assets

## From a Blade component

Mark the component class with `#[RequiresAssets]`:

```php
<?php

namespace Javaabu\Filters\Components;

use Illuminate\View\Component;
use Illuminate\View\View;
use Javaabu\Manifest\Attributes\RequiresAssets;

#[RequiresAssets('filters::filter-bar')]
class FilterBar extends Component
{
    public function render(): View
    {
        return view('filters::components.filter-bar');
    }
}
```

Now, whenever `<x-filters::filter-bar />` renders, `filters::filter-bar` and everything it depends on load with it. You can list several assets in the attribute, or repeat it. Subclasses inherit it, so a component that extends `FilterBar` gets the same assets plus its own.

Sometimes the assets a component needs depend on its props. In that case, implement `DeclaresAssets`:

```php
use Javaabu\Manifest\Contracts\DeclaresAssets;

class DatePicker extends Component implements DeclaresAssets
{
    public function __construct(
        public bool $inline = false,
    ) {}

    public function requiredAssets(): array
    {
        return $this->inline
            ? ['forms::date-picker-inline']
            : ['forms::date-picker'];
    }
}
```

You can use both on the same component. The attribute's assets come first, then the ones from `requiredAssets()`.

## From an anonymous component or a view

```blade
{{-- resources/views/components/chart.blade.php --}}
@props(['label'])
@manifestRequire('widgets::chart')

<div data-widget-chart data-label="{{ $label }}"></div>
```

`@manifestRequire` takes one or more assets, or an array.

## From PHP

```php
use Javaabu\Manifest\Facades\Manifest;

Manifest::require('filters::filter-bar');
Manifest::require('filters::filter-bar', 'widgets::chart');
Manifest::require(['filters::filter-bar']);
Manifest::require('filters');          // every asset of the package
```

You can call this anywhere during the request, such as in a controller, a view composer or middleware.

If you mistype an asset's name, or one of its dependencies doesn't exist, you get an exception right there, so the error points at the view or line that caused it.

# Automatic injection

You don't need to add anything to your layout. Once the page has rendered, manifest puts the required assets into the response:

- styles just before `</head>`,
- scripts just before `</body>`,
- each asset once, after the assets it depends on.

```html
<!DOCTYPE html>
<html lang="dv" dir="rtl">
<head>
    <title>ފިލްޓަރުތައް</title>
<link rel="stylesheet" href="/build/assets/theme-B8h2kQ.css" /><link rel="stylesheet" href="/build/assets/filters-Ck1x9a.css" /></head>
<body>
    <div class="filter-bar" data-filter-bar>ފިލްޓަރު</div>
<script type="module" src="/build/assets/core-D3jd8s.js"></script><script type="module" src="/build/assets/filter-bar-a8Kd2j.js"></script></body>
</html>
```

This only happens to HTML responses. JSON, downloads, streamed and file responses, redirects and Inertia requests (`X-Inertia`) are left alone, and so are pages that don't require anything.

Fragments without a `</head>` or `</body>`, such as HTMX partials, don't get anything injected either, because there's nowhere to put the tags. If a fragment needs its assets, place them yourself with the directives below.

The work is done by a global middleware (`Javaabu\Manifest\Http\Middleware\InjectAssets`), which the package adds for you. If you only want to use the directives, turn injection off:

```php
// config/manifest.php
'inject' => false,
```

# Placing assets yourself

When the order matters, say because your own CSS should come first, use the directives to choose where the tags go:

```blade
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'dv' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @manifestStyles
</head>
<body>
    {{ $slot }}

    @manifestScripts
</body>
</html>
```

| Directive | Prints |
| --- | --- |
| `@manifestStyles` | every required style not printed yet |
| `@manifestScripts` | every required script not printed yet |
| `@manifestStyles('filters')`, `@manifestScripts('filters')` | the required assets of the `filters` package, and what they depend on |
| `@manifestScripts('filters::filter-bar')` | requires `filters::filter-bar` and prints it, with what it depends on |
| `@manifestScripts('filters', 'widgets::chart')` | several at once |

You might wonder how `@manifestStyles` in `<head>` can know about components further down the page. It's because the directives are only filled in at the end of the request, once everything has rendered.

Directives for a specific package or asset are filled first, and the plain `@manifestStyles` and `@manifestScripts` get whatever is left. Nothing is printed twice: automatic injection only adds what no directive has printed.

## Outside a request

The directives are filled in when the response is sent, so they don't work for a view you render on its own, such as a mailable or a PDF. There, ask for the tags yourself, after rendering the content that requires them:

```php
$body = view('reports.show', ['report' => $report])->render();

$styles = Manifest::renderStyles();   // HtmlString
$scripts = Manifest::renderScripts(['filters']);
```

Each asset is still printed only once.

# Vite, CSP and cache busting

The tags come from Laravel's own `Illuminate\Foundation\Vite`, the class behind `@vite`, so what you already know about it still applies:

- In development (`npm run dev`), they point at the Vite dev server, with hot reloading.
- After `npm run build`, they point at the hashed files in `public/build`, so URLs change when the files do. Imports are preloaded with `<link rel="modulepreload">`.
- `Vite::useCspNonce()` adds the nonce to every tag. `Vite::useIntegrityKey()`, `Vite::useScriptTagAttributes()`, `Vite::useStyleTagAttributes()` and `Vite::createAssetPathsUsing()` apply too.

```php
// app/Providers/AppServiceProvider.php
use Illuminate\Support\Facades\Vite;

public function boot(): void
{
    Vite::useCspNonce();
}
```

If you haven't built your assets yet (there's no `public/build/manifest.json`, or the asset isn't in it), you'll see Vite's usual error, unless the package ships [prebuilt assets](../advanced-usage/prebuilt-assets).
