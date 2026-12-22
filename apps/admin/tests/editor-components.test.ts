import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import EditorToolbar from '@/features/editor/EditorToolbar.vue';
import LayerPanel from '@/features/editor/LayerPanel.vue';
import FeatureForm from '@/features/editor/FeatureForm.vue';
import MapSettingsForm from '@/features/editor/MapSettingsForm.vue';
import { configure, makeCategory, makeFeature, makeLayer, makeMap, makeProvider } from './helpers';

vi.mock('@/utils/media', () => ({
  pickImage: vi.fn(async () => ({
    id: 9,
    url: 'https://example.org/full.jpg',
    sizes: { thumbnail: { url: 'https://example.org/thumb.jpg' } },
  })),
}));
import { pickImage } from '@/utils/media';

beforeEach(() => {
  document.body.innerHTML = '';
  configure();
});

const blur = async (w: ReturnType<typeof mount>, selector: string, value?: string) => {
  const input = w.find<HTMLInputElement>(selector);
  // Quasar only emits blur for a field that was focused before.
  await input.trigger('focus');
  await input.trigger('focusin');
  if (value !== undefined) await input.setValue(value);
  await input.trigger('blur');
  await input.trigger('focusout');
  await new Promise((resolve) => setTimeout(resolve, 5)); // Quasar defers the blur event
};

describe('EditorToolbar', () => {
  const props = {
    tool: 'select' as const,
    canUndo: true,
    canRedo: false,
    dirty: true,
    saving: false,
    mobile: false,
  };

  it('emits tool changes, undo/redo, fit and save', async () => {
    const w = mount(EditorToolbar, { props });
    await w.find('[data-test=tool-point]').trigger('click');
    await w.find('[data-test=tool-line]').trigger('click');
    await w.find('[data-test=tool-polygon]').trigger('click');
    await w.find('[data-test=undo]').trigger('click');
    await w.find('[data-test=fit]').trigger('click');
    await w.find('[data-test=save]').trigger('click');
    expect(w.emitted('update:tool')).toEqual([['point'], ['line'], ['polygon']]);
    expect(w.emitted('undo')).toHaveLength(1);
    expect(w.emitted('fit')).toHaveLength(1);
    expect(w.emitted('save')).toHaveLength(1);
    expect(w.find('[data-test=dirty]').text()).toBe('Unsaved changes');
    expect(w.find('[data-test=tool-select]').attributes('aria-pressed')).toBe('true');
  });

  it('disables unavailable actions and hides the dirty hint when clean', () => {
    const w = mount(EditorToolbar, { props: { ...props, canUndo: false, dirty: false } });
    expect(w.find('[data-test=undo]').attributes('disabled')).toBeDefined();
    expect(w.find('[data-test=redo]').attributes('disabled')).toBeDefined();
    expect(w.find('[data-test=save]').attributes('disabled')).toBeDefined();
    expect(w.find('[data-test=dirty]').exists()).toBe(false);
  });

  it('toggles the mobile preview', async () => {
    const w = mount(EditorToolbar, { props });
    w.findComponent({ name: 'QBtnToggle' }).vm.$emit('update:modelValue', true);
    expect(w.emitted('update:mobile')).toEqual([[true]]);
  });
});

