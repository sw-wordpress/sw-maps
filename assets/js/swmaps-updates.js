/* Deferred checks on the WordPress Plugins screen. */
(function () {
  'use strict';
  const config = window.swmapVerifiedUpdates;
  const button = document.getElementById('swmap-verified-updates-check');
  if (!config || !button) return;
  const result = document.getElementById('swmap-verified-updates-result');
  const status = document.getElementById('swmap-verified-updates-status');
  if (!result || !status) return;

  async function check(manual) {
    if (button.disabled) return;
    button.disabled = true;
    if (manual) {
      result.hidden = false;
      result.textContent = config.messages.checking;
    }
    const controller = new AbortController();
    const timer = window.setTimeout(() => controller.abort(), 90000);
    try {
      const response = await fetch(config.url, {
        signal: controller.signal,
        method: 'POST',
        credentials: 'same-origin',
        body: new URLSearchParams({ action: config.action, nonce: config.nonce, manual: manual ? '1' : '0' }),
      });
      if (!response.ok) throw new Error('Update check failed');
      const { data } = await response.json();
      if (data?.status) status.textContent = data.status;
      if (manual) {
        result.hidden = false;
        result.textContent = data?.message || config.messages.failed;
      }
    } catch {
      if (manual) result.textContent = config.messages.failed;
    } finally {
      clearTimeout(timer);
      button.disabled = false;
    }
  }

  button.addEventListener('click', () => check(true));
  if (config.due) {
    const defer = () => window.setTimeout(() => check(false), 0);
    if (document.readyState === 'complete') defer();
    else window.addEventListener('load', defer, { once: true });
  }
})();
