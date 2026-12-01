/* CGA NDP – interactions du site public (navigation, apparitions, compteurs, carrousel, accordéons).
   Tout est optionnel : sans JavaScript, le contenu reste entièrement visible et utilisable. */
(function () {
  'use strict';
  var d = document, root = d.documentElement;
  var reduit = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (s, c) { return (c || d).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); };

  /* ---------- en-tête : ombre au défilement ---------- */
  function entete() {
    var h = $('#haut'); if (!h) return;
    var t = false;
    function m() { t = false; h.classList.toggle('is-scrolled', window.scrollY > 8); }
    window.addEventListener('scroll', function () { if (!t) { t = true; requestAnimationFrame(m); } }, { passive: true });
    m();
  }

  /* ---------- menu mobile et sous-menus ---------- */
  function menu() {
    var b = $('.burger'), n = $('#menu'); if (!b || !n) return;
    function ouvrir(o) {
      n.classList.toggle('ouvert', o); b.setAttribute('aria-expanded', o ? 'true' : 'false');
      b.setAttribute('aria-label', o ? 'Fermer le menu' : 'Ouvrir le menu');
      root.style.overflow = o && window.innerWidth <= 980 ? 'hidden' : '';
    }
    b.addEventListener('click', function () { ouvrir(!n.classList.contains('ouvert')); });
    n.addEventListener('click', function (e) { var a = e.target.closest('a'); if (a) ouvrir(false); });
    d.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      if (n.classList.contains('ouvert')) { ouvrir(false); b.focus(); }
      $$('.a-sous.ouvert').forEach(function (li) { fermerSous(li); });
    });
    window.addEventListener('resize', function () { if (window.innerWidth > 980) ouvrir(false); });
    function fermerSous(li) { li.classList.remove('ouvert'); var x = $('.sous-bouton', li); if (x) x.setAttribute('aria-expanded', 'false'); }
    $$('.sous-bouton').forEach(function (x) {
      x.addEventListener('click', function () {
        var li = x.parentNode, o = !li.classList.contains('ouvert');
        $$('.a-sous.ouvert').forEach(fermerSous);
        li.classList.toggle('ouvert', o); x.setAttribute('aria-expanded', o ? 'true' : 'false');
      });
    });
    d.addEventListener('click', function (e) { if (!e.target.closest('.a-sous')) $$('.a-sous.ouvert').forEach(fermerSous); });
  }

  /* ---------- apparition progressive au défilement ---------- */
  var GRILLES = '.liste,.deux,.une,.equipe,.evts,.articles,.chiffres-in,.bilan,.galerie,.ech,.temoins:not([data-carrousel]),.trois';
  function apparitions() {
    if (reduit || d.body.classList.contains('admin') || !('IntersectionObserver' in window)) return;
    var cibles = [];
    function marquer(el, i) { if (!el || el.classList.contains('rv')) return; el.classList.add('rv'); el.style.setProperty('--d', Math.min(i, 5) * 90 + 'ms'); cibles.push(el); }
    $$('.bloc > .wrap, .chiffres > .wrap, .appel > .wrap').forEach(function (w) {
      Array.prototype.forEach.call(w.children, function (c, i) {
        if (c.matches(GRILLES)) Array.prototype.forEach.call(c.children, function (k, j) { marquer(k, j); });
        else if (c.matches('.simulateur,.aimant,.rdv-grille,.detail')) marquer(c, 0);
        else marquer(c, 0);
      });
    });
    $$('details').forEach(function (x, i) { marquer(x, i % 4); });
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('vu'); io.unobserve(e.target); } });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    cibles.forEach(function (c) { io.observe(c); });
    setTimeout(function () { cibles.forEach(function (c) { c.classList.add('vu'); }); }, 4500); /* filet de sécurité */
  }

  /* ---------- compteurs animés (« Plus de 200 ») ---------- */
  function compteurs() {
    var els = $$('.compteur[data-n]'); if (!els.length || reduit || !('IntersectionObserver' in window)) return;
    function anime(el) {
      var n = +el.dataset.n, t0 = null, dur = 1400;
      el.textContent = '0';
      requestAnimationFrame(function s(t) {
        if (t0 === null) t0 = t;
        var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3);
        el.textContent = Math.round(n * e);
        if (p < 1) requestAnimationFrame(s); else el.textContent = n;
      });
    }
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { io.unobserve(e.target); anime(e.target); } }); }, { threshold: 0.6 });
    els.forEach(function (el) { io.observe(el); });
  }

  /* ---------- carrousel de témoignages ---------- */
  function carrousels() {
    $$('[data-carrousel]').forEach(function (piste) {
      var cartes = $$(':scope > .temoin', piste); if (cartes.length < 2) return;
      piste.classList.add('carrousel-actif');
      var ctrl = d.createElement('div'); ctrl.className = 'carr-ctrl';
      ctrl.innerHTML = '<div class="carr-points" role="group" aria-label="Choisir un témoignage"></div><div class="carr-btns"><button type="button" class="carr-btn" data-s="-1" aria-label="Témoignage précédent"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button><button type="button" class="carr-btn" data-s="1" aria-label="Témoignage suivant"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button></div>';
      piste.parentNode.insertBefore(ctrl, piste);
      var pts = $('.carr-points', ctrl), prev = $('[data-s="-1"]', ctrl), next = $('[data-s="1"]', ctrl), pas = 0;
      cartes.forEach(function (c, i) {
        var p = d.createElement('button'); p.type = 'button'; p.className = 'carr-point'; p.setAttribute('aria-label', 'Témoignage ' + (i + 1));
        p.addEventListener('click', function () { aller(i); }); pts.appendChild(p);
      });
      function largeur() { return cartes[0].getBoundingClientRect().width + (parseFloat(getComputedStyle(piste).columnGap) || 24); }
      function aller(i) { piste.scrollTo({ left: i * largeur(), behavior: reduit ? 'auto' : 'smooth' }); }
      function maj() {
        var w = largeur(), i = Math.round(piste.scrollLeft / w), max = piste.scrollWidth - piste.clientWidth;
        var visibles = Math.max(1, Math.round(piste.clientWidth / w)), dernier = cartes.length - visibles;
        $$('.carr-point', ctrl).forEach(function (p, k) { p.setAttribute('aria-current', k === i ? 'true' : 'false'); p.hidden = k > dernier; });
        prev.disabled = piste.scrollLeft < 4; next.disabled = piste.scrollLeft > max - 4;
        ctrl.hidden = max < 4;
      }
      prev.addEventListener('click', function () { piste.scrollBy({ left: -largeur(), behavior: reduit ? 'auto' : 'smooth' }); });
      next.addEventListener('click', function () { piste.scrollBy({ left: largeur(), behavior: reduit ? 'auto' : 'smooth' }); });
      var t = false; piste.addEventListener('scroll', function () { if (!t) { t = true; requestAnimationFrame(function () { t = false; maj(); }); } }, { passive: true });
      window.addEventListener('resize', maj); maj();
    });
  }

  /* ---------- accordéon FAQ avec transition de hauteur ---------- */
  function accordeons() {
    if (reduit) return;
    $$('details').forEach(function (det) {
      var s = $('summary', det), c = $('.faq-rep', det); if (!s || !c) return;
      var anim = null;
      s.addEventListener('click', function (e) {
        e.preventDefault();
        if (anim) anim.cancel();
        if (!det.open) {
          det.open = true; var h = c.scrollHeight;
          anim = c.animate([{ height: '0px' }, { height: h + 'px' }], { duration: 320, easing: 'cubic-bezier(.22,.61,.36,1)' });
          anim.onfinish = anim.oncancel = function () { anim = null; };
        } else {
          var h2 = c.offsetHeight;
          anim = c.animate([{ height: h2 + 'px' }, { height: '0px' }], { duration: 260, easing: 'cubic-bezier(.22,.61,.36,1)' });
          anim.onfinish = function () { det.open = false; anim = null; }; anim.oncancel = function () { anim = null; };
        }
      });
    });
  }

  /* ---------- bulle promotionnelle : visible seulement après le haut de page ---------- */
  function bulle() {
    var f = $('.flottant'); if (!f) return;
    var t = false;
    function m() { t = false; f.classList.toggle('visible', window.scrollY > Math.max(520, window.innerHeight * 0.7)); }
    window.addEventListener('scroll', function () { if (!t) { t = true; requestAnimationFrame(m); } }, { passive: true });
    m();
  }

  function init() { bulle(); entete(); menu(); apparitions(); compteurs(); carrousels(); accordeons(); }
  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', init); else init();
})();
