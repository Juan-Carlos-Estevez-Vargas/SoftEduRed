/*
 * Comportamiento común: menú plegable en pantallas pequeñas. Sin JavaScript
 * el menú se ve completo, así que la app sigue funcionando.
 */
(() => {
  'use strict';
  document.documentElement.classList.add('js');

  const button = document.querySelector('.menu-boton');
  const menu = document.getElementById('menu-principal');
  if (!button || !menu) return;

  button.hidden = false;
  const toggle = (open) => {
    menu.classList.toggle('abierto', open);
    button.setAttribute('aria-expanded', String(open));
  };
  button.addEventListener('click', () => toggle(!menu.classList.contains('abierto')));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.classList.contains('abierto')) {
      toggle(false);
      button.focus();
    }
  });
})();
