import { mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { notices, run } from '../../../scripts/third-party-notices.mjs';
import { collect, licenseDir, packageDir, thirdParty } from '../../../scripts/vite-third-party.mjs';

let root: string;
const nm = () => join(root, 'node_modules');

function file(path: string, content = '') {
  mkdirSync(dirname(path), { recursive: true });
  writeFileSync(path, content);
}

function pkg(name: string, extra: Record<string, unknown> = {}) {
  file(
    join(nm(), name, 'package.json'),
    JSON.stringify({ name, version: '1.2.3', license: 'MIT', ...extra }),
  );
}

beforeEach(() => {
  root = mkdtempSync(join(tmpdir(), 'swmap-notices-'));
  pkg('alpha', { repository: { url: 'git+https://github.com/example/alpha.git' } });
  file(join(nm(), 'alpha', 'LICENSE'), 'Alpha licence\n');
  file(join(nm(), 'alpha', 'dist', 'index.js'));
  pkg('@scope/fonts', { license: 'Apache-2.0', homepage: 'https://fonts.example' });
  file(join(nm(), '@scope/fonts', 'LICENSE.md'), 'Package licence');
  file(join(nm(), '@scope/fonts', 'icons', 'LICENSE'), 'Icon licence');
  file(join(nm(), '@scope/fonts', 'icons', 'web', 'icons.woff2'));
  file(join(nm(), '@scope/fonts', 'lib', 'index.js'));
  pkg('nolicense', { license: 'BSD-3-Clause', repository: 'github:example/nolicense' });
  file(join(nm(), 'nolicense', 'index.js'));
  file(join(root, 'overrides', 'nolicense.txt'), 'Upstream BSD text');
});

afterEach(() => {
  rmSync(root, { recursive: true, force: true });
  vi.restoreAllMocks();
});

describe('package discovery', () => {
  it('finds the package directory, also for scoped packages, virtual ids and query strings', () => {
    expect(packageDir(`${nm()}/alpha/dist/index.js`)).toBe(`${nm()}/alpha`);
    expect(packageDir(`\0${nm()}/@scope/fonts/lib/index.js?commonjs`)).toBe(`${nm()}/@scope/fonts`);
    expect(packageDir('C:\\app\\node_modules\\beta\\x.js')).toBe('C:/app/node_modules/beta');
    expect(packageDir(`${root}/src/main.ts`)).toBeNull();
  });

  it('uses the nearest directory with its own licence file', () => {
    expect(licenseDir(`${nm()}/@scope/fonts/icons/web/icons.woff2`)).toBe(
      `${nm()}/@scope/fonts/icons`,
    );
    expect(licenseDir(`${nm()}/@scope/fonts/lib/index.js`)).toBe(`${nm()}/@scope/fonts`);
    expect(licenseDir(`${nm()}/nolicense/index.js`)).toBe(`${nm()}/nolicense`);
    expect(licenseDir(`${root}/src/main.ts`)).toBeNull();
  });

  it('collects modules of chunks and source files of assets, sorted and without own code', () => {
    const bundle = {
      'app.js': {
        type: 'chunk',
        moduleIds: [
          `${nm()}/nolicense/index.js`,
          `${root}/src/main.ts`,
          `${nm()}/alpha/dist/index.js`,
        ],
      },
      'old.js': { type: 'chunk', modules: { [`${nm()}/alpha/dist/index.js`]: {} } },
      'icons.woff2': {
        type: 'asset',
        originalFileNames: ['node_modules/@scope/fonts/icons/web/icons.woff2'],
      },
      'logo.svg': { type: 'asset' },
    };
    expect(collect(bundle, root)).toEqual([
      `${nm()}/@scope/fonts/icons`,
      `${nm()}/alpha`,
      `${nm()}/nolicense`,
    ]);
  });

  it('writes one record per bundle on build', () => {
    const plugin = thirdParty('admin', join(root, 'records'));
    expect(plugin.apply).toBe('build');
    (plugin.configResolved as (c: { root: string }) => void)({ root });
    (plugin.generateBundle as (o: unknown, b: unknown) => void)(
      {},
      { 'a.js': { type: 'chunk', moduleIds: [`${nm()}/alpha/dist/index.js`] } },
    );
    expect(JSON.parse(readFileSync(join(root, 'records', 'admin.json'), 'utf8'))).toEqual([
      `${nm()}/alpha`,
    ]);
  });
});

describe('notices', () => {
  const options = () => ({
    records: join(root, 'records'),
    overrides: join(root, 'overrides'),
    bundles: ['admin', 'frontend'],
  });

  beforeEach(() => {
    file(
      join(root, 'records', 'admin.json'),
      JSON.stringify([`${nm()}/@scope/fonts/icons`, `${nm()}/alpha`, `${nm()}/nolicense`]),
    );
    file(join(root, 'records', 'frontend.json'), JSON.stringify([`${nm()}/alpha`]));
  });

  it('lists every package once with licence, source, bundles and full text', () => {
    const text = notices(options());
    expect(text).toContain(
      '@scope/fonts 1.2.3 (icons)\nLicense: see licence text\nSource: https://fonts.example\nUsed in: admin\n\nIcon licence',
    );
    expect(text).toContain(
      'alpha 1.2.3\nLicense: MIT\nSource: https://github.com/example/alpha\nUsed in: admin, frontend\n\nAlpha licence',
    );
    expect(text).toContain(
      'nolicense 1.2.3\nLicense: BSD-3-Clause\nSource: https://github.com/example/nolicense',
    );
    expect(text).toContain('Upstream BSD text');
    expect(text.match(/^alpha 1\.2\.3$/gm)).toHaveLength(1);
    expect(text.indexOf('@scope/fonts')).toBeLessThan(text.indexOf('alpha 1.2.3'));
  });

  it('fails without a licence text or a record', () => {
    rmSync(join(root, 'overrides'), { recursive: true });
    expect(() => notices(options())).toThrow(/No licence text for nolicense/);
    expect(() => notices({ ...options(), bundles: ['missing'] })).toThrow(
      /missing\.json is missing/,
    );
  });

  it('writes the file and rejects a stale one in check mode', () => {
    const output = join(root, 'NOTICES.txt');
    const log = vi.fn();
    const error = vi.fn();
    expect(run({ ...options(), check: true, output, log, error })).toBe(1);
    expect(error).toHaveBeenCalledWith(expect.stringContaining('out of date'));
    expect(run({ ...options(), output, log, error })).toBe(0);
    expect(run({ ...options(), check: true, output, log, error })).toBe(0);
    expect(log).toHaveBeenLastCalledWith('THIRD-PARTY-NOTICES.txt is up to date');

    file(
      join(root, 'records', 'frontend.json'),
      JSON.stringify([`${nm()}/alpha`, `${nm()}/nolicense`]),
    );
    expect(run({ ...options(), check: true, output, log, error })).toBe(1);
  });
});
