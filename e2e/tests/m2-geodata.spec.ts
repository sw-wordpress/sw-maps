import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';
import { authFile } from '../support/env';
import { openAdmin } from '../support/admin';
import { mockTiles } from '../support/tiles';
import { WpApi } from '../support/wp';

test.use({ storageState: authFile('administrator') });

const POLYGON_WITH_HOLE = [
  [
    [8.3, 48.9],
    [8.5, 48.9],
    [8.5, 49.1],
    [8.3, 49.1],
    [8.3, 48.9],
  ],
  [
    [8.36, 48.96],
    [8.44, 48.96],
    [8.44, 49.04],
    [8.36, 49.04],
    [8.36, 48.96],
  ],
];

const GEOJSON = JSON.stringify({
  type: 'FeatureCollection',
  features: [
    {
      type: 'Feature',
      properties: { name: 'Park', id: 'p1' },
      geometry: { type: 'Polygon', coordinates: POLYGON_WITH_HOLE },
    },
    {
      type: 'Feature',
      properties: { name: 'Hut', id: 'h1' },
      geometry: { type: 'Point', coordinates: [8.4, 49.0] },
    },
  ],
});

const GPX = `<?xml version="1.0"?><gpx version="1.1" xmlns="http://www.topografix.com/GPX/1/1">
<wpt lat="49.01" lon="8.41"><name>Start</name></wpt>
<trk><name>Rhine trail</name><trkseg><trkpt lat="49.0" lon="8.4"/><trkpt lat="49.05" lon="8.45"/></trkseg></trk></gpx>`;

const CSV = 'Name;Breite;Länge\nKiosk;49,5;8,25\nCafé;49,6;8,35\n';

async function newMap(page: Page, title: string): Promise<{ id: number; api: WpApi }> {
  const api = await WpApi.create(page);
  const map = await api.createMap(title);
  return { id: map.id, api };
}

async function openEditor(page: Page, mapId: number): Promise<void> {
  await openAdmin(page, `#/maps/${mapId}`, (p) => p.locator('.swmap-editor__canvas .ol-viewport'));
  await expect(page.locator('.swmap-editor__canvas .ol-viewport')).toBeVisible();
}

/** The dialog stays open after an import (the report is shown); close it before starting the next one. */
async function closeImport(page: Page): Promise<void> {
  await page.keyboard.press('Escape');
  await expect(page.locator('[data-test="import-dialog"]')).toHaveCount(0);
}

async function chooseFile(page: Page, name: string, content: string): Promise<void> {
  await page.locator('[data-test="import"]').click();
  await page.locator('input[data-test="file"]').setInputFiles({
    name,
    mimeType: 'text/plain',
    buffer: Buffer.from(content),
  });
}

test('import GeoJSON with a polygon hole, keep the hole through the editor, update by external id', async ({
  page,
  baseURL,
}) => {
  await mockTiles(page, baseURL!);
  const { id, api } = await newMap(page, 'E2E Import GeoJSON');
  await openEditor(page, id);
  await chooseFile(page, 'places.geojson', GEOJSON);
  await page.locator('[data-test="check"]').click();
  await expect(page.locator('[data-test="summary"]')).toContainText('2 new');
  await page.locator('[data-test="run"]').click();
  await expect(page.locator('[data-test="feature-item"]')).toHaveCount(2);

  const [layer] = await api.layers(id);
  const stored = await api.features(layer!.id);
  const polygon = stored.find((f) => f.properties['title'] === 'Park')!;
  expect((polygon.geometry as unknown as { coordinates: unknown[] }).coordinates).toHaveLength(2);

  // Re-import by external id updates instead of duplicating.
  await closeImport(page);
  await page.locator('[data-test="import"]').click();
  await page.locator('input[data-test="file"]').setInputFiles({
    name: 'places.geojson',
    mimeType: 'text/plain',
    buffer: Buffer.from(GEOJSON.replace('Hut', 'Hut renamed')),
  });
  await page.locator('[data-test="mode"]').click();
  await page.getByRole('option', { name: 'Update by external ID' }).click();
  await page.locator('[data-test="check"]').click();
  await expect(page.locator('[data-test="summary"]')).toContainText('2 updated');
  await page.locator('[data-test="run"]').click();
  await expect(
    page.locator('[data-test="feature-item"]', { hasText: 'Hut renamed' }),
  ).toBeVisible();
  expect(await api.features(layer!.id)).toHaveLength(2);
});

