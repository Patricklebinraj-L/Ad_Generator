/**
 * SFViewer - a polished image popup (lightbox + details panel) used across SocialFlow.
 *
 *   SFViewer.open({
 *     items: [{
 *       url, downloadUrl, title, caption, hashtags: [], cta, status, prompt, badge,
 *       meta: [{label, value}]
 *     }],
 *     index: 0,
 *     actions: [{id, label, icon, variant}],   // extra buttons (e.g. delete)
 *     onAction: (id, item, index) => {}
 *   });
 *
 * Features: skeleton loader, graceful load-error + retry, keyboard (Esc, arrows, +/-),
 * zoom, prev/next, swipe on touch, download, copy, focus trap and scroll lock.
 * Works on top of Bootstrap modals (it mounts inside the open modal so focus is not stolen).
 */
(function () {
  'use strict';

  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const toast = (t, m) => { try { (window.sfNotify || (() => {}))(t, m); } catch (e) { /* ignore */ } };

  let root = null;
  let state = null;
  let lastFocus = null;
  let lockedBody = false;

  function parseTags(v) {
    if (Array.isArray(v)) return v.filter(Boolean);
    if (!v) return [];
    try { const j = JSON.parse(v); if (Array.isArray(j)) return j.filter(Boolean); } catch (e) { /* not json */ }
    return String(v).split(/\s+/).filter(Boolean);
  }

  function fmtDate(d) {
    if (!d) return '';
    const dt = new Date(String(d).replace(' ', 'T'));
    return isNaN(dt) ? String(d) : dt.toLocaleString(undefined, { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  }

  async function copy(text, label) {
    try {
      if (navigator.clipboard && window.isSecureContext) await navigator.clipboard.writeText(text);
      else {
        const ta = document.createElement('textarea');
        ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
        (root || document.body).appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove();
      }
      toast('Copied', label + ' copied to clipboard.');
    } catch (e) { toast('Copy failed', 'Your browser blocked clipboard access.'); }
  }

  function sidePanel(item, opts) {
    const hasSide = item.title || item.caption || (item.hashtags && item.hashtags.length) || item.cta || item.prompt || (item.meta && item.meta.length);
    if (!hasSide) return '';
    const tags = parseTags(item.hashtags);
    const meta = (item.meta || []).filter((m) => m && m.value);
    const extra = (opts.actions || []).map((a) => `<button type="button" class="sfv-btn ${esc(a.variant || 'ghost')}" data-sfv-action="${esc(a.id)}"><i class="fa-solid ${esc(a.icon || 'fa-circle')}"></i><span>${esc(a.label)}</span></button>`).join('');
    return `<aside class="sfv-side" aria-label="Post details">
      <div class="sfv-side-scroll">
        <div class="sfv-side-top">
          ${item.status ? `<span class="badge-status ${esc(item.status)}">${esc(item.status)}</span>` : ''}
          ${item.date ? `<span class="sfv-date"><i class="fa-regular fa-clock"></i>${esc(fmtDate(item.date))}</span>` : ''}
        </div>
        <h2 class="sfv-title" id="sfvTitle">${esc(item.title || 'Untitled post')}</h2>
        ${item.caption ? `<section class="sfv-block"><div class="sfv-label">Caption<button type="button" class="sfv-mini" data-sfv-copy="caption" title="Copy caption"><i class="fa-regular fa-copy"></i></button></div><p class="sfv-caption">${esc(item.caption)}</p></section>` : ''}
        ${tags.length ? `<section class="sfv-block"><div class="sfv-label">Hashtags<button type="button" class="sfv-mini" data-sfv-copy="tags" title="Copy hashtags"><i class="fa-regular fa-copy"></i></button></div><div class="sfv-tags">${tags.map((t) => `<span>${esc(String(t).startsWith('#') ? t : '#' + t)}</span>`).join('')}</div></section>` : ''}
        ${item.cta ? `<section class="sfv-block"><div class="sfv-label">Call to action</div><div class="sfv-cta"><i class="fa-solid fa-bullhorn"></i>${esc(item.cta)}</div></section>` : ''}
        ${item.prompt ? `<details class="sfv-block sfv-prompt"><summary>Image prompt</summary><p>${esc(item.prompt)}</p><button type="button" class="sfv-mini wide" data-sfv-copy="prompt"><i class="fa-regular fa-copy"></i> Copy prompt</button></details>` : ''}
        ${meta.length ? `<section class="sfv-block"><div class="sfv-label">Details</div><dl class="sfv-meta">${meta.map((m) => `<div><dt>${esc(m.label)}</dt><dd>${esc(m.value)}</dd></div>`).join('')}</dl></section>` : ''}
      </div>
      <div class="sfv-side-actions">
        <a class="sfv-btn primary" data-sfv-dl href="#"><i class="fa-solid fa-download"></i><span>Download</span></a>
        ${item.caption ? `<button type="button" class="sfv-btn ghost" data-sfv-copy="caption"><i class="fa-regular fa-copy"></i><span>Copy caption</span></button>` : ''}
        ${extra}
      </div>
    </aside>`;
  }

  function build(opts) {
    const item = opts.items[state.index];
    const withSide = !!sidePanel(item, opts);
    const multi = opts.items.length > 1;
    return `<div class="sfv-backdrop" data-sfv-close></div>
      <div class="sfv-shell ${withSide ? 'has-side' : 'solo'}" role="dialog" aria-modal="true" aria-label="Image preview">
        <button type="button" class="sfv-close" data-sfv-close aria-label="Close preview"><i class="fa-solid fa-xmark"></i></button>
        <div class="sfv-stage" id="sfvStage">
          ${multi ? '<button type="button" class="sfv-nav prev" data-sfv-nav="-1" aria-label="Previous image"><i class="fa-solid fa-chevron-left"></i></button><button type="button" class="sfv-nav next" data-sfv-nav="1" aria-label="Next image"><i class="fa-solid fa-chevron-right"></i></button>' : ''}
          <div class="sfv-canvas" id="sfvCanvas"></div>
          <div class="sfv-bar">
            ${item.badge ? `<span class="sfv-badge"><i class="fa-solid fa-wand-magic-sparkles"></i>${esc(item.badge)}</span>` : '<span></span>'}
            <span class="sfv-tools">
              ${multi ? `<span class="sfv-counter">${state.index + 1} / ${opts.items.length}</span>` : ''}
              <button type="button" class="sfv-tool" data-sfv-zoom aria-label="Zoom" title="Zoom (+ / -)"><i class="fa-solid fa-magnifying-glass-plus"></i></button>
              ${withSide ? '' : '<a class="sfv-tool" data-sfv-dl href="#" aria-label="Download" title="Download"><i class="fa-solid fa-download"></i></a>'}
              <a class="sfv-tool" data-sfv-open href="#" target="_blank" rel="noopener" aria-label="Open original" title="Open original in a new tab"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
            </span>
          </div>
        </div>
        ${sidePanel(item, opts)}
      </div>`;
  }

  function loadImage(attempt) {
    const opts = state.opts, item = opts.items[state.index], canvas = root.querySelector('#sfvCanvas');
    if (!canvas) return;
    const token = ++state.token;
    if (!item.url) {
      canvas.className = 'sfv-canvas empty';
      canvas.innerHTML = '<div class="sfv-fail"><i class="fa-solid fa-wand-magic-sparkles"></i><strong>No image attached</strong><span>This post was saved without a generated image.</span></div>';
      return;
    }
    canvas.className = 'sfv-canvas loading';
    canvas.innerHTML = '<div class="sfv-skel"><i class="fa-solid fa-image"></i></div>';
    const url = attempt ? item.url + (item.url.includes('?') ? '&' : '?') + 'r=' + Date.now() : item.url;
    const img = new Image();
    img.decoding = 'async';
    img.alt = item.title || 'Generated image';
    img.className = 'sfv-img';
    img.draggable = false;
    img.onload = () => {
      if (!state || token !== state.token || !root) return;
      canvas.className = 'sfv-canvas ready';
      canvas.innerHTML = '';
      canvas.appendChild(img);
      state.zoomed = false; root.classList.remove('zoomed');
      // warm the neighbours
      [state.index - 1, state.index + 1].forEach((i) => { const n = opts.items[i]; if (n) { const p = new Image(); p.src = n.url; } });
    };
    img.onerror = () => {
      if (!state || token !== state.token || !root) return;
      canvas.className = 'sfv-canvas failed';
      canvas.innerHTML = `<div class="sfv-fail"><i class="fa-regular fa-image"></i><strong>This image could not be loaded</strong><span>The file may have been moved or deleted.</span><button type="button" class="sfv-btn ghost" data-sfv-retry><i class="fa-solid fa-rotate-right"></i><span>Try again</span></button></div>`;
    };
    img.src = url;
  }

  function render() {
    const opts = state.opts, item = opts.items[state.index];
    root.querySelector('.sfv-panel').innerHTML = build(opts);
    const dl = item.downloadUrl || item.url;
    root.querySelectorAll('[data-sfv-dl]').forEach((a) => { a.href = dl; a.setAttribute('download', (item.filename || 'socialflow-image') ); });
    root.querySelectorAll('[data-sfv-open]').forEach((a) => { a.href = item.url; });
    root.classList.toggle('noimg', !item.url);
    loadImage(0);
  }

  function go(delta) {
    const n = state.opts.items.length;
    if (n < 2) return;
    state.index = (state.index + delta + n) % n;
    render();
    const c = root.querySelector('.sfv-close'); if (c) c.focus({ preventScroll: true });
  }

  function toggleZoom(force) {
    state.zoomed = typeof force === 'boolean' ? force : !state.zoomed;
    root.classList.toggle('zoomed', state.zoomed);
    const i = root.querySelector('[data-sfv-zoom] i');
    if (i) i.className = 'fa-solid ' + (state.zoomed ? 'fa-magnifying-glass-minus' : 'fa-magnifying-glass-plus');
    const st = root.querySelector('#sfvStage'); if (st && !state.zoomed) st.scrollTo(0, 0);
  }

  function onClick(e) {
    const t = e.target;
    if (t.closest('[data-sfv-close]')) { close(); return; }
    const nav = t.closest('[data-sfv-nav]'); if (nav) { go(parseInt(nav.dataset.sfvNav, 10)); return; }
    if (t.closest('[data-sfv-zoom]')) { toggleZoom(); return; }
    if (t.closest('[data-sfv-retry]')) { loadImage(1); return; }
    if (t.closest('.sfv-img')) { toggleZoom(); return; }
    const cp = t.closest('[data-sfv-copy]');
    if (cp) {
      const it = state.opts.items[state.index], k = cp.dataset.sfvCopy;
      if (k === 'caption') copy(it.caption || '', 'Caption');
      if (k === 'prompt') copy(it.prompt || '', 'Image prompt');
      if (k === 'tags') copy(parseTags(it.hashtags).map((x) => (String(x).startsWith('#') ? x : '#' + x)).join(' '), 'Hashtags');
      return;
    }
    const act = t.closest('[data-sfv-action]');
    if (act && state.opts.onAction) state.opts.onAction(act.dataset.sfvAction, state.opts.items[state.index], state.index);
  }

  function onKey(e) {
    e.stopPropagation(); // never let Bootstrap's modal see these keys
    if (e.key === 'Escape') { e.preventDefault(); close(); }
    else if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
    else if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
    else if (e.key === '+' || e.key === '=') { toggleZoom(true); }
    else if (e.key === '-') { toggleZoom(false); }
    else if (e.key === 'Tab') {
      const f = [...root.querySelectorAll('button:not([disabled]), a[href], summary, [tabindex="0"]')].filter((x) => x.offsetParent !== null);
      if (!f.length) return;
      const first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  }

  let touchX = null;
  const onTouchStart = (e) => { touchX = e.touches.length === 1 && !state.zoomed ? e.touches[0].clientX : null; };
  const onTouchEnd = (e) => {
    if (touchX == null) return;
    const dx = e.changedTouches[0].clientX - touchX; touchX = null;
    if (Math.abs(dx) > 60) go(dx < 0 ? 1 : -1);
  };

  function open(opts) {
    if (!opts || !Array.isArray(opts.items) || !opts.items.length) return;
    if (root) close(true);
    lastFocus = document.activeElement;
    state = { opts, index: Math.min(Math.max(opts.index || 0, 0), opts.items.length - 1), zoomed: false, token: 0 };
    root = document.createElement('div');
    root.className = 'sfv';
    root.tabIndex = -1;
    root.innerHTML = '<div class="sfv-panel"></div>';
    (document.querySelector('.modal.show') || document.body).appendChild(root);
    if (!document.body.classList.contains('sfv-lock')) { document.body.classList.add('sfv-lock'); lockedBody = true; }
    root.addEventListener('click', onClick);
    root.addEventListener('keydown', onKey);
    root.addEventListener('touchstart', onTouchStart, { passive: true });
    root.addEventListener('touchend', onTouchEnd, { passive: true });
    render();
    requestAnimationFrame(() => { root.classList.add('open'); const c = root.querySelector('.sfv-close'); if (c) c.focus({ preventScroll: true }); });
  }

  function close(immediate) {
    if (!root) return;
    const el = root, restore = lastFocus;
    root = null; state = null;
    if (lockedBody) { document.body.classList.remove('sfv-lock'); lockedBody = false; }
    const done = () => { el.remove(); if (restore && restore.focus && document.contains(restore)) restore.focus({ preventScroll: true }); };
    if (immediate) { done(); return; }
    el.classList.remove('open'); el.classList.add('closing');
    setTimeout(done, 200);
  }

  window.SFViewer = { open, close, parseTags, fmtDate, isOpen: () => !!root };
})();
