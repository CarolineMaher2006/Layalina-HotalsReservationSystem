/* Layalina front-end: notifications, confirm dialogs, AJAX forms, countdown, compare, gallery. Vanilla ES6+. */
(() => {
  'use strict';
  const L = window.LAYALINA || { base: '', csrf: '', i18n: {} };
  const tr = (k, p = {}) => Object.entries(p).reduce((s, [a, b]) => s.replace(':' + a, b), L.i18n[k] || k);
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- Notify: toasts + confirmation dialog ---------- */
  const ICONS = { success: 'fa-circle-check', error: 'fa-circle-xmark', warning: 'fa-triangle-exclamation', info: 'fa-circle-info' };
  const Notify = {
    show(type, message, ms = 5500) {
      const stack = $('#toast-stack'); if (!stack || !message) return;
      const el = document.createElement('div');
      el.className = `toast ${type}`; el.setAttribute('role', type === 'error' ? 'alert' : 'status');
      el.innerHTML = `<i class="fa-solid ${ICONS[type] || ICONS.info} ic" aria-hidden="true"></i><p>${esc(message)}</p><button type="button" aria-label="${esc(tr('Close'))}"><i class="fa-solid fa-xmark"></i></button>`;
      const close = () => { el.classList.replace('show', 'hide'); setTimeout(() => el.remove(), 350); };
      el.querySelector('button').addEventListener('click', close);
      stack.appendChild(el); requestAnimationFrame(() => el.classList.add('show'));
      if (type !== 'error' || ms) setTimeout(close, type === 'error' ? ms + 2500 : ms);
    },
    success: m => Notify.show('success', m), error: m => Notify.show('error', m),
    warning: m => Notify.show('warning', m), info: m => Notify.show('info', m),
    confirm(message, { confirmText = tr('Confirm'), cancelText = tr('Cancel') } = {}) {
      return new Promise(resolve => {
        const back = document.createElement('div'); back.className = 'modal-backdrop';
        back.innerHTML = `<div class="modal" role="dialog" aria-modal="true" aria-labelledby="mdl-t"><h3 id="mdl-t">${esc(tr('Are you sure?'))}</h3><p class="muted">${esc(message)}</p><div class="btn-row"><button class="btn btn-ghost" data-no>${esc(cancelText)}</button><button class="btn btn-primary" data-yes>${esc(confirmText)}</button></div></div>`;
        const done = v => { back.classList.remove('show'); setTimeout(() => back.remove(), 200); document.removeEventListener('keydown', onKey); resolve(v); };
        const onKey = e => { if (e.key === 'Escape') done(false); };
        back.addEventListener('click', e => { if (e.target === back) done(false); });
        back.querySelector('[data-no]').onclick = () => done(false); back.querySelector('[data-yes]').onclick = () => done(true);
        document.addEventListener('keydown', onKey); document.body.appendChild(back);
        requestAnimationFrame(() => back.classList.add('show')); back.querySelector('[data-yes]').focus();
      });
    }
  };
  window.Notify = Notify;

  // Flash messages rendered by PHP
  try { JSON.parse($('#flash-data')?.textContent || '[]').forEach(f => Notify.show(f.type, f.message)); } catch (_) {}

  /* ---------- fetch helper (consistent JSON envelope) ---------- */
  async function api(url, { method = 'GET', body } = {}) {
    const res = await fetch(url, { method, body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-Token': L.csrf } });
    let json; try { json = await res.json(); } catch (_) { json = { success: false, message: tr('Unable to complete your request. Please try again.'), errors: {} }; }
    json.status = res.status; return json;
  }

  /* ---------- confirmation on forms ---------- */
  document.addEventListener('submit', async e => {
    const f = e.target; const msg = f.dataset?.confirm;
    if (msg && !f.dataset.confirmed) { e.preventDefault(); if (await Notify.confirm(msg)) { f.dataset.confirmed = '1'; f.requestSubmit(); } }
  }, true);

  /* ---------- AJAX forms (booking / payment) ---------- */
  document.addEventListener('submit', async e => {
    const f = e.target; if (!f.matches('form[data-ajax]') || e.defaultPrevented) return;
    e.preventDefault();
    const btn = f.querySelector('[type=submit]'); const html = btn.innerHTML;
    btn.disabled = true; btn.innerHTML = `<span class="spinner"></span> ${esc(f.dataset.loading || tr('Processing…'))}`;
    $$('.field-error', f).forEach(x => x.remove());
    const r = await api(f.action, { method: 'POST', body: new FormData(f) });
    if (r.status === 401) { Notify.warning(r.message); setTimeout(() => location.href = r.redirect || L.base + '/login', 1200); return; }
    if (r.success) { Notify.success(r.message); setTimeout(() => location.href = r.redirect || location.href, 700); return; }
    Notify.show(r.data?.retry ? 'error' : (r.status === 409 ? 'warning' : 'error'), r.message);
    Object.entries(r.errors || {}).forEach(([k, m]) => { const i = f.querySelector(`[name="${k}"]`); if (i) i.insertAdjacentHTML('afterend', `<p class="field-error" role="alert">${esc(m)}</p>`); });
    if (r.data?.retry) setTimeout(() => location.reload(), 1500);
    btn.disabled = false; btn.innerHTML = html;
  });

  /* ---------- countdown (display only — the DB clock is authoritative) ---------- */
  const cd = $('[data-countdown]');
  if (cd) {
    let left = parseInt(cd.dataset.countdown, 10); const txt = $('[data-countdown-text]', cd);
    const tick = () => {
      const m = String(Math.floor(left / 60)).padStart(2, '0'), s = String(left % 60).padStart(2, '0'); txt.textContent = `${m}:${s}`;
      cd.classList.toggle('urgent', left <= 60);
      if (left <= 0) { Notify.warning(tr('Your reservation has expired.')); setTimeout(() => location.href = cd.dataset.expiredUrl, 1500); return; }
      left--; setTimeout(tick, 1000);
    }; tick();
  }

  /* ---------- date inputs: keep check-out after check-in ---------- */
  $$('[data-checkin]').forEach(inp => {
    const out = (inp.form || document).querySelector('[data-checkout]'); if (!out) return;
    const sync = () => { if (!inp.value) return; const d = new Date(inp.value); d.setDate(d.getDate() + 1); const min = d.toISOString().slice(0, 10); out.min = min; if (!out.value || out.value < min) out.value = min; };
    inp.addEventListener('change', sync);
  });

  /* ---------- compare toggle ---------- */
  const setCount = n => { $$('[data-compare-count]').forEach(el => { el.textContent = n; el.hidden = n === 0 && !el.closest('.compare-fab') ? true : false; }); const fab = $('[data-compare-fab]'); if (fab) fab.hidden = n === 0; };
  $$('[data-compare-toggle]').forEach(b => b.addEventListener('click', async () => {
    const id = b.dataset.compareToggle, on = b.classList.contains('is-on'), fd = new FormData(); fd.append('hotel_id', id);
    const r = await api(L.base + (on ? '/compare/remove' : '/compare/add'), { method: 'POST', body: fd });
    if (!r.success) return Notify.warning(r.message);
    b.classList.toggle('is-on', !on); b.setAttribute('aria-pressed', String(!on));
    const lbl = b.querySelector('span'); if (lbl && b.dataset.label) lbl.textContent = !on ? tr('Remove from comparison') : tr('Compare');
    Notify[on ? 'info' : 'success'](r.message); setCount(r.data.ids.length);
  }));

  /* ---------- gallery + room thumbs ---------- */
  $$('[data-gallery] .gallery-thumbs button').forEach(b => b.addEventListener('click', () => {
    $('#gallery-main').src = b.dataset.src; $$('[data-gallery] .gallery-thumbs button').forEach(x => x.classList.toggle('on', x === b));
  }));
  $$('[data-swap]').forEach(img => img.addEventListener('click', () => { const main = img.closest('.room-media').querySelector('img'); main.src = img.src; }));

  /* ---------- nav / sidebar / filters ---------- */
  $('[data-nav-toggle]')?.addEventListener('click', e => { const o = $('#nav-links').classList.toggle('open'); e.currentTarget.setAttribute('aria-expanded', o); });
  $('[data-sidebar-toggle]')?.addEventListener('click', () => $('#sidebar').classList.toggle('open'));
  $('[data-filter-toggle]')?.addEventListener('click', () => $('#filters').classList.toggle('open'));
  $$('[data-autosubmit]').forEach(i => i.addEventListener('change', () => i.form.submit()));
})();
