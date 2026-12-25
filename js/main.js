/* =========================================================
   Molienda Artesanal — Interacciones del sitio
   - Aplica enlaces y datos desde js/config.js
   - Temporada actual, agenda de bazares, menú móvil,
     enlace activo, revelado al hacer scroll y año del footer.
   ========================================================= */
(function () {
  'use strict';

  var cfg = window.MOLIENDA_CONFIG || {};
  var redes = cfg.redes || {};
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

  /* ---------- 1. Enlaces de redes, WhatsApp y correo ---------- */
  var WA_MSG = 'Hola, me gustaría saber más sobre Molienda Artesanal.';

  function waUrl(value) {
    var raw = String(value || '').trim();
    if (!raw) return '';
    if (/^https?:\/\//i.test(raw)) return raw;
    var digits = raw.replace(/\D/g, '');
    if (!digits) return '';
    return 'https://wa.me/' + digits + '?text=' + encodeURIComponent(WA_MSG);
  }

  function emailUrl(value) {
    var email = String(value || '').trim();
    return email ? 'mailto:' + email : '';
  }

  // Formato legible para mostrar el número: 523329193116 -> "33 2919 3116"
  function waDisplay(value) {
    var raw = String(value || '').trim();
    if (!raw) return '';
    var digits = raw.replace(/\D/g, '');
    if (digits.length > 10) digits = digits.slice(-10);
    if (digits.length === 10) {
      return digits.slice(0, 2) + ' ' + digits.slice(2, 6) + ' ' + digits.slice(6);
    }
    return raw;
  }

  function httpUrl(value) {
    var url = String(value || '').trim();
    return /^https?:\/\//i.test(url) ? url : '';
  }

  var links = {
    instagram: httpUrl(redes.instagram && redes.instagram.url),
    facebook: httpUrl(redes.facebook && redes.facebook.url),
    tiktok: httpUrl(redes.tiktok && redes.tiktok.url),
    whatsapp: waUrl(redes.whatsapp),
    email: emailUrl(redes.email)
  };

  function makeExternal(el, url) {
    el.setAttribute('href', url);
    if (/^https?:/i.test(url)) {
      el.setAttribute('target', '_blank');
      el.setAttribute('rel', 'noopener noreferrer');
    } else {
      el.removeAttribute('target');
      el.removeAttribute('rel');
    }
  }

  function applyLinks() {
    // Tarjetas, iconos del footer y botones que apuntan a una red social
    $$('[data-social]').forEach(function (el) {
      var url = links[el.dataset.social];
      if (!url) {
        if (el.hasAttribute('data-hide-if-empty')) {
          el.hidden = true;
          return;
        }
        // La tarjeta de WhatsApp lleva a la sección de contacto si aún no hay número
        el.setAttribute('href', '#contacto');
        el.removeAttribute('target');
        el.removeAttribute('rel');
        return;
      }
      makeExternal(el, url);
    });

    // Botones de contacto que se ocultan si no hay dato configurado
    $$('[data-contact]').forEach(function (el) {
      var key = el.dataset.contact;
      var url = links[key];
      if (!url) { el.hidden = true; return; }
      el.hidden = false;
      makeExternal(el, url);
      if (key === 'email') {
        var label = $('[data-contact-email]', el);
        if (label) label.textContent = String(redes.email).trim();
      }
    });

    // Nombres de usuario visibles
    $$('[data-handle]').forEach(function (el) {
      var net = redes[el.dataset.handle];
      if (net && net.handle) el.textContent = net.handle;
      else if (el.dataset.fallback) el.textContent = el.dataset.fallback;
    });

    // Número de WhatsApp con formato legible (ej. 33 2919 3116)
    var waText = waDisplay(redes.whatsapp);
    $$('[data-whatsapp-display]').forEach(function (el) {
      el.textContent = waText;
    });
    $$('[data-wa-foot]').forEach(function (el) {
      el.textContent = waText ? 'Escríbenos al ' + waText : 'Escríbenos';
    });
  }

  /* ---------- 2. Temporada actual ---------- */
  var SEASONS = {
    primavera: 'Primavera',
    verano: 'Verano',
    otono: 'Otoño',
    invierno: 'Invierno'
  };

  function detectSeason(date) {
    var m = date.getMonth(); // 0 = enero
    if (m >= 2 && m <= 4) return 'primavera';
    if (m >= 5 && m <= 7) return 'verano';
    if (m >= 8 && m <= 10) return 'otono';
    return 'invierno';
  }

  function applySeason() {
    var pref = String(cfg.temporadaActual || 'auto').toLowerCase();
    var key = SEASONS[pref] ? pref : detectSeason(new Date());

    $$('.season-card').forEach(function (card) {
      card.classList.toggle('is-current', card.dataset.season === key);
    });
    $$('[data-current-season]').forEach(function (el) {
      el.textContent = SEASONS[key];
    });
  }

  /* ---------- 3. Agenda de bazares ---------- */
  function icon(href) {
    var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'icon');
    svg.setAttribute('aria-hidden', 'true');
    var use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', href);
    svg.appendChild(use);
    return svg;
  }

  function metaItem(iconHref, text) {
    var span = document.createElement('span');
    span.appendChild(icon(iconHref));
    span.appendChild(document.createTextNode(text));
    return span;
  }

  function renderBazares() {
    var list = $('#bazaar-list');
    if (!list) return;
    var raw = Array.isArray(cfg.bazares) ? cfg.bazares : [];
    var items = raw.filter(function (b) {
      return b && (b.titulo || b.lugar || b.dia);
    });
    if (!items.length) return; // conserva el mensaje "Estamos confirmando fechas"

    var frag = document.createDocumentFragment();
    items.forEach(function (b) {
      var art = document.createElement('article');
      art.className = 'bazaar-event';

      var date = document.createElement('div');
      date.className = 'event-date';
      date.setAttribute('aria-hidden', 'true');
      var day = document.createElement('span');
      day.className = 'event-day';
      day.textContent = b.dia || '—';
      var month = document.createElement('span');
      month.className = 'event-month';
      month.textContent = String(b.mes || '—').toUpperCase();
      date.appendChild(day);
      date.appendChild(month);

      var info = document.createElement('div');
      info.className = 'event-info';

      var title = document.createElement('h3');
      title.textContent = b.titulo || 'Bazar';
      info.appendChild(title);

      var meta = document.createElement('div');
      meta.className = 'event-meta';
      var place = [b.lugar, b.ciudad].filter(Boolean).join(', ');
      if (place) meta.appendChild(metaItem('#i-pin', place));
      if (b.horario) meta.appendChild(metaItem('#i-clock', b.horario));
      if (meta.childNodes.length) info.appendChild(meta);

      var mapUrl = httpUrl(b.mapa);
      if (mapUrl) {
        var link = document.createElement('a');
        link.className = 'event-link';
        link.href = mapUrl;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.setAttribute('data-track', 'bazar_ver_mapa');
        link.setAttribute('data-track-detail', String(b.titulo || 'Bazar'));
        link.appendChild(document.createTextNode('Ver ubicación'));
        link.appendChild(icon('#i-arrow'));
        info.appendChild(link);
      }

      art.appendChild(date);
      art.appendChild(info);
      frag.appendChild(art);
    });
    list.replaceChildren(frag);
  }

  /* ---------- 4. Header y menú móvil ---------- */
  var header = $('#header');
  var nav = $('#nav');
  var toggle = $('.nav-toggle');
  var body = document.body;

  function setNav(open) {
    if (!toggle || !nav) return;
    body.classList.toggle('nav-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
  }

  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      setNav(!body.classList.contains('nav-open'));
    });
    nav.addEventListener('click', function (e) {
      if (e.target.closest('a')) setNav(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && body.classList.contains('nav-open')) {
        setNav(false);
        toggle.focus();
      }
    });
    document.addEventListener('click', function (e) {
      if (body.classList.contains('nav-open') && !e.target.closest('#header')) setNav(false);
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth > 960) setNav(false);
    });
  }

  /* ---------- 5. Scroll: sombra del header y botón "arriba" ---------- */
  var toTop = $('.to-top');
  var ticking = false;

  function onScroll() {
    var y = window.scrollY || document.documentElement.scrollTop || 0;
    if (header) header.classList.toggle('is-scrolled', y > 12);
    if (toTop) toTop.classList.toggle('is-visible', y > 720);
    ticking = false;
  }

  window.addEventListener('scroll', function () {
    if (!ticking) {
      window.requestAnimationFrame(onScroll);
      ticking = true;
    }
  }, { passive: true });
  onScroll();

  /* ---------- 6. Enlace activo según la sección visible ---------- */
  var navLinks = $$('.nav a[href^="#"]').filter(function (a) {
    return !a.classList.contains('nav-cta');
  });
  var sections = navLinks.map(function (a) {
    return document.getElementById(a.getAttribute('href').slice(1));
  }).filter(Boolean);

  if ('IntersectionObserver' in window && sections.length) {
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var id = entry.target.id;
        navLinks.forEach(function (a) {
          a.classList.toggle('is-active', a.getAttribute('href') === '#' + id);
        });
      });
    }, { rootMargin: '-42% 0px -52% 0px', threshold: 0 });
    sections.forEach(function (section) { spy.observe(section); });
  }

  /* ---------- 7. Revelado suave al hacer scroll ---------- */
  function initReveal() {
    if (reduceMotion || !('IntersectionObserver' in window)) return;
    var targets = $$('[data-reveal]');
    if (!targets.length) return;

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        io.unobserve(entry.target);
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -6% 0px' });

    targets.forEach(function (el) {
      el.classList.add('reveal');
      io.observe(el);
    });
  }

  /* ---------- 8. Año dinámico del footer ---------- */
  function applyYear() {
    var year = String(new Date().getFullYear());
    $$('[data-year]').forEach(function (el) { el.textContent = year; });
  }

  /* ---------- Inicio ---------- */
  applyLinks();
  applySeason();
  renderBazares();
  applyYear();
  initReveal();
})();
