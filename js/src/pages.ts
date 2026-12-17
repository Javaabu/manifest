import path from "node:path"
import { toPosix, type ResolvedPackage } from "./discovery.js"

export const PAGES_MODULE_ID = "virtual:javaabu-manifest/pages"

export const RESOLVED_PAGES_MODULE_ID = `\0${PAGES_MODULE_ID}`

export const PAGE_EXTENSIONS = ["tsx", "jsx", "vue", "ts", "js", "svelte"]

/**
 * Why packages' pages can't be used, by package: they have pages for some
 * frontends, but not (as far as manifest can tell) the app's.
 */
export function unavailablePages(packages: ResolvedPackage[], frontends: string[]): Record<string, string> {
  const unavailable: Record<string, string> = {}

  for (const pkg of packages) {
    const supported = pkg.info.pageFrontends ?? []

    if (!supported.length || pkg.info.pages) {
      continue
    }

    const has = `The ${pkg.name} package has Inertia pages for ${supported.join(", ")}`

    if (frontends.length > 1) {
      unavailable[pkg.name] =
        `${has}, and the app's package.json has several Inertia adapters (${frontends.join(", ")}). Set "frontend" in config/manifest.php to choose.`
      continue
    }

    unavailable[pkg.name] = frontends.length
      ? `${has}, but the app uses ${frontends[0]}.`
      : `${has}, but the app's package.json has no Inertia adapter. Install one, or set "frontend" in config/manifest.php.`
  }

  return unavailable
}

/**
 * The virtual module behind `@javaabu/manifest/inertia`: lazy globs over each
 * package's pages folder and the app's overrides of it, with paths from the
 * app root, the way Vite's import.meta.glob expects them.
 */
export function pagesModule(root: string, packages: ResolvedPackage[], frontends: string[] = []): string {
  const extensions = `{${PAGE_EXTENSIONS.join(",")}}`

  const entries = packages
    .filter((pkg) => pkg.pagesDir && pkg.info.pages)
    .map((pkg) => {
      const base = `/${toPosix(path.relative(root, pkg.pagesDir as string))}/`
      const overrideBase = `/${toPosix(path.relative(root, path.join(pkg.overridesDir, pkg.info.pages as string)))}/`

      return [
        `  ${JSON.stringify(pkg.name)}: {`,
        `    base: ${JSON.stringify(base)},`,
        `    overrideBase: ${JSON.stringify(overrideBase)},`,
        `    pages: import.meta.glob(${JSON.stringify(`${base}**/*.${extensions}`)}),`,
        `    overrides: import.meta.glob(${JSON.stringify(`${overrideBase}**/*.${extensions}`)}),`,
        `  },`,
      ].join("\n")
    })

  return [
    `export const packages = {\n${entries.join("\n")}\n}\n`,
    `export const unavailable = ${JSON.stringify(unavailablePages(packages, frontends))}\n`,
  ].join("\n")
}
