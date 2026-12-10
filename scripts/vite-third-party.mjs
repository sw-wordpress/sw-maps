// Vite plugin: records which npm packages end up in a production bundle (build/third-party/<name>.json).
// For every bundled module and asset it records the nearest directory with its own licence file inside the package
// (some packages ship parts under a different licence, e.g. the Material Icons font in @quasar/extras), else the
// package directory. scripts/third-party-notices.mjs turns these records into THIRD-PARTY-NOTICES.txt.
import { existsSync, mkdirSync, readdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
export const LICENSE_FILE = /^(licen[cs]e|copying)(\.(md|txt))?$/i;

/** Package directory of a file inside node_modules, or null for own code and virtual modules. */
export function packageDir(id) {
  const clean = id.replace(/^\0/, '').split('?')[0].replaceAll('\\', '/');
  const at = clean.lastIndexOf('/node_modules/');
  if (at === -1) return null;
  const rest = clean.slice(at + '/node_modules/'.length).split('/');
  const name = rest[0].startsWith('@') ? `${rest[0]}/${rest[1]}` : rest[0];
  return `${clean.slice(0, at)}/node_modules/${name}`;
}

/** Nearest directory between the file and its package root that has a licence file; the package root otherwise. */
export function licenseDir(id) {
  const root = packageDir(id);
  if (root === null) return null;
  let dir = dirname(id.replace(/^\0/, '').split('?')[0].replaceAll('\\', '/'));
  while (dir.length > root.length) {
    if (existsSync(dir) && readdirSync(dir).some((f) => LICENSE_FILE.test(f))) return dir;
    dir = dirname(dir);
  }
  return root;
}

const byText = (a, b) => (a < b ? -1 : a > b ? 1 : 0);

/**
 * Licence directories of everything in a Rollup bundle: modules of chunks and the source files of assets.
 * @param {Record<string, any>} bundle
 * @param {string} root Vite root (asset file names are relative to it)
 */
export function collect(bundle, root) {
  const files = [];
  for (const output of Object.values(bundle)) {
    if (output.type === 'chunk') files.push(...(output.moduleIds ?? Object.keys(output.modules)));
    else files.push(...(output.originalFileNames ?? []).map((f) => resolve(root, f)));
  }
  return [...new Set(files.map(licenseDir).filter((d) => d !== null))].sort(byText);
}

/**
 * @param {string} name record name (one per bundle)
 * @param {string} [target] directory for the record
 */
export function thirdParty(name, target = resolve(ROOT, 'build/third-party')) {
  let root = process.cwd();
  return {
    name: 'swmap-third-party',
    apply: 'build',
    configResolved(config) {
      root = config.root;
    },
    generateBundle(_options, bundle) {
      mkdirSync(target, { recursive: true });
      writeFileSync(resolve(target, `${name}.json`), JSON.stringify(collect(bundle, root), null, 2) + '\n');
    },
  };
}
