import { beforeEach, describe, expect, it, vi } from 'vitest';

type Props = Record<string, unknown> & { onChange?: (value: unknown) => void };
type El = { type: unknown; props: Props | null; children: unknown[] };
type Block = {
  edit: (args: { attributes: Record<string, unknown>; setAttributes: (a: unknown) => void }) => El;
  save: () => unknown;
};

const el = (type: unknown, props: Props | null, ...children: unknown[]): El => ({
  type,
  props,
  children,
});
const component = (name: string) => name;

let registered: { name: string; block: Block } | undefined;

async function load(maps?: unknown) {
  registered = undefined;
  vi.resetModules();
  vi.stubGlobal('swmapBlockMaps', maps);
  vi.stubGlobal('wp', {
    blocks: { registerBlockType: (name: string, block: Block) => (registered = { name, block }) },
    element: { createElement: el, Fragment: component('Fragment') },
    blockEditor: {
      InspectorControls: component('InspectorControls'),
      useBlockProps: () => ({ className: 'props' }),
    },
    components: {
      PanelBody: component('PanelBody'),
      SelectControl: component('SelectControl'),
      TextControl: component('TextControl'),
      ToggleControl: component('ToggleControl'),
      Placeholder: component('Placeholder'),
    },
    i18n: { __: (text: string) => text },
    serverSideRender: component('ServerSideRender'),
  });
  await import('../../../blocks/map/index.js');
  return registered!.block;
}

const panel = (tree: El) =>
  ((tree.children[0] as El).children[0] as El).children as [El, El, El, El];
const preview = (tree: El) => (tree.children[1] as El).children[0] as El;

describe('map block editor script', () => {
  beforeEach(() => vi.unstubAllGlobals());

  it('registers a dynamic block without saved markup', async () => {
    const block = await load([]);
    expect(registered?.name).toBe('sw-maps/map');
    expect(block.save()).toBeNull();
  });

  it('shows a placeholder until a map is selected', async () => {
    const block = await load(undefined);
    const tree = block.edit({ attributes: { mapId: 0 }, setAttributes: vi.fn() });
    expect(preview(tree).type).toBe('Placeholder');
    const [select] = panel(tree);
    expect(select.props?.options).toEqual([{ value: 0, label: 'Select a map' }]);
  });

  it('renders the selected map on the server and offers the stored maps', async () => {
    const maps = [{ value: 7, label: 'Office' }];
    const block = await load(maps);
    const tree = block.edit({ attributes: { mapId: 7, height: '60vh' }, setAttributes: vi.fn() });
    expect(preview(tree).type).toBe('ServerSideRender');
    expect(preview(tree).props?.block).toBe('sw-maps/map');
    expect(panel(tree)[0].props?.options).toEqual([{ value: 0, label: 'Select a map' }, ...maps]);
  });

  it('writes control changes back to the block attributes', async () => {
    const block = await load([]);
    const setAttributes = vi.fn();
    const tree = block.edit({ attributes: { mapId: 1, clickToLoad: true }, setAttributes });
    const [select, height, click, list] = panel(tree);
    select.props?.onChange?.('12');
    select.props?.onChange?.('abc');
    height.props?.onChange?.('300px');
    click.props?.onChange?.(false);
    list.props?.onChange?.(false);
    expect(setAttributes.mock.calls.map((c) => c[0])).toEqual([
      { mapId: 12 },
      { mapId: 0 },
      { height: '300px' },
      { clickToLoad: false },
      { showList: false },
    ]);
    expect(click.props?.checked).toBe(true);
    expect(list.props?.checked).toBe(true);
  });

  it('treats an explicit false for the location list as unchecked', async () => {
    const block = await load([]);
    const tree = block.edit({ attributes: { mapId: 1, showList: false }, setAttributes: vi.fn() });
    expect(panel(tree)[3].props?.checked).toBe(false);
    expect(panel(tree)[2].props?.checked).toBe(false);
  });
});
