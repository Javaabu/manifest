<?php

namespace Javaabu\Manifest\Enums;

use Javaabu\Manifest\Exceptions\InvalidAssetException;

/**
 * The frameworks an app's Inertia pages can be written in. Packages that ship
 * pages for several of them use the ones for the app's.
 */
enum Frontends: string
{
    case REACT = 'react';
    case VUE = 'vue';
    case SVELTE = 'svelte';

    public static function fromValue(self|string $frontend): self
    {
        if ($frontend instanceof self) {
            return $frontend;
        }

        return self::tryFrom($frontend) ?? throw InvalidAssetException::invalidFrontend($frontend);
    }

    /**
     * The frontends whose Inertia adapters are among an app's npm packages.
     *
     * @param  array<string, string>  $dependencies  name => version constraint
     * @return array<int, self>
     */
    public static function fromDependencies(array $dependencies): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $frontend) => isset($dependencies[$frontend->inertiaAdapter()]),
        ));
    }

    /**
     * The npm package of the frontend's Inertia adapter.
     */
    public function inertiaAdapter(): string
    {
        return match ($this) {
            self::REACT => '@inertiajs/react',
            self::VUE => '@inertiajs/vue3',
            self::SVELTE => '@inertiajs/svelte',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
