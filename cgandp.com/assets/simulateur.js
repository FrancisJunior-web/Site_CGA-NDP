/* Simulateur IGS et droit de licence – les paramètres viennent de l'administration (data-params). */
(function () {
  function f(x) { return Math.round(x).toLocaleString('fr-FR') + ' FCFA'; }
  function n(e) { if (!e) return 0; var v = parseFloat(e.value); return v > 0 ? v : 0; }
  function t(modele, val) { return String(modele || '').replace(/\{(\w+)\}/g, function (m, k) { return k in val ? val[k] : m; }); }

  /* Calcul pur, réutilisé par l'aperçu de l'administration. */
  function calculer(P, act, A, N, U) {
    var T = A + N + U, a = P.activites[act] || P.activites[0];
    if (T === 0) return { etat: 'vide' };
    if (a && a.plafond > 0 && T >= a.plafond) return { etat: 'reel', T: T, seuil: a.plafond };
    var i = 0; while (i < P.bareme.length - 1 && T >= P.bareme[i][0]) i++;
    var igs = P.bareme[i][1], igsC = igs * (1 - P.abat), mult = 0, type = '';
    if (P.licence) {
      if (A > 0 && N > 0) {
        if (P.regle === 'cumul') { mult = P.licA + P.licN; type = 'type_deux'; }
        else { mult = Math.max(P.licA, P.licN); type = P.licA >= P.licN ? 'type_alcool' : 'type_non_alcool'; }
      } else if (A > 0) { mult = P.licA; type = 'type_alcool'; }
      else if (N > 0) { mult = P.licN; type = 'type_non_alcool'; }
    }
    var lic = mult * igs, licC = P.licAbattue ? mult * igsC : lic;
    return { etat: 'ok', T: T, classe: i + 1, igs: igs, igsC: igsC, mult: mult, type: type, lic: lic, licC: licC, sans: igs + lic, avec: igsC + licC };
  }
  window.CgaSimulateur = { calculer: calculer };

  function brancher(box) {
    var P; try { P = JSON.parse(box.getAttribute('data-params')); } catch (e) { return; }
    var q = function (c) { return box.querySelector(c); }, a = q('.sim-a'), al = q('.sim-alc'), no = q('.sim-non'), au = q('.sim-aut'), r = q('.sim-r'), L = P.lib || {};
    var reduit = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    function maj(html, etat) {
      r.className = 'resultat sim-r sim-' + etat;
      r.innerHTML = html;
      if (!reduit) { r.classList.remove('sim-anime'); void r.offsetWidth; r.classList.add('sim-anime'); }
    }
    /* Aide à la saisie : montant lisible, ou message si la valeur est négative (le calcul, lui, ignore toujours les valeurs négatives). */
    function aide(e) {
      if (!e) return;
      var z = e.parentNode.parentNode.querySelector('.sim-aide'), v = parseFloat(e.value);
      if (e.value !== '' && v < 0) { e.setAttribute('aria-invalid', 'true'); z.className = 'sim-aide sim-aide-err'; z.textContent = 'Saisissez un montant positif.'; }
      else { e.removeAttribute('aria-invalid'); z.className = 'sim-aide'; z.textContent = v > 0 ? '= ' + f(v) : ''; }
    }
    function c() {
      var R = calculer(P, +a.value, n(al), n(no), n(au));
      if (R.etat === 'vide') { maj(L.attente || '', 'attente'); return; }
      if (R.etat === 'reel') { maj(t(L.reel, { ca: f(R.T), seuil: f(R.seuil) }), 'reel'); return; }
      var v = { ca: f(R.T), classe: R.classe, nb_classes: P.bareme.length, igs: f(R.igs), igs_cga: f(R.igsC), licence: f(R.lic), licence_cga: f(R.licC),
        multiplicateur: String(R.mult).replace('.', ','), type: L[R.type] || '', total: f(R.sans), total_cga: f(R.avec), economie: f(R.sans - R.avec) };
      var h = '<div class="sim-cartes">'
        + '<div class="sim-carte"><span>Sans adhésion</span><b>' + v.total + '</b><small>Total estimé par an</small></div>'
        + '<div class="sim-carte sim-carte-cga"><span>Avec adhésion au CGA</span><b>' + v.total_cga + '</b><small>Total estimé par an</small></div>'
        + '<div class="sim-carte sim-carte-eco"><span>Économie estimée</span><b>' + v.economie + '</b><small>par an, avant coût de l’adhésion</small></div></div>'
        + '<p class="sim-classe">Classe <strong>' + R.classe + '</strong> sur ' + P.bareme.length + '</p>'
        + '<div class="sim-detail">' + t(L.ligne_ca, v) + '<br>' + t(L.ligne_igs, v) + '<br>';
      if (R.mult) h += t(L.ligne_licence, v) + '<br>';
      h += t(L.ligne_total, v) + '</div>';
      if (R.classe <= P.repr && L.representation) h += '<p class="sim-repr">' + L.representation + '</p>';
      maj(h, 'ok');
    }
    [al, no, au].forEach(function (e) { if (e) e.addEventListener('input', function () { aide(e); c(); }); });
    a.addEventListener('change', c);
    box.cgaRecalculer = c;
  }
  function init() { document.querySelectorAll('.simulateur[data-params]').forEach(brancher); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
