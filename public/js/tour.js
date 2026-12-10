/*
 * Tutorial guiado. Cada pantalla marca sus pasos con data-tour="texto" y
 * data-tour-order="n" (data-tour-page limita un paso a una sola pantalla).
 * Se abre solo la primera vez que la persona entra a cada pantalla y se puede
 * repetir con el botón "Tutorial". Sin dependencias ni scripts en línea (CSP).
 */
(() => {
  'use strict';

  const page = document.body.dataset.page || '';
  const seenKey = `softedured:tour:${page}`;
  const offKey = 'softedured:tour:off';
  const startButton = document.getElementById('tour-iniciar');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const store = {
    get: (key) => { try { return window.localStorage.getItem(key); } catch { return null; } },
    set: (key, value) => { try { window.localStorage.setItem(key, value); } catch { /* modo privado */ } },
  };

  const visible = (el) => el.getClientRects().length > 0 && !el.closest('[hidden]');

  const steps = () => Array.from(document.querySelectorAll('[data-tour]'))
    .filter((el) => !el.dataset.tourPage || el.dataset.tourPage === page)
    .filter((el) => el === startButton || visible(el))
    .map((el, index) => ({ el, text: el.dataset.tour, order: Number(el.dataset.tourOrder || 100 + index) }))
    .sort((a, b) => a.order - b.order);

  let list = [];
  let current = 0;
  let box = null;
  let previousFocus = null;

  const build = () => {
    box = document.createElement('div');
    box.className = 'tour-caja';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'false');
    box.setAttribute('aria-labelledby', 'tour-titulo');
    box.setAttribute('aria-describedby', 'tour-texto');
    const el = (tag, props = {}) => Object.assign(document.createElement(tag), props);
    const title = el('p', { className: 'tour-titulo', id: 'tour-titulo', tabIndex: -1 });
    const text = el('p', { id: 'tour-texto' });
    const actions = el('div', { className: 'acciones' });
    [
      ['anterior', 'Anterior', 'secundario'],
      ['siguiente', 'Siguiente', ''],
      ['cerrar', 'Saltar', 'secundario'],
      ['apagar', 'No mostrar más', 'enlace'],
    ].forEach(([action, label, className]) => {
      const button = el('button', { type: 'button', className, textContent: label });
      button.dataset.accion = action;
      actions.appendChild(button);
    });
    box.append(title, text, actions);
    box.addEventListener('click', (event) => {
      const action = event.target instanceof HTMLElement ? event.target.dataset.accion : undefined;
      if (action === 'anterior') show(current - 1);
      if (action === 'siguiente') (current < list.length - 1 ? show(current + 1) : close());
      if (action === 'cerrar') close();
      if (action === 'apagar') { store.set(offKey, '1'); close(); }
    });
    document.body.appendChild(box);
  };

  const place = (target) => {
    const rect = target.getBoundingClientRect();
    const margin = 12;
    const width = Math.min(360, window.innerWidth - 2 * margin);
    box.style.width = `${width}px`;
    let left = rect.left + window.scrollX;
    left = Math.max(margin, Math.min(left, window.scrollX + window.innerWidth - width - margin));
    let top = rect.bottom + window.scrollY + margin;
    if (rect.bottom + box.offsetHeight + margin > window.innerHeight && rect.top > box.offsetHeight + margin) {
      top = rect.top + window.scrollY - box.offsetHeight - margin;
    }
    box.style.left = `${left}px`;
    box.style.top = `${top}px`;
  };

  const show = (index) => {
    if (index < 0 || index >= list.length) return;
    list[current]?.el.classList.remove('tour-foco');
    current = index;
    const { el, text } = list[current];
    el.classList.add('tour-foco');
    el.scrollIntoView({ block: 'center', behavior: reduceMotion ? 'auto' : 'smooth' });
    box.querySelector('#tour-titulo').textContent = `Paso ${current + 1} de ${list.length}`;
    box.querySelector('#tour-texto').textContent = text;
    box.querySelector('[data-accion="anterior"]').disabled = current === 0;
    box.querySelector('[data-accion="siguiente"]').textContent = current === list.length - 1 ? 'Terminar' : 'Siguiente';
    box.hidden = false;
    place(el);
    box.querySelector('#tour-titulo').focus({ preventScroll: true });
  };

  const close = () => {
    list[current]?.el.classList.remove('tour-foco');
    if (box) box.hidden = true;
    store.set(seenKey, '1');
    if (previousFocus instanceof HTMLElement) previousFocus.focus();
  };

  const start = () => {
    list = steps();
    if (list.length === 0) return;
    if (!box) build();
    previousFocus = document.activeElement;
    current = 0;
    show(0);
  };

  document.addEventListener('keydown', (event) => {
    if (!box || box.hidden) return;
    if (event.key === 'Escape') close();
    if (event.key === 'ArrowRight' && current < list.length - 1) show(current + 1);
    if (event.key === 'ArrowLeft') show(current - 1);
  });
  window.addEventListener('resize', () => { if (box && !box.hidden) place(list[current].el); });

  if (startButton) {
    startButton.hidden = false;
    startButton.addEventListener('click', () => { store.set(offKey, ''); start(); });
  }

  // Solo se abre solo si la pantalla tiene pasos propios, además del botón.
  const ownSteps = steps().filter((s) => s.el !== startButton);
  if (ownSteps.length > 0 && !store.get(seenKey) && !store.get(offKey)) {
    start();
  }
})();