describe('LayerPanel', () => {
  const props = {
    layers: [makeLayer(), makeLayer({ id: 11, title: 'Second', visible: false })],
    features: [
      makeFeature(),
      makeFeature({
        id: 101,
        layer_id: 10,
        properties: { ...makeFeature().properties, title: '' },
        geometry: {
          type: 'LineString',
          coordinates: [
            [0, 0],
            [1, 1],
          ],
        },
      }),
    ],
    activeLayerId: 10,
    selectedId: 100,
  };

  it('lists layers and features with a readable fallback title and shape type', () => {
    const w = mount(LayerPanel, { props });
    expect(w.findAll('[data-test=layer]')).toHaveLength(2);
    const items = w.findAll('[data-test=feature-item]');
    expect(items.map((i) => i.text())).toEqual(['RathausMarker', 'Untitled locationLine']);
    expect(w.text()).toContain('No locations in this layer.');
  });

  it('shows the empty state without layers', () => {
    expect(mount(LayerPanel, { props: { ...props, layers: [], features: [] } }).text()).toContain(
      'No layers yet.',
    );
  });

  it('emits select, add, toggle and rename (only for real changes)', async () => {
    const w = mount(LayerPanel, { props });
    await w.findAll('[data-test=feature-item]')[1]?.trigger('click');
    await w.find('[data-test=add-layer]').trigger('click');
    await w.findAll('[data-test=toggle-layer]')[1]?.trigger('click');
    expect(w.emitted('select')).toEqual([[101]]);
    expect(w.emitted('add-layer')).toHaveLength(1);
    expect(w.emitted('toggle-layer')).toEqual([[11, true]]);
    const title = w.findAll('input[data-test=layer-title]')[0]!;
    await title.trigger('focus');
    await title.trigger('focusin');
    expect(w.emitted('update:activeLayerId')).toEqual([[10]]);
    await title.setValue('Renamed');
    await title.trigger('blur');
    await title.trigger('focusout');
    await new Promise((resolve) => setTimeout(resolve, 5));
    await title.trigger('focus');
    await title.trigger('focusin');
    await title.setValue('   ');
    await title.trigger('blur');
    await title.trigger('focusout');
    await new Promise((resolve) => setTimeout(resolve, 5));
    expect(w.emitted('rename-layer')).toEqual([[10, 'Renamed']]);
  });

  it('moves layers up and down but not past the ends', async () => {
    const w = mount(LayerPanel, { props });
    expect(w.findAll('[data-test=move-up]')[0]!.attributes('disabled')).toBeDefined();
    expect(w.findAll('[data-test=move-down]')[1]!.attributes('disabled')).toBeDefined();
    await w.findAll('[data-test=move-down]')[0]!.trigger('click');
    await w.findAll('[data-test=move-up]')[1]!.trigger('click');
    expect(w.emitted('move-layer')).toEqual([
      [10, 1],
      [11, -1],
    ]);
  });

  it('edits the layer style: zoom range, width, opacity, pattern and colour', async () => {
    const withStyle = {
      ...props,
      layers: [
        makeLayer({ style: { minZoom: 5, color: '#112233' } }),
        makeLayer({ id: 11, title: 'Second' }),
      ],
    };
    const w = mount(LayerPanel, { props: withStyle });
    expect(w.find('[data-test=layer-form]').exists()).toBe(false);
    await w.findAll('[data-test=layer-settings]')[0]!.trigger('click');
    expect(w.find<HTMLInputElement>('input[data-test=layer-min-zoom]').element.value).toBe('5');
    expect(w.find<HTMLInputElement>('input[data-test=layer-color]').element.value).toBe('#112233');
    await blur(w, 'input[data-test=layer-min-zoom]', '5');
    expect(w.emitted('style-layer')).toBeUndefined();
    await blur(w, 'input[data-test=layer-max-zoom]', '99');
    await blur(w, 'input[data-test=layer-weight]', '4');
    await blur(w, 'input[data-test=layer-opacity]', '0.5');
    await blur(w, 'input[data-test=layer-min-zoom]', '');
    const dash = w
      .findAllComponents({ name: 'QSelect' })
      .find((c) => c.vm.$attrs['data-test'] === 'layer-dash')!;
    dash.vm.$emit('update:modelValue', 'dotted');
    const color = w.find<HTMLInputElement>('input[data-test=layer-color]');
    color.element.value = '#abcdef';
    await color.trigger('change');
    expect(w.emitted('style-layer')).toEqual([
      [10, { minZoom: 5, color: '#112233', maxZoom: 24 }],
      [10, { minZoom: 5, color: '#112233', weight: 4 }],
      [10, { minZoom: 5, color: '#112233', opacity: 0.5 }],
      [10, { color: '#112233' }],
      [10, { minZoom: 5, color: '#112233', dash: 'dotted' }],
      [10, { minZoom: 5, color: '#abcdef' }],
    ]);
    await w.findAll('[data-test=layer-settings]')[0]!.trigger('click');
    expect(w.find('[data-test=layer-form]').exists()).toBe(false);
  });

  it('sets a layer fill colour that follows the layer colour until chosen', async () => {
    const w = mount(LayerPanel, {
      props: { ...props, layers: [makeLayer({ style: { color: '#112233' } })] },
    });
    await w.find('[data-test=layer-settings]').trigger('click');
    const fill = w.find<HTMLInputElement>('input[data-test=layer-fill-color]');
    expect(fill.element.value).toBe('#112233');
    expect(w.find('[data-test=layer-fill-color-reset]').exists()).toBe(false);
    fill.element.value = '#00ff00';
    await fill.trigger('change');
    await w.setProps({
      layers: [makeLayer({ style: { color: '#112233', fillColor: '#00ff00' } })],
    });
    expect(w.find<HTMLInputElement>('input[data-test=layer-fill-color]').element.value).toBe(
      '#00ff00',
    );
    await w.find('[data-test=layer-fill-color-reset]').trigger('click');
    expect(w.emitted('style-layer')).toEqual([
      [10, { color: '#112233', fillColor: '#00ff00' }],
      [10, { color: '#112233' }],
    ]);
  });

  it('sets and clears the default marker icon without changing the other layer styles', async () => {
    const layer = makeLayer({ style: { color: '#112233', opacity: 0.75 } });
    const w = mount(LayerPanel, { props: { ...props, layers: [layer] } });
    await w.find('[data-test=layer-settings]').trigger('click');
    const icon = w
      .findAllComponents({ name: 'QSelect' })
      .find((component) => component.vm.$attrs['data-test'] === 'layer-marker-icon')!;
    icon.vm.$emit('update:modelValue', 'builtin:tree');
    const style = { ...layer.style, icon: 'builtin:tree' };
    expect(w.emitted('style-layer')?.[0]).toEqual([layer.id, style]);
    await w.setProps({ layers: [{ ...layer, style }] });
    icon.vm.$emit('update:modelValue', null);
    expect(w.emitted('style-layer')?.[1]).toEqual([layer.id, layer.style]);
  });

  it('edits style rules per category', async () => {
    const categories = [makeCategory(), makeCategory({ id: 22, title: 'Lakes' })];
    const layer = makeLayer({
      style: { rules: [{ categoryId: 20, style: { color: '#112233' } }] },
    });
    const w = mount(LayerPanel, { props: { ...props, layers: [layer], categories } });
    await w.find('[data-test=layer-settings]').trigger('click');
    expect(w.findAll('[data-test=rule]')).toHaveLength(1);
    const color = w.find<HTMLInputElement>('input[data-test=rule-color]');
    expect(color.element.value).toBe('#112233');
    color.element.value = '#445566';
    await color.trigger('change');
    const select = w
      .findAllComponents({ name: 'QSelect' })
      .find((c) => c.vm.$attrs['data-test'] === 'rule-category')!;
    select.vm.$emit('update:modelValue', 22);
    await w.find('[data-test=rule-add]').trigger('click');
    await w.find('[data-test=rule-remove]').trigger('click');
    expect(w.emitted('style-layer')).toEqual([
      [10, { rules: [{ categoryId: 20, style: { color: '#445566' } }] }],
      [10, { rules: [{ categoryId: 22, style: { color: '#112233' } }] }],
      [
        10,
        {
          rules: [
            { categoryId: 20, style: { color: '#112233' } },
            { categoryId: 22, style: { color: '#2563eb' } },
          ],
        },
      ],
      [10, {}],
    ]);
    const none = mount(LayerPanel, { props: { ...props, layers: [layer] } });
    await none.find('[data-test=layer-settings]').trigger('click');
    expect(none.find('[data-test=rules]').exists()).toBe(false);
  });

  it('asks before deleting a layer', async () => {
    const w = mount(LayerPanel, { props, attachTo: document.body });
    await w.findAll('[data-test=delete-layer]')[1]?.trigger('click');
    await flushPromises();
    expect(document.body.textContent).toContain('Second');
    expect(w.emitted('delete-layer')).toBeUndefined();
    document.body.querySelector<HTMLElement>('[data-test=confirm]')?.click();
    await flushPromises();
    expect(w.emitted('delete-layer')).toEqual([[11]]);
  });
});

