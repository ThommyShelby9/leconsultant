/* Le Consultant — comportements du site public, sans dépendance externe. */
(function () {
  'use strict';

  // Menu mobile
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('site-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Apparition douce des blocs marqués .reveal
  var items = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && items.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('visible'); io.unobserve(e.target); }
      });
    }, { rootMargin: '0px 0px -40px 0px' });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('visible'); });
  }

  // Fenêtres <dialog> : bouton [data-dialog="id"] pour ouvrir, [data-close] ou clic hors du cadre pour fermer
  document.querySelectorAll('[data-dialog]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = document.getElementById(b.getAttribute('data-dialog'));
      if (d && d.showModal) d.showModal();
    });
  });
  document.querySelectorAll('dialog').forEach(function (d) {
    d.addEventListener('click', function (ev) { if (ev.target === d || ev.target.hasAttribute('data-close')) d.close(); });
  });

  // Décompte : <span data-countdown="date ISO"> → « 3 j 04:12:09 »
  var counters = document.querySelectorAll('[data-countdown]');
  if (counters.length) {
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var tick = function () {
      counters.forEach(function (el) {
        var s = Math.max(0, Math.floor((new Date(el.getAttribute('data-countdown')) - new Date()) / 1000));
        var d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60);
        el.textContent = (d ? d + ' j ' : '') + pad(h) + ':' + pad(m) + ':' + pad(s % 60);
      });
    };
    tick(); setInterval(tick, 1000);
  }

  // Confirmation avant une action sensible : <form data-confirm="Message">
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });
})();

// Listes à choix multiples avec recherche : <select multiple data-recherche data-placeholder="…">.
// La liste native reste la source de vérité (envoyée avec le formulaire) ; l'interface la pilote.
(function () {
  var norm = function (s) { return (s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); };
  document.querySelectorAll('select[multiple][data-recherche]').forEach(function (sel) {
    var wrap = document.createElement('div'); wrap.className = 'ms';
    var box = document.createElement('div'); box.className = 'ms-box';
    var input = document.createElement('input'); input.type = 'text'; input.className = 'ms-search';
    input.placeholder = sel.getAttribute('data-placeholder') || 'Rechercher…'; input.autocomplete = 'off';
    input.setAttribute('aria-label', input.placeholder);
    var list = document.createElement('div'); list.className = 'ms-list'; list.setAttribute('role', 'listbox'); list.hidden = true;
    var actif = -1, visibles = [];

    // Options (et groupes) de la liste native.
    var lignes = [];
    Array.prototype.forEach.call(sel.children, function (n) {
      var groupe = n.tagName === 'OPTGROUP' ? n.label : '';
      var opts = n.tagName === 'OPTGROUP' ? n.querySelectorAll('option') : [n];
      if (groupe) { var g = document.createElement('div'); g.className = 'ms-group'; g.textContent = groupe; list.appendChild(g); lignes.push({ groupe: g }); }
      Array.prototype.forEach.call(opts, function (o) {
        var d = document.createElement('div'); d.className = 'ms-opt'; d.setAttribute('role', 'option'); d.textContent = o.textContent;
        d.addEventListener('mousedown', function (e) { e.preventDefault(); basculer(o); input.focus(); });
        list.appendChild(d); lignes.push({ opt: o, el: d, cle: norm(o.textContent + ' ' + groupe) });
      });
    });

    function etiquettes() {
      box.querySelectorAll('.ms-tag').forEach(function (t) { t.remove(); });
      Array.prototype.forEach.call(sel.options, function (o) {
        if (!o.selected) return;
        var t = document.createElement('span'); t.className = 'ms-tag'; t.textContent = o.textContent;
        var x = document.createElement('button'); x.type = 'button'; x.setAttribute('aria-label', 'Retirer ' + o.textContent); x.textContent = '×';
        x.addEventListener('click', function () { o.selected = false; etiquettes(); filtrer(); });
        t.appendChild(x); box.insertBefore(t, input);
      });
      lignes.forEach(function (l) { if (l.opt) l.el.classList.toggle('on', l.opt.selected); });
    }
    function basculer(o) { o.selected = !o.selected; etiquettes(); }
    function filtrer() {
      var q = norm(input.value.trim()); visibles = [];
      var groupeCourant = null, groupeVisible = false;
      lignes.forEach(function (l) {
        if (l.groupe) { if (groupeCourant) groupeCourant.hidden = !groupeVisible; groupeCourant = l.groupe; groupeVisible = false; return; }
        var ok = !q || q.split(/\s+/).every(function (m) { return l.cle.indexOf(m) !== -1; });
        l.el.hidden = !ok; if (ok) { visibles.push(l); groupeVisible = true; }
      });
      if (groupeCourant) groupeCourant.hidden = !groupeVisible;
      actif = -1; surligner();
    }
    function surligner() {
      visibles.forEach(function (l, i) { l.el.classList.toggle('actif', i === actif); });
      if (actif >= 0) visibles[actif].el.scrollIntoView({ block: 'nearest' });
    }
    function ouvrir() { list.hidden = false; wrap.classList.add('ouvert'); }
    function fermer() { list.hidden = true; wrap.classList.remove('ouvert'); }

    input.addEventListener('focus', function () { filtrer(); ouvrir(); });
    input.addEventListener('input', function () { filtrer(); ouvrir(); });
    input.addEventListener('blur', function () { setTimeout(function () { fermer(); input.value = ''; }, 120); });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); ouvrir(); actif = Math.min(actif + 1, visibles.length - 1); surligner(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); actif = Math.max(actif - 1, 0); surligner(); }
      else if (e.key === 'Enter') { e.preventDefault(); if (actif >= 0) { basculer(visibles[actif].opt); } else if (visibles.length === 1) { basculer(visibles[0].opt); input.value = ''; filtrer(); } }
      else if (e.key === 'Escape') { fermer(); }
      else if (e.key === 'Backspace' && !input.value) {
        var choisis = Array.prototype.filter.call(sel.options, function (o) { return o.selected; });
        if (choisis.length) { choisis[choisis.length - 1].selected = false; etiquettes(); filtrer(); }
      }
    });
    box.addEventListener('mousedown', function (e) { if (e.target === box) { e.preventDefault(); input.focus(); } });

    sel.hidden = true; sel.tabIndex = -1;
    var label = document.querySelector('label[for="' + sel.id + '"]');
    if (label) label.setAttribute('for', ''), label.addEventListener('click', function () { input.focus(); });
    box.appendChild(input); wrap.appendChild(box); wrap.appendChild(list);
    sel.parentNode.insertBefore(wrap, sel.nextSibling);
    etiquettes();
  });
})();
