/* =========================================================
   Molienda Artesanal — Analítica anónima
   - Sin cookies de publicidad ni datos personales.
   - Identificador aleatorio en localStorage (se puede borrar).
   - Respeta Do Not Track / Global Privacy Control.
   - Envía visitas, secciones vistas y clics a /admin/track.php.
   ========================================================= */
(function () {
  'use strict';

  var VISITOR_KEY = 'ma_visitor_id';
  var OPTOUT_KEY = 'ma_analytics_optout';
  var SOURCE_KEY = 'ma_session_source';
  var UTM_SOURCE_KEY = 'ma_session_utm_source';
  var UTM_MEDIUM_KEY = 'ma_session_utm_medium';
  var UTM_CAMPAIGN_KEY = 'ma_session_utm_campaign';
  var ENDPOINT = '/admin/track.php';

  window.moliendaAnalytics = {
    optOut: function () {
      try {
        window.localStorage.setItem(OPTOUT_KEY, '1');
        window.localStorage.removeItem(VISITOR_KEY);
        window.sessionStorage.removeItem(SOURCE_KEY);
        window.sessionStorage.removeItem(UTM_SOURCE_KEY);
        window.sessionStorage.removeItem(UTM_MEDIUM_KEY);
        window.sessionStorage.removeItem(UTM_CAMPAIGN_KEY);
      } catch (error) {}
    },
    optIn: function () {
      try { window.localStorage.removeItem(OPTOUT_KEY); } catch (error) {}
    },
    isOptedOut: function () {
      try { return window.localStorage.getItem(OPTOUT_KEY) === '1'; } catch (error) { return false; }
    }
  };

  var host = window.location.hostname || '';
  var isProduction = /(^|\.)molienda-artesanal\.nerisatech\.com$/i.test(host);
  var isLocal = host === 'localhost' || host === '127.0.0.1';
  if (!isProduction && !isLocal) return;
  if (navigator.doNotTrack === '1' || window.doNotTrack === '1' || navigator.globalPrivacyControl === true) return;
  try {
    if (window.localStorage && window.localStorage.getItem(OPTOUT_KEY) === '1') return;
  } catch (error) {
    // Si el navegador bloquea localStorage, seguimos sin persistencia.
  }

  var device = window.innerWidth < 768 ? 'mobile' : (window.innerWidth < 1024 ? 'tablet' : 'desktop');

  function randomHex(length) {
    var bytes = new Uint8Array(Math.ceil(length / 2));
    if (window.crypto && window.crypto.getRandomValues) {
      window.crypto.getRandomValues(bytes);
    } else {
      for (var i = 0; i < bytes.length; i++) bytes[i] = Math.floor(Math.random() * 256);
    }
    return Array.prototype.map.call(bytes, function (byte) {
      return byte.toString(16).padStart(2, '0');
    }).join('').slice(0, length);
  }

  function getVisitorId() {
    try {
      var value = window.localStorage.getItem(VISITOR_KEY);
      if (!value || !/^[a-f0-9]{32}$/.test(value)) {
        value = randomHex(32);
        window.localStorage.setItem(VISITOR_KEY, value);
      }
      return value;
    } catch (error) {
      return '';
    }
  }

  function classifyReferrer(referrer) {
    if (!referrer) return 'directo';
    var refHost = '';
    try { refHost = new URL(referrer).hostname.toLowerCase(); } catch (error) { return 'directo'; }
    if (!refHost || refHost.indexOf('molienda-artesanal.nerisatech.com') !== -1 || refHost.indexOf('nerisatech.com') !== -1) return 'directo';
    if (refHost.indexOf('instagram') !== -1) return 'instagram';
    if (refHost.indexOf('facebook') !== -1 || refHost.indexOf('fb.com') !== -1) return 'facebook';
    if (refHost.indexOf('tiktok') !== -1) return 'tiktok';
    if (refHost === 't.co' || refHost.indexOf('twitter') !== -1 || refHost === 'x.com') return 'x';
    if (refHost.indexOf('linkedin') !== -1) return 'linkedin';
    if (refHost.indexOf('youtube') !== -1 || refHost.indexOf('youtu.be') !== -1) return 'youtube';
    if (refHost.indexOf('pinterest') !== -1) return 'pinterest';
    if (refHost.indexOf('wa.me') !== -1 || refHost.indexOf('whatsapp') !== -1) return 'whatsapp';
    if (refHost.indexOf('google') !== -1) return 'google';
    return refHost;
  }

  function getAttribution() {
    var utmSource = '';
    var utmMedium = '';
    var utmCampaign = '';
    try {
      var params = new URLSearchParams(window.location.search);
      utmSource = (params.get('utm_source') || '').trim().toLowerCase();
      utmMedium = (params.get('utm_medium') || '').trim().toLowerCase();
      utmCampaign = (params.get('utm_campaign') || '').trim();
    } catch (error) {}

    if (utmSource || utmMedium || utmCampaign) {
      var campaignSource = utmSource || classifyReferrer(document.referrer);
      try {
        window.sessionStorage.setItem(SOURCE_KEY, campaignSource);
        window.sessionStorage.setItem(UTM_SOURCE_KEY, utmSource);
        window.sessionStorage.setItem(UTM_MEDIUM_KEY, utmMedium);
        window.sessionStorage.setItem(UTM_CAMPAIGN_KEY, utmCampaign);
      } catch (error) {}
      return {
        source: campaignSource,
        utm_source: utmSource,
        utm_medium: utmMedium,
        utm_campaign: utmCampaign
      };
    }

    try {
      var storedSource = window.sessionStorage.getItem(SOURCE_KEY) || '';
      if (storedSource) {
        return {
          source: storedSource,
          utm_source: window.sessionStorage.getItem(UTM_SOURCE_KEY) || '',
          utm_medium: window.sessionStorage.getItem(UTM_MEDIUM_KEY) || '',
          utm_campaign: window.sessionStorage.getItem(UTM_CAMPAIGN_KEY) || ''
        };
      }
    } catch (error) {}

    var referrerSource = classifyReferrer(document.referrer);
    try {
      window.sessionStorage.setItem(SOURCE_KEY, referrerSource);
      window.sessionStorage.setItem(UTM_SOURCE_KEY, '');
      window.sessionStorage.setItem(UTM_MEDIUM_KEY, referrerSource === 'directo' ? 'directo' : 'referral');
      window.sessionStorage.setItem(UTM_CAMPAIGN_KEY, '');
    } catch (error) {}
    return {
      source: referrerSource,
      utm_source: '',
      utm_medium: referrerSource === 'directo' ? 'directo' : 'referral',
      utm_campaign: ''
    };
  }

  function slug(text) {
    return String(text || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '_')
      .replace(/^_+|_+$/g, '')
      .slice(0, 60);
  }

  function send(payload) {
    payload.visitor_id = getVisitorId();
    var attribution = getAttribution();
    payload.source = attribution.source;
    payload.utm_source = attribution.utm_source;
    payload.utm_medium = attribution.utm_medium;
    payload.utm_campaign = attribution.utm_campaign;
    var path = window.location.pathname || '/';
    if (path === '/index.html') path = '/';
    payload.path = path;
    payload.device = device;
    payload.referrer = document.referrer || '';
    var body = JSON.stringify(payload);

    if (navigator.sendBeacon) {
      try {
        var blob = new Blob([body], { type: 'application/json' });
        if (navigator.sendBeacon(ENDPOINT, blob)) return;
      } catch (error) {
        // Continúa con fetch.
      }
    }

    try {
      fetch(ENDPOINT, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: body,
        keepalive: true,
        credentials: 'omit',
        mode: 'cors'
      });
    } catch (error) {
      // La analítica nunca debe romper la página.
    }
  }

  function sectionFor(element) {
    var section = element.closest('[data-track-section]');
    if (section) return section.getAttribute('data-track-section');
    if (element.closest('header')) return 'header';
    if (element.closest('footer')) return 'footer';
    if (element.closest('.to-top')) return 'flotante';
    return 'global';
  }

  function labelFor(element) {
    if (element.dataset && element.dataset.track) return element.dataset.track;
    var href = element.getAttribute('href') || '';
    var text = (element.getAttribute('aria-label') || element.textContent || '').trim().replace(/\s+/g, ' ');

    if (href.indexOf('tel:') === 0) return 'telefono';
    if (href.indexOf('mailto:') === 0) return 'email';
    if (href.indexOf('wa.me') !== -1) return 'whatsapp';
    if (href.charAt(0) === '#') return 'nav_' + (slug(href.slice(1)) || 'inicio');
    if (/^https?:\/\//i.test(href)) {
      try {
        return 'externo_' + (slug(new URL(href).hostname) || 'enlace');
      } catch (error) {
        return 'externo_' + (slug(text) || 'enlace');
      }
    }
    if (/\.html($|\?)/.test(href)) return 'nav_' + (slug(href.split('?')[0].replace('.html', '')) || 'inicio');
    return slug(text) || 'boton';
  }

  // Visita inicial
  send({ type: 'pageview', section: 'global', label: 'pageview', detail: '' });

  // Secciones vistas (una vez por sección y por carga de página)
  if ('IntersectionObserver' in window) {
    var seen = {};
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var name = entry.target.getAttribute('data-track-section');
        if (!name || seen[name]) return;
        seen[name] = true;
        send({ type: 'section_view', section: name, label: 'vista_seccion' });
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.2 });

    document.querySelectorAll('main [data-track-section]').forEach(function (section) {
      observer.observe(section);
    });
  }

  // Clics en enlaces y botones
  document.addEventListener('click', function (event) {
    var element = event.target.closest('a,button');
    if (!element) return;
    if (element.tagName === 'BUTTON' && (element.getAttribute('type') || 'submit') === 'submit') return;
    if (element.hasAttribute('data-track-ignore')) return;
    send({
      type: 'click',
      section: sectionFor(element),
      label: labelFor(element),
      detail: (element.dataset && element.dataset.trackDetail) || ''
    });
  }, true);

  // Envíos de formulario (si en el futuro se agregan)
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || form.tagName !== 'FORM') return;
    var id = form.id || form.getAttribute('name') || 'formulario';
    send({
      type: 'form_submit',
      section: sectionFor(form),
      label: 'form_' + slug(id)
    });
  }, true);
})();
