import { type ResolvedPackage } from "./discovery.js";
export declare const PAGES_MODULE_ID = "virtual:javaabu-manifest/pages";
export declare const RESOLVED_PAGES_MODULE_ID = "\0virtual:javaabu-manifest/pages";
export declare const PAGE_EXTENSIONS: string[];
/**
 * Why packages' pages can't be used, by package: they have pages for some
 * frontends, but not (as far as manifest can tell) the app's.
 */
export declare function unavailablePages(packages: ResolvedPackage[], frontends: string[]): Record<string, string>;
/**
 * The virtual module behind `@javaabu/manifest/inertia`: lazy globs over each
 * package's pages folder and the app's overrides of it, with paths from the
 * app root, the way Vite's import.meta.glob expects them.
 */
export declare function pagesModule(root: string, packages: ResolvedPackage[], frontends?: string[]): string;