test('append GeoJSON markers from a layer list and save its default marker icon', async ({
  page,
  baseURL,
}) => {
  await mockTiles(page, baseURL!);
  const { id, api } = await newMap(page, 'E2E Layer marker import');
  const other = await api.addLayer(id, 'Other layer');
  const target = await api.addLayer(id, 'Destinations');
  await api.addMarker(other, 8.41, 49.02, { title: 'Existing marker' });
  await openEditor(page, id);
  const layer = page.locator('[data-test="layer"]').nth(1);
  await layer.locator('[data-test="layer-settings"]').click();
  await layer.locator('[data-test="layer-marker-icon"]').click();
  await page.getByRole('option', { name: 'Star', exact: true }).click();
  await expect(layer.locator('[data-test="layer-import"]')).toBeDisabled();
  await page.locator('[data-test="save"]').click();
  await expect(layer.locator('[data-test="layer-import"]')).toBeEnabled();

  await layer.locator('[data-test="layer-import"]').click();
  await expect(page.locator('[data-test="mode"]')).toHaveValue('Add to layer');
  await expect(page.locator('[data-test="import-dialog"] [data-test="layer"]')).toHaveValue(
    'Destinations',
  );
  const points = {
    type: 'FeatureCollection',
    features: [
      {
        type: 'Feature',
        properties: { name: 'Imported marker' },
        geometry: { type: 'Point', coordinates: [8.4, 49] },
      },
    ],
  };
  await page.locator('input[data-test="file"]').setInputFiles({
    name: 'markers.geojson',
    mimeType: 'application/geo+json',
    buffer: Buffer.from(JSON.stringify(points)),
  });
  await page.locator('[data-test="check"]').click();
  await expect(page.locator('[data-test="summary"]')).toContainText('1 new');
  await page.locator('[data-test="run"]').click();
  await expect(layer.locator('[data-test="feature-item"]')).toContainText('Imported marker');
  expect((await api.features(target)).map((feature) => feature.properties['title'])).toEqual([
    'Imported marker',
  ]);
  expect((await api.features(other)).map((feature) => feature.properties['title'])).toEqual([
    'Existing marker',
  ]);

  await closeImport(page);
  await page.reload();
  await layer.locator('[data-test="layer-settings"]').click();
  await expect(layer.locator('[data-test="layer-marker-icon"]')).toHaveValue('Star');
});

