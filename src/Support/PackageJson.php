<?php

namespace Javaabu\Manifest\Support;

class PackageJson
{
    /**
     * A package.json's contents, or an empty array when there's none or it
     * can't be read.
     *
     * @return array<string, mixed>
     */
    public static function read(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }

    /**
     * The npm packages a package.json installs.
     *
     * @return array<string, string> name => version constraint
     */
    public static function dependencies(string $path): array
    {
        $package_json = static::read($path);

        return [
            ...($package_json['dependencies'] ?? []),
            ...($package_json['devDependencies'] ?? []),
            ...($package_json['optionalDependencies'] ?? []),
        ];
    }
}
