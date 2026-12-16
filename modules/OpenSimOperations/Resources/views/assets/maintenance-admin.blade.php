<script>@verbatim
(() => {
  'use strict';
  const aircraft = document.getElementById('maintenance-aircraft');
  const jobs = document.getElementById('maintenance-job');
  const data = document.getElementById('maintenance-program-quotes');
  const pay = document.querySelector('[data-maintenance-pay]');
  if (!aircraft || !jobs || !data || !pay) return;
  const feedback = document.getElementById("maintenance-readiness");
  const availability = JSON.parse(document.getElementById("maintenance-readiness-data")?.textContent || "{}");
  let programs;
  try { programs = JSON.parse(data.textContent); } catch (_) { return; }
  const update = () => {
    const option = aircraft.selectedOptions[0];
    const program = option ? programs[option.dataset.subfleet] : null;
    pay.disabled = !program;
    if (!program) { if (feedback) feedback.textContent = "Select an aircraft to see service availability."; return; }
    [...jobs.options].forEach(option => {
      const job = program.jobs[option.value];
      if (job) option.textContent = job.name + ' · ' + job.minutes + ' min · ' + Number(job.cost).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) + ' ' + (jobs.dataset.currency || '');
    });
    const ready = availability[aircraft.value];
    const cost = Number(program.jobs[jobs.value]?.cost || 0);
    const reason = !ready ? "Aircraft availability is unknown. Reload this page." : ready.reason || (ready.funds < cost ? "Insufficient airline funds. Available: " + Number(ready.funds).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) + " " + jobs.dataset.currency + ". Required: " + cost.toLocaleString() + " " + jobs.dataset.currency + "." : "Ready to start. Payment and availability are checked again when you submit.");
    pay.disabled = !ready || !!ready.reason || ready.funds < cost;
    if (feedback) feedback.textContent = reason;
  };
  jobs.addEventListener('change', update);
  aircraft.addEventListener('change', update);
  pay.form?.addEventListener('submit', () => { pay.disabled = true; pay.textContent = 'Opening work order…'; });
  update();
})();

@endverbatim</script>
