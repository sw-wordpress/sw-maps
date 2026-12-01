import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const status = () => document.getElementById('swmap-verified-updates-status');
const result = () => document.getElementById('swmap-verified-updates-result');
const button = () => document.querySelector<HTMLButtonElement>('#swmap-verified-updates-check');

async function loadScript(due: boolean) {
  vi.stubGlobal('swmapVerifiedUpdates', {
    url: 'https://example.test/wp-admin/admin-ajax.php',
    action: 'swmap_check_github_updates',
    nonce: 'test',
    due,
    messages: { checking: 'Checking', failed: 'Failed' },
  });
  await import('../../../assets/js/swmaps-updates.js');
}

describe('native plugin row release check', () => {
  const fetch = vi.fn<typeof globalThis.fetch>();

  beforeEach(() => {
    vi.resetModules();
    fetch.mockReset();
    vi.stubGlobal('fetch', fetch);
    document.body.innerHTML = `
      <button id="swmap-verified-updates-check"></button>
      <span id="swmap-verified-updates-result" hidden></span>
      <span id="swmap-verified-updates-status"></span>`;
  });

  afterEach(() => {
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    document.body.replaceChildren();
  });

  it('disables the button while a manual check is in progress and shows a retryable failure', async () => {
    fetch.mockRejectedValueOnce(new Error('offline'));
    await loadScript(false);
    expect(fetch).not.toHaveBeenCalled();
    button()?.click();
    button()?.click();
    expect(button()?.disabled).toBe(true);
    expect(result()?.textContent).toBe('Checking');
    expect(fetch).toHaveBeenCalledTimes(1);
    const args = fetch.mock.calls[0]?.[1];
    expect(args?.method).toBe('POST');
    expect(new URLSearchParams(String(args?.body)).get('manual')).toBe('1');
    await vi.waitFor(() => expect(result()?.textContent).toBe('Failed'));
    expect(button()?.disabled).toBe(false);
  });

  it('sends one automatic check after the page load and updates the cached status', async () => {
    vi.spyOn(document, 'readyState', 'get').mockReturnValue('loading');
    fetch.mockResolvedValueOnce(Response.json({ data: { status: 'Just checked' } }));
    await loadScript(true);
    expect(fetch).not.toHaveBeenCalled();
    window.dispatchEvent(new Event('load'));
    window.dispatchEvent(new Event('load'));
    await vi.waitFor(() => expect(status()?.textContent).toBe('Just checked'));
    expect(fetch).toHaveBeenCalledTimes(1);
    expect(new URLSearchParams(String(fetch.mock.calls[0]?.[1]?.body)).get('manual')).toBe('0');
    expect(result()?.hidden).toBe(true);
  });

  it('does not send a request without the plugin row', async () => {
    document.body.replaceChildren();
    await loadScript(true);
    expect(fetch).not.toHaveBeenCalled();
  });
});
