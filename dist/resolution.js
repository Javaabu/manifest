import fs from "node:fs";
import path from "node:path";
const windows = process.platform === "win32";
function posix(file) {
    return file.replaceAll("\\", "/").replace(/\/+$/, "");
}
/** A folder as a lookup key: forward slashes, no trailing slash, and on Windows, any case. */
function key(dir) {
    return windows ? posix(dir).toLowerCase() : posix(dir);
}
const indexes = new WeakMap();
/**
 * The packages' folders by key. Vite asks the plugin about every import in
 * the app, so finding a file's package looks its folders up here rather than
 * comparing it with every package.
 */
function rootsOf(packages) {
    let roots = indexes.get(packages);
    if (roots) {
        return roots;
    }
    roots = new Map();
    // A folder registered twice keeps its first meaning: an override folder over a
    // package's own, and the first package over later ones.
    for (const pkg of packages) {
        for (const [dir, override] of [
            [pkg.overridesDir, true],
            [pkg.realDir, false],
            [pkg.dir, false],
        ]) {
            if (!roots.has(key(dir))) {
                roots.set(key(dir), { pkg, override });
            }
        }
    }
    indexes.set(packages, roots);
    return roots;
}
export function splitQuery(id) {
    const index = id.indexOf("?");
    return index === -1 ? [id, ""] : [id.slice(0, index), id.slice(index)];
}
/**
 * The package a file belongs to: its resources folder (real or through
 * vendor/) or its overrides folder. When folders are nested, the innermost wins.
 */
export function ownerOf(packages, id) {
    const roots = rootsOf(packages);
    if (!roots.size) {
        return null;
    }
    const file = posix(splitQuery(id)[0]);
    const lookup = windows ? file.toLowerCase() : file;
    for (let end = lookup.lastIndexOf("/"); end > 0; end = lookup.lastIndexOf("/", end - 1)) {
        const root = roots.get(lookup.slice(0, end));
        if (root) {
            return {
                pkg: root.pkg,
                relative: file
                    .slice(end + 1)
                    .split("/")
                    .join(path.sep),
                override: root.override,
            };
        }
    }
    return null;
}
/** The app's override of a package file, when there is one; the file itself otherwise. */
export function applyOverride(packages, id) {
    const [file, query] = splitQuery(id);
    const owner = ownerOf(packages, file);
    if (!owner || owner.override) {
        return id;
    }
    const candidate = path.join(owner.pkg.overridesDir, owner.relative);
    return fs.existsSync(candidate) ? candidate + query : id;
}
/**
 * Applies overrides to a Vite resolver. Vite resolves the stylesheets that
 * stylesheets load (`@import`, `@use`, `@forward`) with resolvers from
 * `config.createResolver()`, which never reach the plugin's `resolveId`.
 */
export function withOverrides(packages, resolve) {
    return async (id, importer, ...rest) => {
        const owner = importer ? ownerOf(packages, importer) : null;
        if (owner?.override) {
            // As in resolveId: an override's relative imports resolve as if it were the package's file.
            const original = await resolve(id, path.join(owner.pkg.realDir, owner.relative), ...rest);
            if (original && ownerOf(packages, original)?.pkg === owner.pkg) {
                return applyOverride(packages, original);
            }
        }
        const resolved = await resolve(id, importer, ...rest);
        return owner && resolved ? applyOverride(packages, resolved) : resolved;
    };
}
/** Matches `@javaabu/filters` and `@javaabu/filters/sub/path` to the package that owns the alias. */
export function matchAlias(packages, source) {
    let match = null;
    for (const pkg of packages) {
        if (!pkg.alias || !pkg.jsDir) {
            continue;
        }
        if (source !== pkg.alias && !source.startsWith(`${pkg.alias}/`)) {
            continue;
        }
        if (!match || pkg.alias.length > (match.pkg.alias?.length ?? 0)) {
            match = { pkg, subpath: source.slice(pkg.alias.length + 1) };
        }
    }
    return match;
}
export function isBareImport(source) {
    return !(source.startsWith(".") ||
        source.startsWith("/") ||
        source.startsWith("\0") ||
        /^[a-zA-Z]:[\\/]/.test(source) ||
        /^[a-z][a-z0-9+.-]*:/i.test(source));
}
export function isRelativeImport(source) {
    return source === "." || source === ".." || source.startsWith("./") || source.startsWith("../");
}