describe('FeatureForm', () => {
  const feature = () =>
    makeFeature({
      properties: { ...makeFeature().properties, title: 'Rathaus', link: 'https://example.org' },
      style: { color: '#336699' },
    });

  it('edits additional fields: add, complete rows only, remove', async () => {
    const f = makeFeature({
      properties: { ...makeFeature().properties, fields: [{ label: 'Hours', value: '9-17' }] },
    });
    const w = mount(FeatureForm, { props: { feature: f } });
    expect(w.findAll('[data-test=field-row]')).toHaveLength(1);
    expect(w.find<HTMLInputElement>('input[data-test=field-label]').element.value).toBe('Hours');
    await w.find('[data-test=field-add]').trigger('click');
    expect(w.findAll('[data-test=field-row]')).toHaveLength(2);
    await blur(w, 'input[data-test=field-value]', '9-17');
    expect(w.emitted('patch')).toBeUndefined();
    const labels = w.findAll<HTMLInputElement>('input[data-test=field-label]');
    await labels[1]!.trigger('focus');
    await labels[1]!.trigger('focusin');
    await labels[1]!.setValue(' Phone ');
    await labels[1]!.trigger('blur');
    await labels[1]!.trigger('focusout');
    await new Promise((resolve) => setTimeout(resolve, 5));
    expect(w.emitted('patch')?.at(-1)).toEqual([
      {
        properties: {
          fields: [
            { label: 'Hours', value: '9-17' },
            { label: 'Phone', value: '' },
          ],
        },
      },
    ]);
    await w.findAll('[data-test=field-remove]')[0]!.trigger('click');
    expect(w.emitted('patch')?.at(-1)).toEqual([
      { properties: { fields: [{ label: 'Phone', value: '' }] } },
    ]);
  });

  it('asks to draw another part', async () => {
    const w = mount(FeatureForm, { props: { feature: feature() } });
    await w.find('[data-test=add-part]').trigger('click');
    expect(w.emitted('addPart')).toHaveLength(1);
  });

  it('hides the add button at the field limit', () => {
    const fields = Array.from({ length: 10 }, (_, i) => ({ label: `L${i}`, value: 'v' }));
    const w = mount(FeatureForm, {
      props: { feature: makeFeature({ properties: { ...makeFeature().properties, fields } }) },
    });
    expect(w.find('[data-test=field-add]').exists()).toBe(false);
  });

  it('shows the length of lines in metres or kilometres and nothing for other shapes', () => {
    const long = mount(FeatureForm, {
      props: {
        feature: makeFeature({
          geometry: {
            type: 'LineString',
            coordinates: [
              [0, 0],
              [0, 1],
            ],
          },
        }),
      },
    });
    expect(long.find('[data-test=length]').text()).toBe('111.20 km');
    const short = mount(FeatureForm, {
      props: {
        feature: makeFeature({
          geometry: {
            type: 'LineString',
            coordinates: [
              [0, 0],
              [0, 0.003],
            ],
          },
        }),
      },
    });
    expect(short.find('[data-test=length]').text()).toBe('334 m');
    expect(
      mount(FeatureForm, { props: { feature: feature() } })
        .find('[data-test=length]')
        .exists(),
    ).toBe(false);
  });

  it('assigns categories and opens the management dialog', async () => {
    const w = mount(FeatureForm, {
      props: {
        feature: { ...feature(), categories: [20] },
        categories: [makeCategory(), makeCategory({ id: 22, title: 'Lakes' })],
        canManageCategories: true,
      },
      attachTo: document.body,
    });
    const select = w
      .findAllComponents({ name: 'QSelect' })
      .find((c) => c.vm.$attrs['data-test'] === 'categories')!;
    select.vm.$emit('update:modelValue', [20, 22]);
    expect(w.emitted('patch')).toEqual([[{ categories: [20, 22] }]]);
    await w.find('[data-test=manage-categories]').trigger('click');
    expect(w.emitted('manageCategories')).toHaveLength(1);
    const plain = mount(FeatureForm, { props: { feature: feature() } });
    expect(plain.find('[data-test=categories]').exists()).toBe(false);
  });

  it('edits width, pattern and opacity of lines and the fill of areas only', async () => {
    const line = makeFeature({
      geometry: {
        type: 'LineString',
        coordinates: [
          [8, 49],
          [8.1, 49.1],
        ],
      },
      style: { weight: 6 },
    });
    const w = mount(FeatureForm, { props: { feature: line } });
    expect(w.find('input[data-test=weight]').exists()).toBe(true);
    expect(w.find('[data-test=fill-opacity]').exists()).toBe(false);
    expect(w.find('[data-test=lon]').exists()).toBe(false);
    expect(w.find<HTMLInputElement>('input[data-test=weight]').element.value).toBe('6');
    await blur(w, 'input[data-test=weight]', '99');
    await blur(w, 'input[data-test=opacity]', '0.4');
    w.findAllComponents({ name: 'QSelect' })
      .find((c) => c.vm.$attrs['data-test'] === 'dash')!
      .vm.$emit('update:modelValue', 'dashed');
    expect(w.emitted('patch')).toEqual([
      [{ style: { weight: 20 } }],
      [{ style: { weight: 6, opacity: 0.4 } }],
      [{ style: { weight: 6, dash: 'dashed' } }],
    ]);
    const area = mount(FeatureForm, {
      props: {
        feature: makeFeature({
          geometry: {
            type: 'Polygon',
            coordinates: [
              [
                [8, 49],
                [8.1, 49],
                [8.1, 49.1],
                [8, 49],
              ],
            ],
          },
        }),
      },
    });
    expect(area.find<HTMLInputElement>('input[data-test=fill-opacity]').element.value).toBe('0.25');
    await blur(area, 'input[data-test=fill-opacity]', '0.6');
    expect(area.emitted('patch')).toEqual([[{ style: { fillOpacity: 0.6 } }]]);
    expect(area.text()).toContain('Outline color');
    const fill = area.find<HTMLInputElement>('input[data-test=fill-color]');
    expect(fill.element.value).toBe('#c0392b');
    expect(area.find('[data-test=fill-color-reset]').exists()).toBe(false);
    fill.element.value = '#00ff00';
    await fill.trigger('change');
    expect(area.emitted('patch')![1]).toEqual([{ style: { fillColor: '#00ff00' } }]);
    await area.setProps({
      feature: { ...area.props('feature'), style: { color: '#ff0000', fillColor: '#00ff00' } },
    });
    expect(area.find<HTMLInputElement>('input[data-test=fill-color]').element.value).toBe(
      '#00ff00',
    );
    await area.find('[data-test=fill-color-reset]').trigger('click');
    expect(area.emitted('patch')![2]).toEqual([{ style: { color: '#ff0000' } }]);
    const points = mount(FeatureForm, {
      props: { feature: makeFeature({ geometry: { type: 'MultiPoint', coordinates: [[8, 49]] } }) },
    });
    expect(points.find('input[data-test=weight]').exists()).toBe(false);
    expect(points.find('input[data-test=fill-color]').exists()).toBe(false);
  });

  it('shows the current values and the coordinates of a point', () => {
    const w = mount(FeatureForm, { props: { feature: feature() } });
    expect(w.find<HTMLInputElement>('input[data-test=title]').element.value).toBe('Rathaus');
    expect(w.find<HTMLInputElement>('input[data-test=lon]').element.value).toBe('8.4');
    expect(w.find<HTMLInputElement>('input[data-test=color]').element.value).toBe('#336699');
  });

  it('commits text changes only when they changed', async () => {
    const w = mount(FeatureForm, { props: { feature: feature() } });
    await blur(w, 'input[data-test=title]');
    expect(w.emitted('patch')).toBeUndefined();
    await blur(w, 'input[data-test=title]', 'Neues Rathaus');
    await blur(w, 'textarea[data-test=description]', 'Text');
    await blur(w, 'input[data-test=address]', 'Markt 1');
    expect(w.emitted('patch')).toEqual([
      [{ properties: { title: 'Neues Rathaus' } }],
      [{ properties: { description: 'Text' } }],
      [{ properties: { address: 'Markt 1' } }],
    ]);
  });

  it('validates links client side', async () => {
    const w = mount(FeatureForm, { props: { feature: feature() } });
    await blur(w, 'input[data-test=link]', 'javascript:alert(1)');
    expect(w.text()).toContain('Enter an http(s), mailto or tel link.');
    expect(w.emitted('patch')).toBeUndefined();
    await blur(w, 'input[data-test=link]', 'mailto:a@example.org');
    await blur(w, 'input[data-test=link]', '');
    expect(w.emitted('patch')).toEqual([
      [{ properties: { link: 'mailto:a@example.org' } }],
      [{ properties: { link: null } }],
    ]);
  });

  it('validates coordinates and emits valid ones', async () => {
    const w = mount(FeatureForm, { props: { feature: feature() } });
    await blur(w, 'input[data-test=lon]', '999');
    expect(w.find('[data-test=coord-error]').exists()).toBe(true);
    expect(w.emitted('coordinates')).toBeUndefined();
    await blur(w, 'input[data-test=lon]', '9.5');
    await blur(w, 'input[data-test=lat]', '50.25');
    expect(w.find('[data-test=coord-error]').exists()).toBe(false);
    expect(w.emitted('coordinates')).toEqual([
      [9.5, 49],
      [9.5, 50.25],
    ]);
  });

  it('has no coordinate inputs for lines and polygons', () => {
    const w = mount(FeatureForm, {
      props: {
        feature: makeFeature({
          geometry: {
            type: 'Polygon',
            coordinates: [
              [
                [0, 0],
                [1, 0],
                [1, 1],
                [0, 0],
              ],
            ],
          },
        }),
      },
    });
    expect(w.find('input[data-test=lon]').exists()).toBe(false);
    expect(w.text()).toContain('Area');
  });

  it('changes icon and colour, and deletes', async () => {
    const w = mount(FeatureForm, { props: { feature: feature() } });
    w.findComponent({ name: 'QSelect' }).vm.$emit('update:modelValue', 'builtin:star');
    const color = w.find<HTMLInputElement>('input[data-test=color]');
    color.element.value = '#00ff00';
    await color.trigger('change');
    await w.find('[data-test=delete]').trigger('click');
    expect(w.emitted('patch')).toEqual([
      [{ properties: { icon: 'builtin:star' } }],
      [{ style: { color: '#00ff00' } }],
    ]);
    expect(w.emitted('delete')).toHaveLength(1);
  });

  it('offers a media icon option when one is set', () => {
    const w = mount(FeatureForm, {
      props: {
        feature: makeFeature({ properties: { ...makeFeature().properties, icon: 'media:7' } }),
      },
    });
    expect(w.findComponent({ name: 'QSelect' }).props('options')).toEqual(
      expect.arrayContaining([{ value: 'media:7', label: 'Media library icon' }]),
    );
  });

  it('chooses a media library icon', async () => {
    const w = mount(FeatureForm, { props: { feature: feature() } });
    await w.find('[data-test=choose-icon]').trigger('click');
    await flushPromises();
    expect(w.emitted('patch')).toEqual([
      [{ properties: { icon: 'media:9', icon_url: 'https://example.org/thumb.jpg' } }],
    ]);
    vi.mocked(pickImage).mockResolvedValueOnce(null);
    await w.find('[data-test=choose-icon]').trigger('click');
    await flushPromises();
    expect(w.emitted('patch')).toHaveLength(1);
  });

  it('chooses and removes an image through the media library', async () => {
    const w = mount(FeatureForm, { props: { feature: feature() } });
    await w.find('[data-test=choose-image]').trigger('click');
    await flushPromises();
    expect(w.emitted('patch')).toEqual([[{ properties: { image_id: 9 } }]]);
    expect(w.find('img').attributes('src')).toBe('https://example.org/thumb.jpg');
    await w.setProps({
      feature: makeFeature({ properties: { ...makeFeature().properties, image_id: 9 } }),
    });
    await w.find('[data-test=remove-image]').trigger('click');
    expect(w.emitted('patch')?.[1]).toEqual([{ properties: { image_id: null } }]);
    vi.mocked(pickImage).mockResolvedValueOnce(null);
    await w.find('[data-test=choose-image]').trigger('click');
    await flushPromises();
    expect(w.emitted('patch')).toHaveLength(2);
  });
});