test('preview matching GeoJSON properties and name the imported layer', async ({
  page,
  baseURL,
}) => {
  await mockTiles(page, baseURL!);
  const { id, api } = await newMap(page, 'E2E GeoJSON property filter');
  await openEditor(page, id);
  const lamps = {
    type: 'FeatureCollection',
    features: [
      {
        type: 'Feature',
        properties: { name: 'Star fixture', lamp_type: 'christmas_star' },
        geometry: { type: 'Point', coordinates: [8.4, 49] },
      },
      {
        type: 'Feature',
        properties: { name: 'Round fixture', lamp_type: 'round' },
        geometry: { type: 'Point', coordinates: [8.5, 49] },
      },
    ],
  };
  await chooseFile(page, 'lamps.geojson', JSON.stringify(lamps));
  const dialog = page.locator('[data-test="import-dialog"]');
  await expect.poll(async () => (await dialog.boundingBox())!.width).toBeGreaterThan(800);
  const aboveWordPress = () =>
    dialog.evaluate((element) => {
      const rect = element.getBoundingClientRect();
      return element.contains(document.elementFromPoint(rect.left + 12, rect.top + 10));
    });
  await expect.poll(aboveWordPress).toBe(true);
  await dialog.locator('[data-test="layer-title-help-toggle"]').click();
  await expect(dialog.locator('[data-test="layer-title-help"]')).toContainText('{lamp_type}');
  await dialog.locator('input[data-test="layer-title"]').fill('Lights – {lamp_type}');
  await dialog
    .locator('textarea[data-test="property-filter"]')
    .fill('{"properties.lamp_type":"christmas_star"}');
  await dialog.locator('[data-test="check"]').click();
  await expect(dialog.locator('[data-test="summary"]')).toContainText('1 filtered out');
  await expect(dialog.locator('[data-test="resolved-layer"]')).toContainText(
    'Lights – christmas_star',
  );
  await expect(dialog.locator('[data-test="preview"]')).toContainText('Star fixture');
  await expect(dialog.locator('[data-test="preview"]')).not.toContainText('Round fixture');
  expect(await api.layers(id)).toHaveLength(0);

  await page.setViewportSize({ width: 390, height: 844 });
  await expect.poll(async () => (await dialog.boundingBox())!.width).toBeLessThan(390);
  await expect.poll(aboveWordPress).toBe(true);
  const body = dialog.locator('.swmap-import-body');
  await expect
    .poll(() => body.evaluate((element) => element.scrollWidth <= element.clientWidth))
    .toBe(true);
  await dialog.locator('[data-test="run"]').click();
  await expect(page.locator('[data-test="feature-item"]')).toContainText('Star fixture');
  await expect(
    page.locator('[data-test="layer-panel"] input[data-test="layer-title"]'),
  ).toHaveValue('Lights – christmas_star');
  const [layer] = await api.layers(id);
  expect((await api.features(layer!.id)).map((feature) => feature.properties['title'])).toEqual([
    'Star fixture',
  ]);
});

test('import a GPX track and a CSV with explicit delimiter and decimal comma', async ({
  page,
  baseURL,
}) => {
  await mockTiles(page, baseURL!);
  const { id, api } = await newMap(page, 'E2E Import GPX CSV');
  await openEditor(page, id);
  await chooseFile(page, 'trail.gpx', GPX);
  await page.locator('[data-test="check"]').click();
  await expect(page.locator('[data-test="summary"]')).toContainText('2 new');
  await page.locator('[data-test="run"]').click();
  await expect(page.locator('[data-test="feature-item"]')).toHaveCount(2);
  await expect(
    page.locator('[data-test="feature-item"]', { hasText: 'Rhine trail' }),
  ).toContainText('Line');

  await closeImport(page);
  await page.locator('[data-test="import"]').click();
  await page.locator('input[data-test="file"]').setInputFiles({
    name: 'kiosks.csv',
    mimeType: 'text/csv',
    buffer: Buffer.from(CSV),
  });
  await page.locator('[data-test="delimiter"]').click();
  await page.getByRole('option', { name: ';' }).click();
  await page.locator('[data-test="decimal"]').click();
  await page.getByRole('option', { name: ',', exact: true }).last().click();
  await page.locator('[data-test="check"]').click();
  await expect(page.locator('[data-test="summary"]')).toContainText('2 new');
  await page.locator('[data-test="run"]').click();
  await expect(page.locator('[data-test="feature-item"]')).toHaveCount(4);
  const layers = await api.layers(id);
  expect(layers).toHaveLength(2);
});

