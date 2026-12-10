<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { api } from '@/api';
import type { MigrationReport, MigrationSourceData, MigrationSourceKey } from '@/api';
import type { ApiError } from '@/api/client';
import { isApiError } from '@/api/client';
import { useNotify } from '@/composables/useNotify';
import { errorMessage } from '@/utils/errors';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataState from '@/components/ui/DataState.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import StatusChip from '@/components/ui/StatusChip.vue';
import SwmapCard from '@/components/ui/SwmapCard.vue';

const { t, te } = useI18n();
const notify = useNotify();

const sources = ref<MigrationSourceData[] | null>(null);
const loading = ref(false);
const loadError = ref<ApiError | null>(null);
const selected = reactive<Record<string, number[]>>({});
const running = ref<MigrationSourceKey | null>(null);
const confirmFor = ref<MigrationSourceKey | null>(null);
const report = ref<MigrationReport | null>(null);

const available = computed(() => (sources.value ?? []).filter((s) => s.available));

async function load(): Promise<void> {
  loading.value = true;
  loadError.value = null;
  try {
    sources.value = (await api().migrations.list()).sources;
  } catch (error) {
    if (isApiError(error)) loadError.value = error;
    notify.error(errorMessage(error, t('app.loadFailed')));
  } finally {
    loading.value = false;
  }
}

function selection(source: MigrationSourceKey): number[] {
  return selected[source] ?? [];
}

function toggle(source: MigrationSourceKey, id: number, on: boolean): void {
  const ids = selection(source).filter((x) => x !== id);
  selected[source] = on ? [...ids, id] : ids;
}

function allSelected(source: MigrationSourceData): boolean {
  return source.maps.length > 0 && selection(source.source).length === source.maps.length;
}

function toggleAll(source: MigrationSourceData, on: boolean): void {
  selected[source.source] = on ? source.maps.map((m) => m.id) : [];
}

function noticeText(code: string, n: number): string {
  const key = `migration.notices.${code}`;
  return te(key) ? t(key, { n }) : `${code}: ${n}`;
}

/** Maps migrated before are created again only after a confirmation. */
function start(source: MigrationSourceData): void {
  const ids = selection(source.source);
  if (source.maps.some((m) => ids.includes(m.id) && m.migrated_map_id !== null)) {
    confirmFor.value = source.source;
    return;
  }
  void run(source.source);
}

async function run(source: MigrationSourceKey): Promise<void> {
  running.value = source;
  try {
    const result = await api().migrations.run(source, selection(source));
    report.value = result;
    selected[source] = [];
    notify.success(t('migration.done', { n: result.maps.length }));
    await load();
  } catch (error) {
    notify.error(
      isApiError(error) && error.code === 'swmap_import_rejected'
        ? t('migration.tooLarge')
        : errorMessage(error, t('migration.failed')),
    );
  } finally {
    running.value = null;
  }
}

const confirmOpen = computed({
  get: () => confirmFor.value !== null,
  set: (open: boolean) => {
    if (!open) confirmFor.value = null;
  },
});

function confirmAgain(): void {
  const source = confirmFor.value;
  confirmFor.value = null;
  if (source !== null) void run(source);
}

onMounted(load);
</script>

<template>
  <div>
    <PageHeader :title="t('migration.title')" />
    <SwmapCard
      v-if="report"
      icon="r_check_circle"
      :title="t('migration.result')"
      accent
      data-test="report"
    >
      <p>{{ t('migration.replaceEmbeds') }}</p>
      <q-markup-table flat dense>
        <tbody>
          <tr v-for="map in report.maps" :key="map.id">
            <td>
              <router-link :to="{ name: 'editor', params: { id: map.id } }">{{
                map.title
              }}</router-link>
            </td>
            <td>
              <code>[sw_map id="{{ map.id }}"]</code>
            </td>
          </tr>
        </tbody>
      </q-markup-table>
    </SwmapCard>
    <DataState
      :loading="loading"
      :error="loadError"
      :empty="sources === null"
      variant="block"
      @retry="load"
    >
      <EmptyState
        v-if="available.length === 0"
        :title="t('migration.none')"
        illustration="search"
        data-test="none"
      />
      <SwmapCard
        v-for="source in available"
        :key="source.source"
        icon="r_drive_file_move"
        :title="source.label"
        class="q-mb-md"
        :data-test="`source-${source.source}`"
      >
        <q-markup-table flat dense>
          <thead>
            <tr>
              <th scope="col" class="text-left" style="width: 40px">
                <q-checkbox
                  :model-value="allSelected(source)"
                  :aria-label="t('migration.selectAll')"
                  dense
                  data-test="select-all"
                  @update:model-value="toggleAll(source, $event)"
                />
              </th>
              <th scope="col" class="text-left">{{ t('migration.map') }}</th>
              <th scope="col" class="text-right">{{ t('migration.objects') }}</th>
              <th scope="col" class="text-left">{{ t('migration.notes') }}</th>
              <th scope="col" class="text-left">{{ t('migration.state') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="map in source.maps" :key="map.id" :data-test="`map-${map.id}`">
              <td>
                <q-checkbox
                  :model-value="selection(source.source).includes(map.id)"
                  :aria-label="t('migration.select', { title: map.title })"
                  dense
                  data-test="select"
                  @update:model-value="toggle(source.source, map.id, $event)"
                />
              </td>
              <td>{{ map.title }}</td>
              <td class="text-right" data-test="features">{{ map.features }}</td>
              <td data-test="notices">
                <ul v-if="Object.keys(map.notices).length > 0" class="swmap-migration__notices">
                  <li v-for="(n, code) in map.notices" :key="code">{{ noticeText(code, n) }}</li>
                </ul>
              </td>
              <td>
                <router-link
                  v-if="map.migrated_map_id !== null"
                  :to="{ name: 'editor', params: { id: map.migrated_map_id } }"
                  data-test="migrated"
                >
                  <StatusChip
                    dense
                    kind="success"
                    icon="r_check_circle"
                    :label="t('migration.migrated')"
                  />
                </router-link>
              </td>
            </tr>
          </tbody>
        </q-markup-table>
        <template #actions>
          <q-btn
            color="primary"
            no-caps
            unelevated
            icon="r_drive_file_move"
            :label="t('migration.run')"
            :disable="selection(source.source).length === 0 || running !== null"
            :loading="running === source.source"
            data-test="run"
            @click="start(source)"
          />
        </template>
      </SwmapCard>
    </DataState>
    <ConfirmDialog
      v-model="confirmOpen"
      :title="t('migration.againTitle')"
      :message="t('migration.againConfirm')"
      :confirm-label="t('migration.again')"
      color="primary"
      @confirm="confirmAgain"
    />
  </div>
</template>

<style scoped>
.swmap-migration__notices {
  margin: 0;
  padding-left: 18px;
}
</style>