describe('MapSettingsForm', () => {
  const props = {
    map: makeMap(),
    providers: [makeProvider(), makeProvider({ id: 2, name: 'Off', enabled: false })],
  };

  it('offers only enabled providers and the default option', () => {
    const w = mount(MapSettingsForm, { props });
    const options = w
      .findAllComponents({ name: 'QSelect' })
      .find((s) =>
        (s.props('options') as Array<{ label: string }>).some(
          (o) => o.label === 'Default provider',
        ),
      )!
      .props('options') as Array<{ label: string }>;
    expect(options.map((o) => o.label)).toEqual(['Default provider', 'OpenStreetMap']);
  });

  it('commits text, viewport and display values on blur', async () => {
    const w = mount(MapSettingsForm, { props });
    await blur(w, 'input[data-test=title]', 'Neuer Titel');
    await blur(w, 'input[data-test=slug]', 'neuer-titel');
    await blur(w, 'textarea[data-test=description]', 'Beschreibung');
    await blur(w, 'input[data-test=lon]', '9');
    await blur(w, 'input[data-test=height]', '650');
    await blur(w, 'input[data-test=aspect]', '16:9');
    await blur(w, 'input[data-test=aspect]', ' ');
    const events = w.emitted('patch')!.map((e) => e[0]);
    expect(events).toEqual([
      { title: 'Neuer Titel' },
      { slug: 'neuer-titel' },
      { description: 'Beschreibung' },
      { viewport: { center: [9, 49], zoom: 10, minZoom: 2, maxZoom: 18 } },
      { settings: { height: 650, aspectRatio: null } },
      { settings: { height: 650, aspectRatio: '16:9' } },
      { settings: { height: 650, aspectRatio: null } },
    ]);
  });

  it('does not emit unchanged text', async () => {
    const w = mount(MapSettingsForm, { props });
    await blur(w, 'input[data-test=title]');
    expect(w.emitted('patch')).toBeUndefined();
  });

  it('groups the switches by map, locations and markers', () => {
    const w = mount(MapSettingsForm, { props });
    const groups = w
      .findAll('[role=group][aria-labelledby^=swmap-group]')
      .map((g) => [
        w.find(`#${g.attributes('aria-labelledby')}`).text(),
        g.findAll('[data-test^=toggle-]').map((x) => x.attributes('data-test')!.slice(7)),
      ]);
    expect(groups).toEqual([
      [
        'Map',
        ['drag', 'touch', 'scrollZoom', 'zoomControls', 'fullscreen', 'scale', 'clickToLoad'],
      ],
      ['Locations', ['showList', 'showSearch', 'showCategoryFilter', 'ajax']],
      ['Markers', ['cluster']],
    ]);
  });

  it('toggles interaction settings, auto bounds, status and provider', async () => {
    const w = mount(MapSettingsForm, { props });
    await w.find('[data-test=toggle-scrollZoom]').trigger('click');
    await w.find('[data-test=toggle-clickToLoad]').trigger('click');
    await w.find('[data-test=toggle-showSearch]').trigger('click');
    await w.find('[data-test=auto-bounds]').trigger('click');
    for (const select of w.findAllComponents({ name: 'QSelect' }))
      select.vm.$emit('update:modelValue', 'published');
    const events = w.emitted('patch')!.map((e) => e[0]);
    expect(events).toEqual(
      expect.arrayContaining([
        { settings: { scrollZoom: true } },
        { settings: { clickToLoad: true } },
        { settings: { showSearch: false } },
        { viewport: { autoBounds: false } },
        { status: 'published' },
      ]),
    );
  });

  it('emits use-current-view and disables publishing without capability', async () => {
    configure(['swmap_edit_maps']);
    const w = mount(MapSettingsForm, { props });
    await w.find('[data-test=use-view]').trigger('click');
    expect(w.emitted('use-current-view')).toHaveLength(1);
    const status = w
      .findAllComponents({ name: 'QSelect' })
      .find((s) =>
        (s.props('options') as Array<{ value: string }>).some((o) => o.value === 'draft'),
      )!;
    expect(status.props('disable')).toBe(true);
  });
});
