<?php

namespace Javaabu\Manifest\Exceptions;

use InvalidArgumentException;

class InvalidAssetException extends InvalidArgumentException
{
    public static function unsupportedExtension(string $path): self
    {
        return new self("Unsupported asset type for [{$path}]. Use a .css, .scss, .sass, .js, .ts, .jsx, .tsx or .vue file.");
    }

    public static function invalidName(string $name): self
    {
        return new self("Invalid asset name [{$name}]. Use letters, numbers, dashes, dots and slashes, without [::].");
    }

    public static function notAStyle(string $id, string $entry): self
    {
        return new self("Asset [{$id}] is registered as a style, but [{$entry}] is a script.");
    }

    public static function notAScript(string $id, string $entry): self
    {
        return new self("Asset [{$id}] is registered as a script, but [{$entry}] is a stylesheet.");
    }

    public static function duplicate(string $id): self
    {
        return new self("Asset [{$id}] is already registered. Asset names must be unique within a package.");
    }

    public static function invalidPackageName(string $name): self
    {
        return new self("Invalid package name [{$name}]. Use lowercase letters, numbers and dashes.");
    }

    public static function duplicatePackage(string $name, string $registered_path, string $path): self
    {
        return new self("Package [{$name}] is already registered from [{$registered_path}], so it can't be registered from [{$path}]. Package names must be unique.");
    }

    public static function invalidNpmScope(string $scope): self
    {
        return new self("Invalid npm scope [{$scope}]. Use assets or pages.");
    }

    public static function invalidFrontend(string $frontend): self
    {
        return new self("Invalid frontend [{$frontend}]. Use react, vue or svelte.");
    }

    public static function invalidVitePlugin(string $package, string $module): self
    {
        return new self("Invalid Vite plugin [{$module}] for package [{$package}]. Register built JavaScript (.js or .mjs) whose default export is a plugin factory.");
    }

    public static function invalidVitePluginOptions(string $package, string $module): self
    {
        return new self("The options of Vite plugin [{$module}] for package [{$package}] can't be written as JSON.");
    }
}