test('error cases: hostile XML is rejected, invalid entries block the import until skipped', async ({
  page,
  baseURL,
}) => {
  await mockTiles(page, baseURL!);
  const { id, api } = await newMap(page, 'E2E Import errors');
  await openEditor(page, id);

  const xxe =
    '<?xml version="1.0"?><!DOCTYPE gpx [<!ENTITY x SYSTEM "file:///etc/passwd">]><gpx><wpt lat="1" lon="1"><name>&x;</name></wpt></gpx>';
  await chooseFile(page, 'evil.gpx', xxe);
  await page.locator('[data-test="check"]').click();
  await expect(page.locator('[data-test="failure"]')).toContainText('forbidden XML declarations');
  await expect(page.locator('[data-test="run"]')).toBeDisabled();

  const mixed = JSON.stringify({
    type: 'FeatureCollection',
    features: [
      {
        type: 'Feature',
        properties: { name: 'ok' },
        geometry: { type: 'Point', coordinates: [8, 49] },
      },
      {
        type: 'Feature',
        properties: { name: 'bad' },
        geometry: { type: 'Point', coordinates: [999, 1] },
      },
    ],
  });
  await page.locator('input[data-test="file"]').setInputFiles({
    name: 'mixed.geojson',
    mimeType: 'text/plain',
    buffer: Buffer.from(mixed),
  });
  await page.locator('[data-test="check"]').click();
  await expect(page.locator('[data-test="errors"]')).toContainText('Invalid coordinates or shape.');
  await expect(page.locator('[data-test="run"]')).toBeDisabled();
  await page.locator('[data-test="skip-invalid"]').click();
  await page.locator('[data-test="run"]').click();
  await expect(page.locator('[data-test="feature-item"]')).toHaveCount(1);
  expect(await api.layers(id)).toHaveLength(1);
});

test('visitors filter the list and the map by category and search, and groups cluster', async ({
  page,
  browser,
  baseURL,
}) => {
  await mockTiles(page, baseURL!);
  const { id, api } = await newMap(page, 'E2E Filter Cluster');
  const layerId = await api.addLayer(id, 'Orte');
  const huts = await api.post<{ id: number }>('/sw-maps/v1/categories', {
    title: 'E2E Huts',
    style: { color: '#007700', icon: 'builtin:home' },
  });
  const lakes = await api.post<{ id: number }>('/sw-maps/v1/categories', { title: 'E2E Lakes' });
  const point = (lon: number, lat: number, title: string, categories: number[]) =>
    api.post(`/sw-maps/v1/layers/${layerId}/features`, {
      geometry: { type: 'Point', coordinates: [lon, lat] },
      properties: { title },
      categories,
    });
  for (let i = 0; i < 6; i++) await point(8.4 + i * 0.00002, 49.0, `Hut ${i}`, [huts.id]);
  await point(8.9, 49.5, 'Blue lake', [lakes.id]);
  await api.updateMap(id, { viewport: { center: [8.4, 49.0], zoom: 9, autoBounds: false } });
  await api.publish(id);
  const url = await api.createPage('E2E Filter page', `[sw_map id="${id}"]`);

  const visitor = await browser.newContext({ baseURL });
  const view = await visitor.newPage();
  await mockTiles(view, baseURL!);
  await view.goto(url);
  await expect(view.locator('.swmap')).toHaveAttribute('data-state', 'ready');
  await expect(view.locator('.swmap__list li:not([hidden])')).toHaveCount(7);

  // Category chips carry the marker shape as an image, not only a colour.
  const chip = view.locator('.swmap__chip', { hasText: 'E2E Lakes' });
  await expect(chip.locator('img')).toHaveAttribute('src', /^data:image\/svg\+xml/);
  await chip.click();
  await expect(chip).toHaveAttribute('aria-pressed', 'true');
  await expect(view.locator('.swmap__list li:not([hidden])')).toHaveCount(1);
  await expect(view.locator('.swmap__list li:not([hidden])')).toContainText('Blue lake');
  await chip.click();
  await view.locator('.swmap__search').fill('hut 3');
  await expect(view.locator('.swmap__list li:not([hidden])')).toHaveCount(1);
  await view.locator('.swmap__search').fill('nothing matches');
  await expect(view.locator('.swmap__empty')).toHaveText('No locations found.');
  await view.locator('.swmap__search').fill('');
  await expect(view.locator('.swmap__list li:not([hidden])')).toHaveCount(7);

  // Theme rules for bare elements must not make the controls unreadable (white text on white chips).
  const theme = await view.addStyleTag({
    content: `button, input, span, p { color: #fff; background: #fff; text-transform: uppercase; }
      body .swmap button:hover { color: #fff; background: #fff; }`,
  });
  for (const selector of ['.swmap__chip', '.swmap__chip span', '.swmap__search']) {
    await expect(view.locator(selector).first()).toHaveCSS('color', 'rgb(34, 34, 34)');
  }
  await expect(chip.locator('span')).toHaveCSS('text-transform', 'none');
  await expect(chip.locator('span')).toHaveCSS('background-color', 'rgba(0, 0, 0, 0)');
  await chip.hover();
  await expect(chip).toHaveCSS('color', 'rgb(34, 34, 34)');
  await expect(chip).toHaveCSS('background-color', 'rgb(238, 244, 251)');
  await view.screenshot({ path: 'screenshots/hostile-theme.png' });
  await theme.evaluate((node) => (node as Element).remove());

  // The six huts form one cluster; clicking it zooms in (the scale line changes).
  const scale = view.locator('.ol-scale-line-inner');
  const before = await scale.innerText();
  await view.locator('.swmap .ol-viewport').click();
  await expect.poll(async () => scale.innerText()).not.toBe(before);

  await api.updateMap(id, { settings: { showSearch: false } });
  await view.goto(url);
  await expect(view.locator('.swmap')).toHaveAttribute('data-state', 'ready');
  await expect(view.locator('.swmap__chip')).toHaveCount(2);
  await expect(view.locator('.swmap__search')).toHaveCount(0);
  await api.updateMap(id, { settings: { showSearch: true, showCategoryFilter: false } });
  await view.goto(url);
  await expect(view.locator('.swmap__search')).toBeVisible();
  await expect(view.locator('.swmap__chip')).toHaveCount(0);
  await visitor.close();
});

