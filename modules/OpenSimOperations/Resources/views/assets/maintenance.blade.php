<script>@verbatim
(() => {
  'use strict';
  const timers = [...document.querySelectorAll('[data-maintenance-countdown]')];
  if (!timers.length) return;
  let interval;
  const update = () => {
    let pending = false;
    timers.forEach(timer => {
      const seconds = Math.max(0, Math.ceil((Date.parse(timer.dataset.maintenanceCountdown) - Date.now()) / 1000));
      if (!Number.isFinite(seconds)) return;
      if (!seconds) { timer.textContent = 'Scheduled time elapsed — automatic release on the next cron run'; return; }
      pending = true;
      timer.textContent = `${Math.floor(seconds / 3600)}h ${String(Math.floor(seconds / 60) % 60).padStart(2, '0')}m ${String(seconds % 60).padStart(2, '0')}s remaining`;
    });
    if (!pending && interval) clearInterval(interval);
  };
  update();
  interval = setInterval(update, 1000);
})();

@endverbatim</script>
