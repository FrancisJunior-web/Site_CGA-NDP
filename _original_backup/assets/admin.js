/* Administration CGA NDP : éditeur de texte enrichi, médiathèque, champs répétables. Sans dépendance externe. */
(function () {
  'use strict';
  var CSRF = (document.querySelector('input[name="csrf"]') || {}).value || '';
  var API = 'medias.php?api=';

  function el(tag, attrs, html) {
    var e = document.createElement(tag);
    if (attrs) Object.keys(attrs).forEach(function (k) { if (k === 'text') e.textContent = attrs[k]; else e.setAttribute(k, attrs[k]); });
    if (html != null) e.innerHTML = html;
    return e;
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  // Les fichiers sont enregistrés sans « ../ » (adresse vue depuis la racine du site) ; on l'ajoute seulement pour l'affichage dans l'administration.
  function versAffichage(h) { return String(h || '').replace(/(\s(?:src|href|poster)=")(uploads|assets)\//g, '$1../$2/'); }
  function versStockage(h) { return String(h || '').replace(/(\s(?:src|href|poster)=")\.\.\/(uploads|assets)\//g, '$1$2/'); }

  // ------------------------------------------------------------------ fenêtre modale
  function fenetre(titre, contenu, boutons) {
    var fond = el('div', { 'class': 'modale-fond' }), boite = el('div', { 'class': 'modale', role: 'dialog', 'aria-modal': 'true', 'aria-label': titre });
    var tete = el('div', { 'class': 'modale-tete' }, '<h2>' + esc(titre) + '</h2>'), fermer = el('button', { type: 'button', 'class': 'lien', 'aria-label': 'Fermer' }, 'Fermer');
    tete.appendChild(fermer); boite.appendChild(tete);
    var corps = el('div', { 'class': 'modale-corps' }); if (typeof contenu === 'string') corps.innerHTML = contenu; else corps.appendChild(contenu); boite.appendChild(corps);
    var pied = el('div', { 'class': 'modale-pied' }); boite.appendChild(pied); fond.appendChild(boite); document.body.appendChild(fond);
    function close() { fond.remove(); document.removeEventListener('keydown', echap); }
    function echap(e) { if (e.key === 'Escape') close(); }
    document.addEventListener('keydown', echap);
    fermer.onclick = close; fond.addEventListener('mousedown', function (e) { if (e.target === fond) close(); });
    (boutons || []).forEach(function (b) { var x = el('button', { type: 'button', 'class': 'btn ' + (b.classe || 'btn-bleu') }, esc(b.texte)); x.onclick = function () { if (b.action(corps) !== false) close(); }; pied.appendChild(x); });
    var f = corps.querySelector('input,select,textarea'); if (f) setTimeout(function () { f.focus(); }, 30);
    return { corps: corps, fermer: close, pied: pied };
  }

  // ------------------------------------------------------------------ sélecteur de médias
  function choisirMedia(opt, cb) {
    opt = opt || {}; var type = opt.type || 'image', multiple = !!opt.multiple, choix = [];
    var noms = { image: 'une image', video: 'une vidéo', document: 'un document' };
    var corps = el('div', { 'class': 'selecteur' });
    corps.innerHTML = '<div class="depot-rapide"><label class="btn btn-clair-b btn-petit">Envoyer depuis l’ordinateur<input type="file" multiple hidden></label> <span class="etat aide"></span></div><div class="grille-medias choix"></div>';
    var grille = corps.querySelector('.grille-medias'), etat = corps.querySelector('.etat'), input = corps.querySelector('input[type=file]');
    input.accept = type === 'image' ? 'image/*' : (type === 'video' ? 'video/mp4,video/webm,video/quicktime' : '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx');
    function carte(m) {
      var c = el('button', { type: 'button', 'class': 'carte-media', title: m.nom || m.fichier });
      c.innerHTML = (m.type === 'image' ? '<img src="../' + esc(m.fichier) + '" alt="">' : m.type === 'video' ? '<video src="../' + esc(m.fichier) + '" preload="metadata" muted></video><span class="pastille">Vidéo</span>' : '<span class="doc">' + esc(m.fichier.split('.').pop().toUpperCase()) + '</span>') + '<small>' + esc(m.nom || '') + '</small>';
      c.onclick = function () {
        if (!multiple) { choix = [m]; grille.querySelectorAll('.choisi').forEach(function (x) { x.classList.remove('choisi'); }); c.classList.add('choisi'); return; }
        var i = choix.indexOf(m); if (i >= 0) { choix.splice(i, 1); c.classList.remove('choisi'); } else { choix.push(m); c.classList.add('choisi'); }
      };
      c.ondblclick = function () { if (!multiple) { choix = [m]; valider(); f.fermer(); } };
      return c;
    }
    function charger(selection) {
      etat.textContent = 'Chargement…';
      fetch(API + 'liste&type=' + type, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
        grille.innerHTML = ''; etat.textContent = 'Limite par envoi : ' + d.limite;
        if (!d.medias.length) grille.innerHTML = '<p>Aucun fichier pour le moment. Envoyez-en un depuis votre ordinateur.</p>';
        d.medias.forEach(function (m) { var c = carte(m); grille.appendChild(c); if (selection && selection.indexOf(m.fichier) >= 0) c.click(); });
      }).catch(function () { etat.textContent = 'Impossible de charger la médiathèque (session expirée ?).'; });
    }
    input.onchange = function () {
      if (!input.files.length) return;
      var fd = new FormData(); fd.append('csrf', CSRF); [].forEach.call(input.files, function (x) { fd.append('fichiers[]', x); });
      etat.textContent = 'Envoi en cours…';
      fetch(API + 'envoyer', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
        if (d.erreurs && d.erreurs.length) alert('Certains fichiers n’ont pas été ajoutés :\n' + d.erreurs.join('\n'));
        charger((d.medias || []).map(function (m) { return m.fichier; })); input.value = '';
      }).catch(function () { etat.textContent = 'Échec de l’envoi (fichier trop lourd ?).'; });
    };
    function valider() { if (!choix.length) { alert('Cliquez d’abord sur ' + (noms[type] || 'un fichier') + '.'); return false; } cb(multiple ? choix : choix[0]); }
    var f = fenetre('Médiathèque : choisir ' + (multiple ? 'des images' : (noms[type] || 'un fichier')), corps, [{ texte: multiple ? 'Ajouter la sélection' : 'Utiliser', action: valider }]);
    charger();
  }
  window.choisirMedia = choisirMedia;

  // ------------------------------------------------------------------ vidéos externes
  function videoIntegration(u) {
    u = (u || '').trim(); var m;
    if ((m = u.match(/^https?:\/\/(?:www\.|m\.)?(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/|youtube-nocookie\.com\/embed\/)([A-Za-z0-9_-]{6,20})/))) return 'https://www.youtube-nocookie.com/embed/' + m[1];
    if ((m = u.match(/^https?:\/\/(?:www\.|player\.)?vimeo\.com\/(?:video\/)?(\d{5,12})/))) return 'https://player.vimeo.com/video/' + m[1];
    if ((m = u.match(/^https?:\/\/(?:www\.)?dailymotion\.com\/(?:embed\/)?video\/([A-Za-z0-9]{5,12})/))) return 'https://www.dailymotion.com/embed/video/' + m[1];
    if (/^https:\/\/www\.facebook\.com\/plugins\/video\.php\?/.test(u)) return u;
    if (/^https?:\/\/(?:www\.|m\.)?facebook\.com\/.+\/videos\//.test(u) || /^https?:\/\/fb\.watch\//.test(u)) return 'https://www.facebook.com/plugins/video.php?href=' + encodeURIComponent(u) + '&show_text=false';
    if (/^https:\/\/www\.google\.com\/maps\/embed\?pb=/.test(u)) return u;
    return null;
  }

  // ------------------------------------------------------------------ nettoyage du collage (Word, pages web)
  var GARDE = { P: 1, BR: 1, H2: 1, H3: 1, H4: 1, STRONG: 1, B: 1, EM: 1, I: 1, U: 1, S: 1, UL: 1, OL: 1, LI: 1, BLOCKQUOTE: 1, A: 1, TABLE: 1, THEAD: 1, TBODY: 1, TR: 1, TH: 1, TD: 1, HR: 1, IMG: 1, SUB: 1, SUP: 1 };
  var JETTE = { SCRIPT: 1, STYLE: 1, META: 1, LINK: 1, TITLE: 1, XML: 1, IFRAME: 1, OBJECT: 1, SVG: 1 };
  function nettoyerCollage(html) {
    var t = document.createElement('template'); t.innerHTML = html.replace(/<!--[\s\S]*?-->/g, '');
    (function net(n) {
      [].slice.call(n.childNodes).forEach(function (c) {
        if (c.nodeType === 3) return;
        if (c.nodeType !== 1) { c.remove(); return; }
        var tg = c.tagName.toUpperCase();
        if (JETTE[tg] || tg.indexOf(':') > 0 && !c.textContent.trim()) { c.remove(); return; }
        net(c);
        if (tg === 'H1') { var h = document.createElement('h2'); while (c.firstChild) h.appendChild(c.firstChild); c.replaceWith(h); return; }
        if (tg === 'DIV') { var p = document.createElement('p'); while (c.firstChild) p.appendChild(c.firstChild); c.replaceWith(p); return; }
        if (!GARDE[tg]) { while (c.firstChild) n.insertBefore(c.firstChild, c); c.remove(); return; }
        [].slice.call(c.attributes).forEach(function (a) { if (['href', 'src', 'alt', 'colspan', 'rowspan'].indexOf(a.name) < 0) c.removeAttribute(a.name); });
        if (tg === 'IMG' && !/^https?:|^\.\.\/uploads\//.test(c.getAttribute('src') || '')) c.remove();
      });
    })(t.content);
    var d = document.createElement('div'); d.appendChild(t.content); return d.innerHTML;
  }

  // ------------------------------------------------------------------ éditeur de texte enrichi
  var OUTILS = [
    ['format'], ['|'],
    ['bold', '<b>G</b>', 'Gras (Ctrl+B)'], ['italic', '<i>I</i>', 'Italique (Ctrl+I)'], ['underline', '<u>S</u>', 'Souligné'], ['strikeThrough', '<s>B</s>', 'Barré'], ['|'],
    ['insertUnorderedList', '• Liste', 'Liste à puces'], ['insertOrderedList', '1. Liste', 'Liste numérotée'], ['|'],
    ['justifyLeft', '⇤', 'Aligner à gauche'], ['justifyCenter', '↔', 'Centrer'], ['justifyRight', '⇥', 'Aligner à droite'], ['|'],
    ['lien', 'Lien', 'Insérer un lien'], ['unlink', 'Sans lien', 'Retirer le lien'], ['bouton', 'Bouton', 'Insérer un bouton (lien mis en valeur)'], ['|'],
    ['image', 'Image', 'Insérer une image de la médiathèque'], ['video', 'Vidéo', 'Insérer une vidéo (YouTube, Facebook, Vimeo ou fichier)'], ['document', 'Document', 'Lien vers un document (PDF, Word, Excel)'],
    ['tableau', 'Tableau', 'Insérer un tableau'], ['ligne', '+ Ligne', 'Ajouter une ligne au tableau'], ['insertHorizontalRule', '—', 'Trait de séparation'], ['|'],
    ['removeFormat', 'Effacer', 'Effacer la mise en forme'], ['undo', '↶', 'Annuler'], ['redo', '↷', 'Rétablir'], ['source', 'HTML', 'Voir ou modifier le code HTML']
  ];
  function Editeur(ta) {
    if (ta.dataset.pret) return; ta.dataset.pret = '1';
    var box = el('div', { 'class': 'ed' }), barre = el('div', { 'class': 'ed-barre', role: 'toolbar', 'aria-label': 'Mise en forme' });
    var zone = el('div', { 'class': 'ed-zone riche', contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true' });
    zone.style.minHeight = (+ta.dataset.hauteur || 220) + 'px';
    var lib = ta.closest('.champ') && ta.closest('.champ').querySelector('.lib'); if (lib) zone.setAttribute('aria-label', lib.textContent);
    zone.innerHTML = versAffichage(ta.value) || '<p><br></p>';
    ta.parentNode.insertBefore(box, ta); box.appendChild(barre); box.appendChild(zone); box.appendChild(ta); ta.classList.add('ed-source');
    var plage = null, enSource = false;
    function memoriser() { var s = window.getSelection(); if (s.rangeCount && zone.contains(s.anchorNode)) plage = s.getRangeAt(0).cloneRange(); }
    function restaurer() { zone.focus(); if (plage) { var s = window.getSelection(); s.removeAllRanges(); s.addRange(plage); } }
    function sync() { if (!enSource) ta.value = versStockage(zone.innerHTML.replace(/^<p><br><\/p>$/, '')); }
    function cmd(c, v) { restaurer(); document.execCommand(c, false, v == null ? null : v); memoriser(); sync(); }
    function inserer(h) { restaurer(); document.execCommand('insertHTML', false, h); memoriser(); sync(); }
    /* Images, vidéos, tableaux : insérés entre deux paragraphes (et non dedans), sinon le navigateur les découpe. */
    function insererBloc(h) {
      var n = plage ? plage.startContainer : null;
      while (n && n.parentNode !== zone) n = n.parentNode;
      var t = document.createElement('template'); t.innerHTML = h;
      var dernier = t.content.lastChild, frag = t.content;
      if (n && n !== zone) {
        var vide = n.nodeType === 1 && n.tagName === 'P' && !n.textContent.trim() && !n.querySelector('img,iframe,video');
        zone.insertBefore(frag, n.nextSibling); if (vide) n.remove();
      } else zone.appendChild(frag);
      if (!dernier || dernier.tagName !== 'P') { var p = el('p', null, '<br>'); zone.insertBefore(p, (dernier && dernier.nextSibling) || null); dernier = p; }
      var r = document.createRange(); r.setStart(dernier, 0); r.collapse(true);
      var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(r); plage = r.cloneRange(); zone.focus(); sync();
    }
    function garantirParagraphe() {
      if (zone.textContent.trim() === '' && !zone.querySelector('img,iframe,video,table,hr')) {
        zone.innerHTML = '<p><br></p>'; var r = document.createRange(); r.setStart(zone.firstChild, 0); r.collapse(true);
        var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(r);
      }
    }
    zone.addEventListener('keydown', function (e) { if (e.key.length === 1 || e.key === 'Enter') garantirParagraphe(); });
    function blocCourant() { var n = plage ? plage.startContainer : null; while (n && n !== zone) { if (n.nodeType === 1 && /^(P|H2|H3|H4|BLOCKQUOTE|LI)$/.test(n.tagName)) return n; n = n.parentNode; } return null; }
    zone.addEventListener('keyup', memoriser); zone.addEventListener('mouseup', memoriser); zone.addEventListener('input', function () { memoriser(); sync(); });
    zone.addEventListener('blur', function () { sync(); });
    zone.addEventListener('paste', function (e) {
      var d = e.clipboardData; if (!d) return;
      var h = d.getData('text/html'), t = d.getData('text/plain');
      e.preventDefault(); memoriser();
      if (h) inserer(nettoyerCollage(h));
      else inserer(esc(t).split(/\r?\n\r?\n/).map(function (p) { return '<p>' + p.replace(/\r?\n/g, '<br>') + '</p>'; }).join(''));
    });
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}

    OUTILS.forEach(function (o) {
      if (o[0] === '|') { barre.appendChild(el('span', { 'class': 'sep' })); return; }
      if (o[0] === 'format') {
        var s = el('select', { 'aria-label': 'Style du paragraphe', title: 'Style du paragraphe' }, '<option value="">Style…</option><option value="p">Paragraphe</option><option value="h2">Grand titre</option><option value="h3">Titre moyen</option><option value="h4">Petit titre</option><option value="blockquote">Citation</option><option value="note">Petit texte (note)</option><option value="intro">Texte d’introduction</option>');
        s.addEventListener('mousedown', memoriser);
        s.onchange = function () {
          var v = s.value; s.value = ''; if (!v) return;
          if (v === 'note' || v === 'intro') { cmd('formatBlock', '<p>'); var b = blocCourant(); if (b && b.tagName === 'P') { b.className = v; sync(); } return; }
          cmd('formatBlock', '<' + v + '>'); var b2 = blocCourant(); if (b2) { b2.removeAttribute('class'); sync(); }
        };
        barre.appendChild(s); return;
      }
      var b = el('button', { type: 'button', title: o[2], 'aria-label': o[2] }, o[1]);
      b.addEventListener('mousedown', function (e) { e.preventDefault(); memoriser(); });
      b.onclick = function () { action(o[0], b); };
      barre.appendChild(b);
    });

    function action(a, b) {
      if (enSource && a !== 'source') { alert('Revenez d’abord à l’affichage normal (bouton HTML).'); return; }
      switch (a) {
        case 'lien':
          var txt = window.getSelection().toString();
          fenetre('Insérer un lien', '<label>Adresse (https://…, page du site, e-mail ou téléphone)<input name="u" placeholder="https://… ou rendez-vous.php ou mailto:… ou tel:…"></label>' + (txt ? '' : '<label>Texte affiché<input name="t"></label>') + '<label class="coche"><input type="checkbox" name="n"> Ouvrir dans un nouvel onglet</label>', [{ texte: 'Insérer', action: function (c) {
            var u = c.querySelector('[name=u]').value.trim(); if (!u) return false;
            if (/^javascript:/i.test(u)) { alert('Adresse refusée.'); return false; }
            if (/^www\./i.test(u)) u = 'https://' + u;
            var nv = c.querySelector('[name=n]').checked ? ' target="_blank"' : '';
            if (txt) { cmd('createLink', u); if (nv) { var s = window.getSelection(); var n = s.anchorNode; while (n && n.tagName !== 'A') n = n.parentNode; if (n) n.setAttribute('target', '_blank'); sync(); } }
            else inserer('<a href="' + esc(u) + '"' + nv + '>' + esc(c.querySelector('[name=t]').value || u) + '</a>');
          } }]);
          break;
        case 'bouton':
          fenetre('Insérer un bouton', '<label>Texte du bouton<input name="t" value="Demander un rendez-vous"></label><label>Adresse<input name="u" value="rendez-vous.php"></label><label>Couleur<select name="c"><option value="btn-rouge">Rouge</option><option value="btn-bleu">Bleu</option><option value="btn-clair-b">Contour bleu</option></select></label>', [{ texte: 'Insérer', action: function (c) {
            var u = c.querySelector('[name=u]').value.trim(); if (!u || /^javascript:/i.test(u)) return false;
            insererBloc('<p><a class="btn ' + c.querySelector('[name=c]').value + '" href="' + esc(u) + '">' + esc(c.querySelector('[name=t]').value) + '</a></p>');
          } }]);
          break;
        case 'image':
          choisirMedia({ type: 'image' }, function (m) {
            fenetre('Présentation de l’image', '<p><img src="../' + esc(m.fichier) + '" alt="" style="max-height:140px"></p><label>Description (lue par les malvoyants et Google)<input name="a" value="' + esc(m.alt || '') + '"></label><label>Légende sous l’image (facultatif)<input name="l"></label><label>Disposition<select name="d"><option value="img-large">Pleine largeur</option><option value="img-centre">Centrée, taille réelle</option><option value="img-gauche">À gauche, texte autour</option><option value="img-droite">À droite, texte autour</option></select></label>', [{ texte: 'Insérer l’image', action: function (c) {
              var l = c.querySelector('[name=l]').value.trim();
              insererBloc('<figure class="' + c.querySelector('[name=d]').value + '"><img src="../' + esc(m.fichier) + '" alt="' + esc(c.querySelector('[name=a]').value) + '">' + (l ? '<figcaption>' + esc(l) + '</figcaption>' : '') + '</figure>');
            } }]);
          });
          break;
        case 'video':
          var f = fenetre('Insérer une vidéo', '<label>Lien de la vidéo (YouTube, Facebook, Vimeo, Dailymotion)<input name="u" placeholder="https://www.youtube.com/watch?v=…"></label><p class="aide">ou</p><p><button type="button" class="btn btn-clair-b btn-petit" name="m">Choisir une vidéo de la médiathèque</button></p>', [{ texte: 'Insérer la vidéo', action: function (c) {
            var src = videoIntegration(c.querySelector('[name=u]').value);
            if (!src) { alert('Ce lien n’est pas reconnu. Copiez l’adresse de la vidéo depuis YouTube, Facebook, Vimeo ou Dailymotion.'); return false; }
            insererBloc('<div class="video"><iframe src="' + esc(src) + '" title="Vidéo" allowfullscreen></iframe></div>');
          } }]);
          f.corps.querySelector('[name=m]').onclick = function () { f.fermer(); choisirMedia({ type: 'video' }, function (m) { insererBloc('<div class="video"><video src="../' + esc(m.fichier) + '" controls preload="metadata"></video></div>'); }); };
          break;
        case 'document':
          choisirMedia({ type: 'document' }, function (m) { inserer('<a href="../' + esc(m.fichier) + '" target="_blank">' + esc(window.getSelection().toString() || ('Télécharger : ' + (m.nom || 'le document'))) + '</a>'); });
          break;
        case 'tableau':
          fenetre('Insérer un tableau', '<label>Nombre de colonnes<input name="c" type="number" min="1" max="8" value="3"></label><label>Nombre de lignes (sans l’en-tête)<input name="l" type="number" min="1" max="40" value="3"></label>', [{ texte: 'Insérer', action: function (c) {
            var nc = Math.max(1, Math.min(8, +c.querySelector('[name=c]').value || 3)), nl = Math.max(1, Math.min(40, +c.querySelector('[name=l]').value || 3)), h = '<table><thead><tr>';
            for (var i = 0; i < nc; i++) h += '<th>Titre ' + (i + 1) + '</th>'; h += '</tr></thead><tbody>';
            for (var j = 0; j < nl; j++) { h += '<tr>'; for (var k = 0; k < nc; k++) h += '<td>&nbsp;</td>'; h += '</tr>'; }
            insererBloc(h + '</tbody></table>');
          } }]);
          break;
        case 'ligne':
          var n = plage ? plage.startContainer : null; while (n && n !== zone && n.tagName !== 'TR') n = n.parentNode;
          if (!n || n === zone) { alert('Placez d’abord le curseur dans une ligne du tableau.'); return; }
          var tr = n.cloneNode(true); [].forEach.call(tr.children, function (td) { td.innerHTML = '&nbsp;'; if (td.tagName === 'TH') { var x = document.createElement('td'); x.innerHTML = '&nbsp;'; td.replaceWith(x); } });
          var corpsT = n.closest('table').querySelector('tbody') || n.parentNode; if (n.parentNode.tagName === 'THEAD') corpsT.insertBefore(tr, corpsT.firstChild); else n.parentNode.insertBefore(tr, n.nextSibling); sync();
          break;
        case 'source':
          if (!enSource) { sync(); enSource = true; box.classList.add('en-source'); b.classList.add('actif'); ta.focus(); }
          else { enSource = false; box.classList.remove('en-source'); b.classList.remove('actif'); zone.innerHTML = versAffichage(ta.value) || '<p><br></p>'; }
          break;
        default: cmd(a);
      }
    }
    var form = ta.form; if (form) form.addEventListener('submit', function () { if (!enSource) sync(); });
  }
  window.initEditeurs = function (racine) { (racine || document).querySelectorAll('textarea.editeur').forEach(Editeur); };

  // ------------------------------------------------------------------ champs image et galerie
  function initChamps(racine) {
    (racine || document).querySelectorAll('.champ-media').forEach(function (c) {
      if (c.dataset.pret) return; c.dataset.pret = '1';
      var inp = c.querySelector('input[type=hidden]'), ap = c.querySelector('.apercu-media'), ret = c.querySelector('.retirer');
      c.querySelector('.choisir').onclick = function () { choisirMedia({ type: c.dataset.type || 'image' }, function (m) { inp.value = m.fichier; ap.innerHTML = '<img src="../' + esc(m.fichier) + '" alt="">'; ret.hidden = false; marquerModifie(); }); };
      ret.onclick = function () { inp.value = ''; ap.innerHTML = '<span>Aucune image</span>'; ret.hidden = true; marquerModifie(); };
    });
    (racine || document).querySelectorAll('.champ-galerie').forEach(function (c) {
      if (c.dataset.pret) return; c.dataset.pret = '1';
      var inp = c.querySelector('input[type=hidden]'), vg = c.querySelector('.vignettes-gal');
      function maj() { inp.value = JSON.stringify([].map.call(vg.querySelectorAll('figure'), function (f) { return f.dataset.f; })); marquerModifie(); }
      function fig(f) { var x = el('figure', { 'data-f': f }, '<img src="../' + esc(f) + '" alt=""><button type="button" class="lien retirer-img">Retirer</button>'); vg.appendChild(x); }
      vg.addEventListener('click', function (e) { if (e.target.classList.contains('retirer-img')) { e.target.closest('figure').remove(); maj(); } });
      c.querySelector('.ajouter-img').onclick = function () { choisirMedia({ type: 'image', multiple: true }, function (l) { l.forEach(function (m) { fig(m.fichier); }); maj(); }); };
    });
  }

  // ------------------------------------------------------------------ lignes répétables (colonnes, questions, agences…)
  function initRepeteurs(racine) {
    (racine || document).querySelectorAll('.repeteur').forEach(function (r) {
      if (r.dataset.pret) return; r.dataset.pret = '1';
      var tpl = r.querySelector('template'), liste = r.querySelector('.rep-liste');
      r.querySelector('.rep-ajouter').onclick = function () {
        var d = document.createElement('div'); d.innerHTML = tpl.innerHTML.replace(/__i__/g, 'n' + Date.now() + Math.floor(Math.random() * 1000));
        var ligne = d.firstElementChild; liste.appendChild(ligne); initTout(ligne); marquerModifie();
        var f = ligne.querySelector('input,textarea'); if (f && f.type !== 'hidden') f.focus();
      };
      liste.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-rep]'); if (!b) return;
        var l = b.closest('.rep-ligne');
        if (b.dataset.rep === 'haut' && l.previousElementSibling) liste.insertBefore(l, l.previousElementSibling);
        if (b.dataset.rep === 'bas' && l.nextElementSibling) liste.insertBefore(l.nextElementSibling, l);
        if (b.dataset.rep === 'suppr' && confirm('Retirer cet élément ?')) l.remove();
        marquerModifie();
      });
    });
  }

  // ------------------------------------------------------------------ prévenir la perte des modifications
  var modifie = false;
  function marquerModifie() { modifie = true; }
  document.addEventListener('input', function (e) { if (e.target.closest('form.suivi')) modifie = true; });
  document.addEventListener('submit', function () { modifie = false; });
  window.addEventListener('beforeunload', function (e) { if (modifie && document.querySelector('form.suivi')) { e.preventDefault(); e.returnValue = ''; } });

  function initTout(r) { initEditeurs(r); initChamps(r); initRepeteurs(r); }
  window.initTout = initTout;

  // copier l'adresse d'un fichier (médiathèque)
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.copier'); if (!b) return;
    var u = new URL('../' + b.dataset.url, location.href).href;
    (navigator.clipboard ? navigator.clipboard.writeText(u) : Promise.reject()).then(function () { b.textContent = 'Adresse copiée'; }, function () { prompt('Adresse du fichier :', u); });
  });
  document.addEventListener('DOMContentLoaded', function () { initTout(document); });
  if (document.readyState !== 'loading') initTout(document);
})();