test('maps that load locations on demand request only the visible area', async ({
  page,
  browser,
  baseURL,
}) => {
  await mockTiles(page, baseURL!);
  const { id, api } = await newMap(page, 'E2E Ajax');
  const layerId = await api.addLayer(id, 'Orte');
  await api.addMarker(layerId, 8.4, 49.0, { title: 'Near' });
  await api.addMarker(layerId, 2.35, 48.85, { title: 'Far away' });
  await api.updateMap(id, {
    viewport: { center: [8.4, 49.0], zoom: 11, autoBounds: false },
    settings: { ajax: true },
  });
  await api.publish(id);
  const url = await api.createPage('E2E Ajax page', `[sw_map id="${id}"]`);

  const visitor = await browser.newContext({ baseURL });
  const view = await visitor.newPage();
  await mockTiles(view, baseURL!);
  const requests: string[] = [];
  view.on('request', (r) => {
    if (r.url().includes('public/maps')) requests.push(r.url());
  });
  await view.goto(url);
  await expect(view.locator('.swmap')).toHaveAttribute('data-state', 'ready');
  await expect.poll(() => requests.length).toBeGreaterThan(0);
  expect(requests[0]).toContain('bbox=');
  expect(decodeURIComponent(requests[0]!)).toMatch(/bbox=[-\d.]+,[-\d.]+,[-\d.]+,[-\d.]+/);
  // The inline payload carries no locations in this mode.
  const inline = await view.locator('script.swmap__data').evaluate((el) => el.textContent ?? '');
  expect(inline).not.toContain('Far away');
  expect(inline).not.toContain('Near');
  await visitor.close();
});
