import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises } from '@vue/test-utils';
import { notifier } from './notifier';
import MigrationView from '@/features/migration/MigrationView.vue';
import { ApiError } from '@/api/client';
import { configure, fakeApi, mountView } from './helpers';

vi.mock('@/composables/useNotify', async () => {
  const { notifier: spy } = await import('./notifier');
  return { useNotify: () => spy };
});

let api: ReturnType<typeof fakeApi>;

beforeEach(() => {
  document.body.innerHTML = '';
  configure();
  api = fakeApi();
  notifier.success.mockClear();
  notifier.error.mockClear();
});

async function select(w: Awaited<ReturnType<typeof mountView>>, row: string): Promise<void> {
  await w.find(`[data-test=${row}] [data-test=select]`).trigger('click');
}

describe('MigrationView', () => {
  it('lists the maps of available plugins with their notes', async () => {
    const w = await mountView(MigrationView);
    expect(w.find('[data-test=source-wp-go-maps]').text()).toContain('WP Go Maps');
    expect(w.find('[data-test=source-mappress]').exists()).toBe(false);
    expect(w.find('[data-test=map-1] [data-test=features]').text()).toBe('6');
    expect(w.find('[data-test=map-1] [data-test=notices]').text()).toContain(
      'Line and fill colour merged into one colour: 1',
    );
    expect(w.find('[data-test=map-1] [data-test=migrated]').exists()).toBe(false);
    expect(w.find('[data-test=map-2] [data-test=migrated]').text()).toContain('Migrated');
    expect(w.find('[data-test=run]').attributes('disabled')).toBeDefined();
  });

  it('shows unknown notice codes as they come', async () => {
    api.migrations.list.mockResolvedValueOnce({
      sources: [
        {
          source: 'mappress',
          label: 'MapPress',
          available: true,
          maps: [
            {
              id: 3,
              title: 'X',
              features: 0,
              skipped: 0,
              notices: { future_code: 2 },
              migrated_map_id: null,
            },
          ],
        },
      ],
    } as never);
    const w = await mountView(MigrationView);
    expect(w.find('[data-test=map-3] [data-test=notices]').text()).toBe('future_code: 2');
  });

  it('says so when no plugin data was found', async () => {
    api.migrations.list.mockResolvedValueOnce({
      sources: [{ source: 'mappress', label: 'MapPress', available: false, maps: [] }],
    } as never);
    const w = await mountView(MigrationView);
    expect(w.find('[data-test=none]').text()).toContain('No maps from WP Go Maps or MapPress');
  });

  it('migrates the selection and shows the new shortcodes', async () => {
    const w = await mountView(MigrationView);
    await select(w, 'map-1');
    await w.find('[data-test=run]').trigger('click');
    await flushPromises();
    expect(api.migrations.run).toHaveBeenCalledWith('wp-go-maps', [1]);
    expect(notifier.success).toHaveBeenCalledWith('1 map(s) created as drafts.');
    expect(w.find('[data-test=report]').text()).toContain('[sw_map id="51"]');
    expect(w.find('[data-test=report]').text()).toContain('Map 1');
    expect(api.migrations.list).toHaveBeenCalledTimes(2);
  });

  it('selects all and asks before migrating maps again', async () => {
    const w = await mountView(MigrationView);
    await w.find('[data-test=select-all]').trigger('click');
    await w.find('[data-test=run]').trigger('click');
    await flushPromises();
    expect(api.migrations.run).not.toHaveBeenCalled();
    const confirm = document.querySelector<HTMLElement>('[data-test=confirm]');
    expect(document.body.textContent).toContain('Maps migrated before are created again');
    confirm?.click();
    await flushPromises();
    expect(api.migrations.run).toHaveBeenCalledWith('wp-go-maps', [1, 2]);
  });

  it('deselects single maps and all maps again', async () => {
    const w = await mountView(MigrationView);
    await w.find('[data-test=select-all]').trigger('click');
    await select(w, 'map-2');
    await w.find('[data-test=run]').trigger('click');
    await flushPromises();
    expect(api.migrations.run).toHaveBeenCalledWith('wp-go-maps', [1]);
    await w.find('[data-test=select-all]').trigger('click');
    await w.find('[data-test=select-all]').trigger('click');
    expect(w.find('[data-test=run]').attributes('disabled')).toBeDefined();
  });

  it('explains rejected selections and other failures', async () => {
    const rejected = new ApiError('swmap_import_rejected', 'The file cannot be imported.', 422);
    api.migrations.run.mockRejectedValueOnce(rejected);
    const w = await mountView(MigrationView);
    await select(w, 'map-1');
    await w.find('[data-test=run]').trigger('click');
    await flushPromises();
    expect(notifier.error).toHaveBeenCalledWith(
      expect.stringContaining('The selection exceeds the import limits'),
    );
    api.migrations.run.mockRejectedValueOnce(new Error('offline'));
    await w.find('[data-test=run]').trigger('click');
    await flushPromises();
    expect(notifier.error).toHaveBeenLastCalledWith('The migration failed.');
    expect(w.find('[data-test=report]').exists()).toBe(false);
  });

  it('offers a retry when loading fails', async () => {
    api.migrations.list.mockRejectedValueOnce(new ApiError('swmap_internal_error', 'Boom', 500));
    const w = await mountView(MigrationView);
    expect(notifier.error).toHaveBeenCalledWith('Boom');
    expect(w.text()).toContain('Boom');
    api.migrations.list.mockRejectedValueOnce(new Error('offline'));
    await w.find('button').trigger('click');
    await flushPromises();
    expect(notifier.error).toHaveBeenLastCalledWith('Loading failed.');
  });
});
