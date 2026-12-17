---
title: Dhivehi and RTL
sidebar_position: 9
---

# Translations

Manifest's commands speak both English (`lang/en`) and Dhivehi (`lang/dv`), and follow your app's locale:

```php
app()->setLocale('dv');
```

```bash
php artisan manifest:list
```

```
| އެސެޓް | ބާވަތް | އެންޓްރީ | ބަރޯސާވަނީ |
...
   INFO  5 އެސެޓް، ބަރޯސާވާ ތަރުތީބުން.
```

To change the wording, publish the translations:

```bash
php artisan vendor:publish --tag="manifest-translations"
```

Exception messages are for developers and stay in English, like Laravel's.

## Translations to review

Some technical terms don't have a settled Dhivehi translation yet. If you're a native speaker, we'd appreciate a second pair of eyes on these:

| Key | Dhivehi | English |
| --- | --- | --- |
| `list.asset` | އެސެޓް | Asset |
| `list.entry` | އެންޓްރީ | Entry |
| `list.depends_on` | ބަރޯސާވަނީ | Depends on |
| `list.override` | އޯވަރައިޑް | override |
| `check.needs` | ބޭނުންވާ ވާޝަން | Needs |
| `check.pages_skipped` | އެޑެޕްޓަރެއް, ޕޭޖުތައް | adapter, pages |
| `check.frontend_unknown`, `check.frontend_unsupported`, `check.frontend_ambiguous` | the whole messages | warnings about pages for another frontend |
| `check.invalid_scope` | ސްކޯޕް | scope |
| `override.copied` | … ބަދަލުތައް ގެންނާނީ އެތަނުގައި … | Edit it there … |

# RTL

Manifest doesn't render any UI, so it works the same in either direction, and it leaves your page's `lang` and `dir` alone. Whether a package looks right in RTL is up to its styles. If you're writing one, use:

- logical properties and utilities (`margin-inline-start`, `padding-inline`, `ms-2`, `pe-4`, `start-0`), never `left` / `right`,
- `dir="rtl"` from the page, not hard-coded in components,
- strings through `@javaabu/i18n` in JS, and `__()` in PHP.

The reference packages in the tests use logical properties and Thaana text.
