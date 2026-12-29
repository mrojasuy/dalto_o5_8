/**
 * Modo Daltónico para MantisBT.
 *
 * - Lee la configuración desde <meta name="modo-daltonico-config"> y la
 *   expone en window.ModoDaltonicoConfig (sin JavaScript en línea: CSP).
 * - Inyecta los filtros SVG de daltonización.
 * - Crea el botón flotante, el selector de modo y el indicador de estado.
 * - Persiste el estado en localStorage y lo sincroniza entre pestañas.
 */
(function modoDaltonico(window, document) {
  'use strict';

  const STORAGE_ACTIVE = 'md_active';
  const STORAGE_MODE = 'md_mode';
  const SVG_NS = 'http://www.w3.org/2000/svg';
  const MODES = ['protanopia', 'deuteranopia', 'tritanopia'];

  /*
   * Matrices de daltonización (sRGB, filas que suman 1 => blanco y negro se
   * conservan). Calculadas como I + M·(I − S), con S = simulación de
   * Machado et al. (2009, severidad 1) y M = redistribución del error hacia
   * los canales que el usuario sí percibe.
   */
  const MATRICES = {
    protanopia: [
      1, 0, 0, 0, 0,
      0.478897, 0.476911, 0.044192, 0, 0,
      0.597282, -0.688692, 1.09141, 0, 0,
      0, 0, 0, 1, 0,
    ],
    deuteranopia: [
      1, 0, 0, 0, 0,
      0.16279, 0.725047, 0.112163, 0, 0,
      0.454695, -0.645392, 1.190697, 0, 0,
      0, 0, 0, 1, 0,
    ],
    tritanopia: [
      0.741159, -0.407208, 0.666049, 0, 0,
      0.075098, 0.585234, 0.339668, 0, 0,
      0, 0, 1, 0, 0,
      0, 0, 0, 1, 0,
    ],
  };

  const root = document.documentElement;
  const state = { active: false, mode: MODES[0] };
  const ui = {};

  function readConfig() {
    if (window.ModoDaltonicoConfig) {
      return window.ModoDaltonicoConfig;
    }
    const meta = document.querySelector('meta[name="modo-daltonico-config"]');
    let config = {};
    if (meta) {
      try {
        config = JSON.parse(meta.getAttribute('content')) || {};
      } catch (e) {
        config = {};
      }
    }
    return config;
  }

  const config = readConfig();
  window.ModoDaltonicoConfig = config;
  const strings = config.strings || {};

  function t(key, fallback) {
    return Object.prototype.hasOwnProperty.call(strings, key) ? strings[key] : fallback;
  }

  function isValidMode(mode) {
    return MODES.indexOf(mode) !== -1;
  }

  /* localStorage puede no estar disponible (modo privado, políticas). */
  function storageGet(key) {
    try {
      return window.localStorage.getItem(key);
    } catch (e) {
      return null;
    }
  }

  function storageSet(key, value) {
    try {
      window.localStorage.setItem(key, value);
    } catch (e) {
      /* Sin persistencia: el modo sigue funcionando en la página actual. */
    }
  }

  function loadState() {
    const storedActive = storageGet(STORAGE_ACTIVE);
    if (storedActive === null) {
      state.active = config.initialActive === true;
      storageSet(STORAGE_ACTIVE, state.active ? '1' : '0');
    } else {
      state.active = storedActive === '1';
    }

    const storedMode = storageGet(STORAGE_MODE);
    if (isValidMode(storedMode)) {
      state.mode = storedMode;
    } else {
      state.mode = isValidMode(config.contrastType) ? config.contrastType : MODES[0];
      storageSet(STORAGE_MODE, state.mode);
    }
  }

  function saveState() {
    storageSet(STORAGE_ACTIVE, state.active ? '1' : '0');
    storageSet(STORAGE_MODE, state.mode);
  }

  function injectFilters() {
    if (document.getElementById('md-svg-defs')) {
      return true;
    }
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('id', 'md-svg-defs');
    svg.setAttribute('class', 'md-svg-defs');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    svg.setAttribute('width', '0');
    svg.setAttribute('height', '0');

    const defs = document.createElementNS(SVG_NS, 'defs');
    MODES.forEach((mode) => {
      const filter = document.createElementNS(SVG_NS, 'filter');
      filter.setAttribute('id', `md-filter-${mode}`);
      filter.setAttribute('color-interpolation-filters', 'sRGB');
      const matrix = document.createElementNS(SVG_NS, 'feColorMatrix');
      matrix.setAttribute('type', 'matrix');
      matrix.setAttribute('values', MATRICES[mode].join(' '));
      filter.appendChild(matrix);
      defs.appendChild(filter);
    });
    svg.appendChild(defs);
    document.body.appendChild(svg);
    return true;
  }

  function applyState() {
    MODES.forEach((mode) => {
      root.classList.toggle(`md-mode-${mode}`, mode === state.mode);
    });
    root.classList.toggle('md-active', state.active);

    if (!ui.toggle) {
      return;
    }
    const label = state.active ? t('desactivar', 'Disable') : t('activar', 'Enable');
    ui.toggle.setAttribute('aria-pressed', state.active ? 'true' : 'false');
    ui.toggleText.textContent = label;
    ui.toggle.setAttribute(
      'title',
      `${state.active ? config.activeLabel || '' : config.inactiveLabel || ''} — ${t('boton_ayuda', '')}`,
    );
    ui.select.value = state.mode;

    if (state.active) {
      ui.badge.textContent = `${t('indicador_activo', 'Color blind mode active')}: ${t(state.mode, state.mode)}`;
      ui.badge.classList.add('md-badge-visible');
    } else {
      ui.badge.textContent = '';
      ui.badge.classList.remove('md-badge-visible');
    }
  }

  /* Notifica al handler CSRF del servidor; no bloquea ni persiste nada. */
  function notifyServer() {
    if (!config.toggleUrl || !config.toggleToken || !window.fetch) {
      return;
    }
    const body = new URLSearchParams();
    body.append('activo', state.active ? 'on' : 'off');
    body.append('modo', state.mode);
    body.append('plugin_ModoDaltonico_toggle_token', config.toggleToken);
    window.fetch(config.toggleUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString(),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data && data.token) {
          config.toggleToken = data.token;
        }
      })
      .catch(() => {
        /* El servidor es opcional: el estado ya está en localStorage. */
      });
  }

  function toggleActive() {
    state.active = !state.active;
    saveState();
    applyState();
    notifyServer();
  }

  function changeMode(mode) {
    if (!isValidMode(mode)) {
      return;
    }
    state.mode = mode;
    state.active = true; /* Elegir un modo lo refleja de inmediato (RF3). */
    saveState();
    applyState();
    notifyServer();
  }

  function buildWidget() {
    const widget = document.createElement('div');
    widget.className = 'md-widget';
    widget.setAttribute('role', 'region');
    widget.setAttribute('aria-label', t('nombre', 'Color blind mode'));

    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.id = 'md-toggle';
    toggle.className = 'md-toggle';
    const icon = document.createElement('span');
    icon.setAttribute('aria-hidden', 'true');
    icon.className = 'fa fa-eye';
    const toggleText = document.createElement('span');
    toggle.appendChild(icon);
    toggle.appendChild(toggleText);

    const selectLabel = document.createElement('label');
    selectLabel.className = 'md-sr-only';
    selectLabel.setAttribute('for', 'md-select');
    selectLabel.textContent = t('selector_etiqueta', 'Contrast type');

    const select = document.createElement('select');
    select.id = 'md-select';
    select.className = 'md-select';
    select.setAttribute('title', t('selector_ayuda', ''));
    MODES.forEach((mode) => {
      const option = document.createElement('option');
      option.value = mode;
      option.textContent = t(mode, mode);
      select.appendChild(option);
    });

    const badge = document.createElement('span');
    badge.className = 'md-badge';
    badge.setAttribute('role', 'status');
    badge.setAttribute('aria-live', 'polite');

    widget.appendChild(badge);
    widget.appendChild(toggle);
    widget.appendChild(selectLabel);
    widget.appendChild(select);

    toggle.addEventListener('click', toggleActive);
    select.addEventListener('change', (event) => changeMode(event.target.value));

    ui.toggle = toggle;
    ui.toggleText = toggleText;
    ui.select = select;
    ui.badge = badge;

    document.body.appendChild(widget);
    document.body.classList.add('md-has-widget');
  }

  /* Sincroniza con otras pestañas (RF8). */
  function onStorage(event) {
    if (event.key !== STORAGE_ACTIVE && event.key !== STORAGE_MODE) {
      return;
    }
    loadState();
    applyState();
  }

  function init() {
    try {
      loadState();
      buildWidget();
      if (injectFilters()) {
        /* El filtro solo se activa si las definiciones existen (fallback). */
        root.classList.add('md-ready');
      }
      applyState();
      window.addEventListener('storage', onStorage);
    } catch (e) {
      /* Fallback seguro: retirar cualquier estilo aplicado. */
      root.classList.remove('md-ready', 'md-active');
    }
  }

  window.ModoDaltonico = { toggleActive, changeMode };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
}(window, document));
