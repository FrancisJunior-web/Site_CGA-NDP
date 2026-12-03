<?php
/*
 * Pages et blocs : chaque page du site est une suite de blocs modifiables depuis l'administration.
 * Types : entete, hero, texte, colonnes, bandeau, chiffres, faq, appel, galerie, module.
 * Les « modules » affichent une partie dynamique (simulateur, services, actualités, formulaires…).
 */

const TYPES_BLOCS = [
  'entete' => 'Titre de page et introduction',
  'texte' => 'Texte libre (images, vidéos, tableaux)',
  'colonnes' => 'Colonnes ou cartes',
  'hero' => 'Grand bandeau d’ouverture',
  'bandeau' => 'Bandeau de points forts',
  'chiffres' => 'Chiffres clés',
  'faq' => 'Questions fréquentes',
  'galerie' => 'Galerie d’images',
  'appel' => 'Appel à l’action',
  'module' => 'Élément automatique du site',
];
const MODULES = [
  'simulateur' => 'Simulateur IGS et droit de licence',
  'services' => 'Liste des services',
  'encadrement' => 'Qui pilote le CGA NDP (direction et experts)',
  'equipe' => 'Équipe dirigeante',
  'agences' => 'Nos agences (coordonnées)',
  'ressource' => 'Formulaire du document offert',
  'actualites' => 'Dernières actualités (aperçu)',
  'temoignages' => 'Derniers témoignages (aperçu)',
  'echeances' => 'Prochaines échéances (aperçu)',
  'sensibilisation' => 'Séminaires et actions (aperçu)',
  'liste_articles' => 'Toutes les actualités',
  'liste_temoignages' => 'Tous les témoignages',
  'liste_echeances' => 'Calendrier complet des échéances',
  'liste_evenements' => 'Tous les séminaires et actions',
  'formulaire_rdv' => 'Formulaire de demande de rendez-vous',
];
const FONDS = ['blanc' => 'Blanc', 'gris' => 'Gris clair', 'nuit' => 'Bleu nuit'];

// ------------------------------------------------------------------ pages et menu
function page_par_slug(string $slug): ?array {
  try { $q = db()->prepare('SELECT * FROM pages WHERE slug = ?'); $q->execute([$slug]); $p = $q->fetch(PDO::FETCH_ASSOC); return $p ?: null; }
  catch (Throwable $e) { return null; }
}
function url_page(array $p): string {
  if (!empty($p['lien'])) return $p['lien'];
  if (!empty($p['fichier'])) return $p['fichier'];
  return 'page.php?p=' . rawurlencode($p['slug']);
}
function pages_liste(string $ou): array {
  static $toutes;
  if ($toutes === null) { try { $toutes = db()->query('SELECT * FROM pages WHERE actif = 1 ORDER BY ordre, id')->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) { $toutes = []; } }
  return array_values(array_filter($toutes, function ($p) use ($ou) { return !empty($p[$ou]); }));
}
/** Adresse d'un lien saisi dans l'administration, utilisable depuis l'administration (../) ou le site. */
function lien_site(string $u, string $base = ''): string {
  $u = trim($u);
  if ($u === '' || $u[0] === '#' || preg_match('/^[a-z][a-z0-9+.\-]*:/i', $u) || $u[0] === '/') return $u;
  return $base . $u;
}

// ------------------------------------------------------------------ rendu
function blocs_de_page(int $pageId, bool $tous = false): array {
  $q = db()->prepare('SELECT * FROM blocs WHERE page_id = ?' . ($tous ? '' : ' AND actif = 1') . ' ORDER BY ordre, id');
  $q->execute([$pageId]);
  return $q->fetchAll(PDO::FETCH_ASSOC);
}
function options_bloc(array $b): array { $o = json_decode((string)($b['options'] ?? ''), true); return is_array($o) ? $o : []; }

function afficher_blocs(int $pageId, array $ctx = []): string {
  $out = '';
  try { foreach (blocs_de_page($pageId) as $b) $out .= afficher_bloc($b, $ctx); }
  catch (Throwable $e) { $out .= '<section class="bloc"><div class="wrap"><p>Le contenu est momentanément indisponible. Merci de réessayer dans quelques instants.</p></div></section>'; }
  return $out;
}

function riche(?string $html): string { return $html ? '<div class="riche">' . jetons($html) . '</div>' : ''; }
function txt(?string $s): string { return jetons(h($s)); }

function section_ouvrir(array $b, array $o, string $classe = 'bloc'): string {
  $cl = [$classe];
  if (($b['fond'] ?? '') === 'gris') $cl[] = 'gris';
  if (($b['fond'] ?? '') === 'nuit') $cl[] = 'encadre';
  if (!empty($o['serre'])) $cl[] = 'sans-haut';
  $id = !empty($b['ancre']) ? ' id="' . h($b['ancre']) . '"' : '';
  return '<section' . $id . ' class="' . h(implode(' ', $cl)) . '"><div class="wrap' . (!empty($o['etroit']) ? ' etroit' : '') . '">';
}
function titre_bloc(array $b, array $o, string $niveau = 'h2'): string {
  if (trim((string)($b['titre'] ?? '')) === '') return '';
  if (!empty($o['titre_petit'])) return '<h3 class="sous">' . txt($b['titre']) . '</h3>';
  return "<$niveau>" . txt($b['titre']) . "</$niveau>";
}

function afficher_bloc(array $b, array $ctx = []): string {
  $o = options_bloc($b); $base = $ctx['base'] ?? '';
  switch ($b['type']) {
    case 'entete':
      if (trim((string)($b['titre'] ?? '')) === '') return section_ouvrir($b, $o, 'bloc entete') . ($b['contenu'] ? '<div class="intro">' . riche($b['contenu']) . '</div>' : '') . '</div></section>';
      $pgc = page_courante();
      $fil = (($pgc['slug'] ?? '') === 'accueil') ? [] : [[(string)($pgc['titre_menu'] ?? strip_tags((string)$b['titre'])), null]];
      return entete_page(txt($b['titre']), $fil, $b['contenu'] ? riche($b['contenu']) : '', $base, '', true);

    case 'texte':
      return section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . '</div></section>';

    case 'hero':
      $btns = '';
      foreach ([1, 2] as $i) if (!empty($o['bouton' . $i])) $btns .= ($btns ? ' ' : '') . '<a class="btn ' . ($i === 1 ? 'btn-rouge' : 'btn-clair') . '" href="' . h(lien_site((string)($o['lien' . $i] ?? '#'), $base)) . '">' . txt($o['bouton' . $i]) . '</a>';
      $badge = (!empty($o['gros']) || !empty($o['petit'])) ? '<div class="hero-badge"><b>' . txt($o['gros'] ?? '') . '</b><small>' . txt($o['petit'] ?? '') . '</small></div>' : '';
      // visuel : image choisie dans l'administration, sinon la photo institutionnelle CGA NDP fournie avec le thème
      $photo = !empty($o['image']) ? (string)$o['image'] : (is_file(dirname(__DIR__) . '/assets/img/hero-cga.jpg') ? 'assets/img/hero-cga.jpg' : '');
      $droite = '';
      if ($photo !== '') $droite = '<div class="hero-visuel"><div class="hero-cadre"><img src="' . h($base . ($photo === 'assets/img/hero-cga.jpg' ? $photo : miniature($photo, 1100))) . '" alt="' . h($o['image_alt'] ?? ($photo === 'assets/img/hero-cga.jpg' ? 'Conseiller du CGA NDP recevant une cheffe d’entreprise' : '')) . '" width="1100" height="720" fetchpriority="high"></div>' . $badge . '</div>';
      elseif ($badge !== '') $droite = '<div class="hero-visuel hero-sans-photo">' . $badge . '</div>';
      $id = !empty($b['ancre']) ? ' id="' . h($b['ancre']) . '"' : '';
      $titreHero = preg_replace('/(\d[\d\s]*\s?%)/u', '<span class="hl">$1</span>', txt($b['titre']));
      return '<section' . $id . ' class="hero"><div class="wrap hero-in' . ($droite ? '' : ' hero-seul') . '"><div class="hero-texte"><p class="surtitre">Centre de gestion agréé MINFI</p><h1>' . $titreHero . '</h1>' . jetons((string)$b['contenu'])
        . ($btns ? '<div class="btns">' . $btns . '</div>' : '') . '</div>' . $droite . '</div></section>';

    case 'bandeau':
      $li = '';
      foreach ((array)($o['elements'] ?? []) as $x) if (($x['titre'] ?? '') !== '' || ($x['texte'] ?? '') !== '') $li .= '<li>' . ico('check-cercle', 'ico ico-or') . '<span><b>' . txt($x['titre'] ?? '') . '</b>' . txt($x['texte'] ?? '') . '</span></li>';
      return $li ? '<div class="bandeau"' . (!empty($b['ancre']) ? ' id="' . h($b['ancre']) . '"' : '') . '><div class="wrap"><ul class="confiance">' . $li . '</ul></div></div>' : '';

    case 'chiffres':
      $el = array_filter((array)($o['elements'] ?? []), function ($x) { return trim((string)($x['nombre'] ?? '')) !== ''; });
      if (!$el) return '';
      $h = '<section class="chiffres"' . (!empty($b['ancre']) ? ' id="' . h($b['ancre']) . '"' : '') . '><div class="wrap chiffres-in">';
      foreach ($el as $x) {
        $n = trim((string)$x['nombre']);
        // « Plus de 200 » : le mot reste affiché, seul le nombre s'anime (site.js)
        if (preg_match('/^(\D*?)(\d+)(\D*)$/u', $n, $m)) $nb = ($m[1] !== '' ? '<small>' . h(trim($m[1])) . '</small> ' : '') . '<span class="compteur" data-n="' . (int)$m[2] . '">' . h($m[2]) . '</span>' . h($m[3]);
        else $nb = h($n);
        $h .= '<div class="chiffre"><strong>' . $nb . '</strong><span>' . txt($x['libelle'] ?? '') . '</span></div>';
      }
      return $h . '</div></section>';

    case 'colonnes':
      $cols = array_values(array_filter((array)($o['colonnes'] ?? []), function ($c) { return ($c['titre'] ?? '') !== '' || ($c['contenu'] ?? '') !== '' || ($c['gros'] ?? '') !== ''; }));
      $style = $o['style'] ?? 'cadre'; $ht = !empty($o['titre_petit']) ? 'h4' : 'h3';
      $g = '';
      foreach ($cols as $c) {
        $cl = $style === 'abat' ? 'abat' : ($style === 'cadre' ? 'cadre offre' : 'colonne');
        $g .= '<div class="' . $cl . '">';
        if (!empty($c['image'])) $g .= '<img class="col-img" src="' . h($base . $c['image']) . '" alt="' . txt($c['titre'] ?? '') . '" loading="lazy">';
        if (($c['gros'] ?? '') !== '') $g .= '<strong>' . txt($c['gros']) . '</strong>';
        if (($c['titre'] ?? '') !== '') $g .= "<$ht>" . txt($c['titre']) . "</$ht>";
        if (($c['contenu'] ?? '') !== '') $g .= '<div class="riche">' . jetons((string)$c['contenu']) . '</div>';
        if (($c['etiquette'] ?? '') !== '') $g .= '<p class="etiq' . (($c['etiquette_style'] ?? '') === 'bleu' ? ' etiq-b' : '') . '">' . txt($c['etiquette']) . '</p>';
        $g .= '</div>';
      }
      $grille = count($cols) === 1 ? 'une' : (count($cols) % 3 === 0 ? 'deux trois' : 'deux');
      return section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . ($g ? '<div class="' . $grille . '">' . $g . '</div>' : '') . riche($o['apres'] ?? '') . '</div></section>';

    case 'faq':
      $d = '';
      foreach ((array)($o['elements'] ?? []) as $x) if (($x['question'] ?? '') !== '') $d .= '<details><summary><span>' . txt($x['question']) . '</span><i class="faq-plus" aria-hidden="true"></i></summary><div class="faq-rep"><div class="riche">' . jetons((string)($x['reponse'] ?? '')) . '</div></div></details>';
      return $d ? section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . $d . '</div></section>' : '';

    case 'appel':
      return '<section class="appel"' . (!empty($b['ancre']) ? ' id="' . h($b['ancre']) . '"' : '') . '><div class="wrap">' . titre_bloc($b, $o) . jetons((string)$b['contenu'])
        . (!empty($o['bouton']) ? '<a class="btn btn-rouge" href="' . h(lien_site((string)($o['lien'] ?? 'rendez-vous.php'), $base)) . '">' . txt($o['bouton']) . '</a>' : '') . '</div></section>';

    case 'galerie':
      $im = '';
      $no = 0;
      foreach ((array)($o['images'] ?? []) as $f) if (is_string($f) && $f !== '') $im .= '<a href="' . h($base . $f) . '" target="_blank" rel="noopener"><img src="' . h($base . $f) . '" alt="' . txt((trim((string)($b['titre'] ?? '')) ?: 'Galerie CGA NDP') . ' – photo ' . (++$no)) . '" loading="lazy"></a>';
      return $im ? section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . '<div class="galerie">' . $im . '</div></div></section>' : '';

    case 'module':
      return afficher_module($b, $o, $ctx);
  }
  return '';
}

// ------------------------------------------------------------------ modules
function afficher_module(array $b, array $o, array $ctx): string {
  $m = $o['module'] ?? ''; $base = $ctx['base'] ?? '';
  $voir = function (string $url, string $defaut) use ($o, $base) { return '<p><a href="' . h($base . $url) . '">' . txt(($o['lien_texte'] ?? '') !== '' ? $o['lien_texte'] : $defaut) . '</a></p>'; };
  $lim = max(1, (int)($o['limite'] ?? 3));
  try {
    switch ($m) {
      case 'simulateur': return simulateur_html($b, $o, $base);

      case 'services':
        $s = db()->query('SELECT slug, titre, resume, image FROM services WHERE actif = 1 ORDER BY ordre, id')->fetchAll(PDO::FETCH_ASSOC);
        if (!$s) return '';
        $h = '';
        foreach ($s as $x) $h .= '<a class="svc' . ($x['image'] ? ' svc-avec-img' : '') . '" href="' . h($base . 'service.php?s=' . rawurlencode($x['slug'])) . '">'
          . ($x['image'] ? '<span class="svc-media"><img src="' . h($base . miniature($x['image'], 720)) . '" alt="" loading="lazy" width="720" height="405"></span>' : '')
          . '<span class="svc-ico">' . icone_service((string)$x['titre']) . '</span><b>' . h($x['titre']) . '</b><span class="svc-txt">' . h($x['resume']) . '</span><span class="svc-cta">En savoir plus ' . ico('fleche') . '</span></a>';
        return section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . '<div class="liste">' . $h . '</div></div></section>';

      case 'encadrement':
        $c = '';
        foreach ((array)site('encadrement') as $x) {
          if (($x['titre'] ?? '') === '' && ($x['nom'] ?? '') === '') continue;
          // photo réelle uniquement : celle du dirigeant (équipe) ou une photo déjà fournie au nom de la personne ; sinon monogramme
          $nomBrut = trim(strip_tags(jetons((string)($x['nom'] ?? ''))));
          $estDirection = (bool)preg_match('/direction|pr[ée]sident/iu', (string)($x['titre'] ?? '') . ' ' . (string)($x['texte'] ?? ''));
          $src = $nomBrut !== '' ? photo_membre(['nom' => $nomBrut, 'photo' => '']) : null;
          if (!$src && $estDirection) { try { $pm = db()->query("SELECT nom, photo FROM equipe WHERE actif = 1 AND role LIKE 'Président%' ORDER BY ordre, id LIMIT 1")->fetch(PDO::FETCH_ASSOC); $src = $pm ? photo_membre($pm) : null; } catch (Throwable $e) { $src = null; } }
          $ini = implode('', array_map(function ($w) { return mb_substr($w, 0, 1); }, array_slice(array_values(array_filter(explode(' ', $nomBrut))), 0, 2)));
          $c .= '<article class="cadre profil">' . ($src ? '<img class="profil-photo" src="' . h($base . miniature($src, 320)) . '" alt="' . h($nomBrut) . '" loading="lazy" width="96" height="96">' : '<div class="profil-ini" aria-hidden="true">' . h(mb_strtoupper($ini)) . '</div>')
            . '<h3>' . txt($x['titre'] ?? '') . '</h3>' . (($x['nom'] ?? '') !== '' ? '<p class="expert">' . txt($x['nom']) . '</p>' : '')
            . (($x['texte'] ?? '') !== '' ? '<p>' . txt($x['texte']) . '</p>' : '')
            . ((($x['ref1'] ?? '') !== '' || ($x['ref2'] ?? '') !== '') ? '<div class="agrement">' . ico('bouclier')
              . '<div>' . (($x['ref1'] ?? '') !== '' ? '<p class="ref">' . txt($x['ref1']) . '</p>' : '') . (($x['ref2'] ?? '') !== '' ? '<p class="ref">' . txt($x['ref2']) . '</p>' : '') . '</div></div>' : '') . '</article>';
        }
        if (!$c) return '';
        $b['fond'] = $b['fond'] ?: 'nuit';
        return section_ouvrir($b, $o) . titre_bloc($b, $o) . ($b['contenu'] ? '<div class="intro">' . riche($b['contenu']) . '</div>' : '') . '<div class="deux trois">' . $c . '</div></div></section>';

      case 'equipe':
        $eq = db()->query('SELECT * FROM equipe WHERE actif = 1 ORDER BY ordre, id')->fetchAll(PDO::FETCH_ASSOC);
        if (!$eq) return '';
        $h = '';
        foreach ($eq as $mb) {
          $src = photo_membre($mb);
          $ini = implode('', array_map(function ($w) { return mb_substr($w, 0, 1); }, array_slice(explode(' ', $mb['nom']), 0, 2)));
          $h .= '<article class="membre">' . ($src ? '<img src="' . h($base . miniature($src, 480)) . '" alt="' . h($mb['nom']) . '" loading="lazy" width="120" height="120">' : '<div class="ini" aria-hidden="true">' . h(mb_strtoupper($ini)) . '</div>')
            . '<h3>' . h($mb['nom']) . '</h3><p class="role">' . h($mb['role']) . '</p><p>' . h($mb['description']) . '</p></article>';
        }
        return section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . '<div class="equipe">' . $h . '</div></div></section>';

      case 'agences':
        $ag = agences(); if (!$ag) return '';
        $h = '';
        $waNum = preg_replace('/[^0-9]/', '', (string)site('whatsapp'));
        foreach ($ag as $a) {
          $t = ''; $premier = '';
          foreach ((array)$a['tels'] as $tel) if (trim($tel) !== '') { $premier = $premier ?: $tel; $t .= '<li>' . ico('phone') . '<a href="' . h(tel_href($tel)) . '">' . h($tel) . '</a></li>'; }
          $carte = !empty($a['carte']) && iframe_autorisee((string)$a['carte']) ? '<div class="video carte"><iframe src="' . h($a['carte']) . '" title="Plan d’accès ' . h($a['ville']) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>' : '';
          $acts = ($premier ? '<a class="btn btn-bleu btn-petit" href="' . h(tel_href($premier)) . '">' . ico('phone') . 'Appeler</a>' : '')
            . ($waNum && site('whatsapp_actif') ? '<a class="btn btn-clair-b btn-petit" href="https://wa.me/' . h($waNum) . '?text=' . h(rawurlencode((string)site('whatsapp_message'))) . '" target="_blank" rel="noopener">' . ico('whatsapp') . 'WhatsApp</a>' : '')
            . '<a class="btn btn-rouge btn-petit" href="' . h($base) . 'rendez-vous.php">' . ico('calendrier') . 'Rendez-vous</a>';
          $h .= '<article class="cadre agence"><span class="agence-ico">' . ico('batiment') . '</span><h3>' . h($a['titre']) . '</h3><p class="agence-adr">' . ico('pin') . '<span>' . nl2br(h($a['adresse'])) . '</span></p>'
            . ($t ? '<ul class="agence-tels">' . $t . '</ul>' : '') . '<p class="agence-mail">' . ico('mail') . '<a href="mailto:' . h(mail_cga()) . '">' . h(mail_cga()) . '</a></p>' . $carte . '<div class="agence-actions">' . $acts . '</div></article>';
        }
        return section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . '<div class="deux' . (count($ag) % 3 === 0 ? ' trois' : '') . '">' . $h . '</div></div></section>';

      case 'ressource':
        return section_ouvrir($b, $o) . '<div class="aimant"><div class="aimant-txt"><span class="aimant-ico">' . ico('telecharger') . '</span>' . titre_bloc($b, $o) . ($b['contenu'] ? '<div class="intro">' . riche($b['contenu']) . '</div>' : '') . '</div>'
          . '<form method="post" action="' . h($base) . 'telecharger.php" class="form"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="source" value="' . h($o['source'] ?? 'accueil') . '">'
          . '<div class="piege" aria-hidden="true"><label>Ne pas remplir <input name="site" tabindex="-1" autocomplete="off"></label></div>'
          . '<label>Nom ou entreprise <input name="nom" required maxlength="160" autocomplete="name"></label>'
          . '<label>Numéro WhatsApp <input name="whatsapp" type="tel" required inputmode="tel" autocomplete="tel"></label>'
          . '<label>E-mail (facultatif) <input name="email" type="email" autocomplete="email"></label>'
          . '<button class="btn btn-rouge" type="submit">' . txt(($o['bouton'] ?? '') !== '' ? $o['bouton'] : 'Recevoir le document') . '</button></form></div></div></section>';

      case 'actualites':
        $a = db()->query('SELECT titre, slug, resume, publie_le, image FROM articles WHERE publie = 1 ORDER BY publie_le DESC, id DESC LIMIT ' . $lim)->fetchAll(PDO::FETCH_ASSOC);
        return $a ? section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . '<div class="articles">' . implode('', array_map(function ($x) use ($base) { return carte_article($x, $base); }, $a)) . '</div>' . $voir('blog.php', 'Toutes les actualités') . '</div></section>' : '';

      case 'liste_articles':
        $a = db()->query('SELECT titre, slug, resume, publie_le, image FROM articles WHERE publie = 1 ORDER BY publie_le DESC, id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
        return section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . ($a ? '<div class="articles">' . implode('', array_map(function ($x) use ($base) { return carte_article($x, $base); }, $a)) . '</div>' : '<p>Aucune actualité pour le moment. Revenez bientôt.</p>') . '</div></section>';

      case 'temoignages':
        $t = temoignages_actifs($lim);
        return $t ? section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . '<div class="temoins" data-carrousel>' . implode('', array_map('temoignage_carte', $t)) . '</div>' . $voir('temoignages.php', 'Tous les témoignages') . '</div></section>' : '';

      case 'liste_temoignages':
        $t = temoignages_actifs(100);
        return section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . ($t ? '<div class="temoins">' . implode('', array_map('temoignage_carte', $t)) . '</div>' : '<p>Les témoignages arrivent bientôt.</p>') . '</div></section>';

      case 'echeances':
        $e = array_slice(echeances_a_venir(max(7, (int)($o['jours'] ?? 45))), 0, $lim);
        return $e ? section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . '<ul class="ech">' . implode('', array_map('ech_item', $e)) . '</ul>' . $voir('echeances.php', 'Voir tout le calendrier') . '</div></section>' : '';

      case 'liste_echeances':
        $liste = echeances_a_venir(max(7, (int)($o['jours'] ?? 75)));
        $h = section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . '<p><a class="btn btn-bleu" href="' . h($base) . 'echeances-ics.php">Ajouter à mon agenda</a></p>';
        if (!$liste) return $h . '<p>Aucune échéance à venir pour le moment.</p></div></section>';
        $parMois = []; foreach ($liste as $x) $parMois[$x['date']->format('Y-m')][] = $x;
        $h .= '<div class="filtres" role="group" aria-label="Filtrer par catégorie"><button type="button" class="filtre actif" data-cat="">Toutes</button>';
        foreach (CATEGORIES_ECH as $c) $h .= '<button type="button" class="filtre" data-cat="' . h($c) . '">' . h($c) . '</button>';
        $h .= '</div>';
        foreach ($parMois as $items) { $d0 = $items[0]['date']; $h .= '<div class="mois-bloc"><h2 class="mois-titre">' . h(MOIS[(int)$d0->format('n') - 1] . ' ' . $d0->format('Y')) . '</h2><ul class="ech">' . implode('', array_map('ech_item', $items)) . '</ul></div>'; }
        $h .= "<script>document.querySelectorAll('.filtre').forEach(function(b){b.addEventListener('click',function(){document.querySelectorAll('.filtre').forEach(function(x){x.classList.remove('actif')});b.classList.add('actif');var c=b.dataset.cat;document.querySelectorAll('.ech li').forEach(function(li){li.hidden=!!(c&&li.dataset.cat!==c)});document.querySelectorAll('.mois-bloc').forEach(function(m){m.hidden=!m.querySelector('li:not([hidden])')})})});</script>";
        return $h . '</div></section>';

      case 'sensibilisation':
        $av = evenements('avenir', $lim); $pa = evenements('passes', $lim);
        if (!$av && !$pa) return '';
        return section_ouvrir($b, $o) . titre_bloc($b, $o) . ($b['contenu'] ? '<div class="intro">' . riche($b['contenu']) . '</div>' : '') . bilan_html(bilan_terrain())
          . ($av ? '<h3 class="evts-titre"><span class="pastille pastille-or">À venir</span>Prochains séminaires</h3><div class="evts">' . implode('', array_map('evt_carte', $av)) . '</div>' : '')
          . ($pa ? '<h3 class="evts-titre"><span class="pastille">Terminé</span>Dernières actions sur le terrain</h3><div class="evts">' . implode('', array_map('evt_carte', $pa)) . '</div>' : '')
          . $voir('sensibilisation.php', 'Voir toutes nos actions') . '</div></section>';

      case 'liste_evenements':
        $av = evenements('avenir', 30); $pa = evenements('passes', 60);
        return section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . bilan_html(bilan_terrain())
          . '<h2 class="evts-titre"><span class="pastille pastille-or">À venir</span>Prochains séminaires</h2>' . ($av ? '<div class="evts">' . implode('', array_map('evt_carte', $av)) . '</div>' : '<p>Aucun séminaire annoncé pour le moment. Revenez bientôt.</p>')
          . '<h2 class="evts-titre"><span class="pastille">Terminé</span>Nos actions sur le terrain</h2>' . ($pa ? '<div class="evts">' . implode('', array_map('evt_carte', $pa)) . '</div>' : '<p>Les actions déjà menées apparaîtront ici.</p>') . '</div></section>';

      case 'formulaire_rdv':
        return section_ouvrir($b, $o) . titre_bloc($b, $o) . riche($b['contenu']) . '<div class="rdv-grille"><div class="cadre rdv-form">' . formulaire_rdv_html($ctx['rdv'] ?? [], $base) . '</div>' . rdv_aside($base) . '</div></div></section>';
    }
  } catch (Throwable $e) { return ''; }
  return '';
}

function carte_article(array $a, string $base = ''): string {
  return '<a class="art' . (!empty($a['image']) ? ' art-img' : '') . '" href="' . h($base . 'article.php?s=' . $a['slug']) . '">' . (!empty($a['image']) ? '<span class="art-media"><img src="' . h($base . miniature($a['image'], 720)) . '" alt="" loading="lazy" width="720" height="405"></span>' : '')
    . '<span class="art-corps"><time datetime="' . h(substr($a['publie_le'] ?? '', 0, 10)) . '">' . h(date_fr($a['publie_le'])) . '</time><b>' . h($a['titre']) . '</b><span class="art-resume">' . h($a['resume']) . '</span><span class="svc-cta">Lire la suite ' . ico('fleche') . '</span></span></a>';
}

function photo_membre(array $m): ?string {
  if (!empty($m['photo'])) return 'uploads/equipe/' . $m['photo'];
  $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(strtr(mb_strtolower($m['nom'], 'UTF-8'), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c']))), '-');
  return is_file(__DIR__ . '/../assets/equipe/' . $s . '.jpg') ? 'assets/equipe/' . $s . '.jpg' : null;
}

/** Colonne de contacts directs à côté du formulaire de rendez-vous. */
function rdv_aside(string $base = ''): string {
  $h = '<aside class="rdv-aside" aria-label="Nous contacter directement"><h3>Nous contacter directement</h3>';
  foreach (agences() as $a) {
    $t = ''; foreach ((array)$a['tels'] as $tel) if (trim($tel) !== '') $t .= '<li>' . ico('phone') . '<a href="' . h(tel_href($tel)) . '">' . h($tel) . '</a></li>';
    $h .= '<div class="rdv-ag"><b>' . h($a['titre']) . '</b>' . (!empty($a['adresse']) ? '<p>' . ico('pin') . '<span>' . h($a['adresse']) . '</span></p>' : '') . ($t ? '<ul>' . $t . '</ul>' : '') . '</div>';
  }
  $wa = preg_replace('/[^0-9]/', '', (string)site('whatsapp'));
  $h .= '<p class="rdv-mail">' . ico('mail') . '<a href="mailto:' . h(mail_cga()) . '">' . h(mail_cga()) . '</a></p>';
  if ($wa && site('whatsapp_actif')) $h .= '<a class="btn btn-clair-b btn-petit" href="https://wa.me/' . h($wa) . '?text=' . h(rawurlencode((string)site('whatsapp_message'))) . '" target="_blank" rel="noopener">' . ico('whatsapp') . 'Écrire sur WhatsApp</a>';
  return $h . '</aside>';
}

function formulaire_rdv_html(array $c, string $base = ''): string {
  $motifs = array_values(array_filter((array)site('motifs_rdv'), 'strlen')) ?: ['Autre demande'];
  $v = ($c['v'] ?? []) + ['nom' => '', 'entreprise' => '', 'telephone' => '', 'email' => '', 'agence' => array_key_first(agences()) ?? '', 'motif' => $motifs[0], 'date_souhaitee' => '', 'message' => ''];
  $h = '';
  if (!empty($c['err'])) { $h .= '<div class="erreur" role="alert">'; foreach ($c['err'] as $e) $h .= '<p>' . h($e) . '</p>'; $h .= '</div>'; }
  $h .= '<form method="post" action="' . h($base) . 'rendez-vous.php" class="form"><input type="hidden" name="csrf" value="' . h(csrf()) . '">'
    . '<div class="piege" aria-hidden="true"><label>Ne pas remplir <input name="site" tabindex="-1" autocomplete="off"></label></div>'
    . '<label>Nom et prénom <input name="nom" value="' . h($v['nom']) . '" required autocomplete="name"></label>'
    . '<label>Entreprise <input name="entreprise" value="' . h($v['entreprise']) . '" autocomplete="organization"></label>'
    . '<label>Téléphone <input name="telephone" type="tel" value="' . h($v['telephone']) . '" required autocomplete="tel"></label>'
    . '<label>E-mail (facultatif) <input name="email" type="email" value="' . h($v['email']) . '" autocomplete="email"></label><label>Agence <select name="agence">';
  foreach (array_keys(agences()) as $a) $h .= '<option' . ($v['agence'] === $a ? ' selected' : '') . '>' . h($a) . '</option>';
  $h .= '</select></label><label>Motif <select name="motif">';
  foreach ($motifs as $m) $h .= '<option' . ($v['motif'] === $m ? ' selected' : '') . '>' . h($m) . '</option>';
  return $h . '</select></label><label>Date souhaitée <input name="date_souhaitee" type="date" min="' . date('Y-m-d') . '" value="' . h($v['date_souhaitee']) . '"></label>'
    . '<label>Message (facultatif) <textarea name="message" rows="4" maxlength="1000">' . h($v['message']) . '</textarea></label>'
    . '<button class="btn btn-rouge" type="submit">Envoyer ma demande</button></form>';
}

// ------------------------------------------------------------------ simulateur
/** Paramètres transmis au calcul côté navigateur (assets/simulateur.js). */
function simulateur_params(array $s): array {
  $lib = []; foreach ($s['libelles'] as $k => $v) $lib[$k] = html_court((string)$v);
  return [
    'bareme' => array_map(function ($l) { return [(float)$l[0], (float)$l[1]]; }, $s['bareme']),
    'activites' => array_map(function ($a) { return ['libelle' => (string)$a['libelle'], 'plafond' => (float)$a['plafond']]; }, $s['activites']),
    'abat' => (float)$s['abattement'] / 100,
    'licence' => (int)$s['licence_actif'], 'licA' => (float)$s['licence_alcool'], 'licN' => (float)$s['licence_non_alcool'],
    'regle' => $s['licence_regle'] === 'cumul' ? 'cumul' : 'plus_eleve', 'licAbattue' => (int)$s['licence_abattue'],
    'repr' => (int)$s['classes_representation'], 'lib' => $lib,
  ];
}
function simulateur_jetons(string $t, array $s): string {
  $pct = rtrim(rtrim(number_format((float)$s['abattement'], 2, ',', ''), '0'), ',');
  return strtr($t, ['{nb_classes}' => count($s['bareme']), '{abattement}' => $pct, '{licence_alcool}' => h((string)$s['licence_alcool']), '{licence_non_alcool}' => h((string)$s['licence_non_alcool']),
    '{classes_representation}' => (int)$s['classes_representation'], '{cotisation}' => cotisation_min()]);
}
function simulateur_html(array $b, array $o, string $base = ''): string {
  $s = reglage('simulateur'); $L = $s['libelles'];
  $b['fond'] = $b['fond'] ?: 'gris';
  $champ = function (string $cls, string $lib) { return '<label class="sim-champ"><span class="sim-lib">' . h($lib) . '</span><span class="sim-saisie"><input class="' . $cls . '" type="number" min="0" step="1" inputmode="numeric" placeholder="0"><span class="sim-unite" aria-hidden="true">FCFA</span></span><span class="sim-aide" aria-live="polite"></span></label>'; };
  $h = section_ouvrir($b, $o) . '<h2>' . h($s['titre']) . '</h2><div class="cadre simulateur" data-params="' . h(json_encode(simulateur_params($s), JSON_UNESCAPED_UNICODE)) . '"><div class="sim-grille"><div class="sim-champs">'
    . '<label class="sim-champ"><span class="sim-lib">' . h($L['activite']) . '</span><select class="sim-a">';
  foreach ($s['activites'] as $i => $a) $h .= '<option value="' . $i . '">' . h($a['libelle']) . '</option>';
  $h .= '</select></label>';
  if ($s['licence_actif']) $h .= $champ('sim-alc', $L['ca_alcool']) . $champ('sim-non', $L['ca_non_alcool']);
  $h .= $champ('sim-aut', $L['ca_autres']) . '</div><div class="sim-sortie"><p class="sim-badge">' . ico('calcul') . 'Estimation indicative</p>'
    . '<div class="resultat sim-r" aria-live="polite">' . html_court($L['attente']) . '</div>';
  if ($s['cotisation_afficher']) $h .= '<p class="cotis">' . simulateur_jetons(html_court($L['cotisation']), $s) . '</p>';
  $h .= '</div></div><div class="riche sim-note">' . simulateur_jetons((string)$s['note'], $s) . '</div></div></div>';
  return $h . '<script src="' . h($base) . 'assets/simulateur.js?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/simulateur.js') . '" defer></script></section>';
}

/** Prépare une page : renvoie la page (ou null) et fixe titre et description pour l'en-tête. */
function preparer_page(string $slug, string $titreDefaut, &$titre, &$description): ?array {
  $pg = page_par_slug($slug);
  if ($pg && !$pg['actif'] && $slug !== 'accueil') { header('Location: index.php'); exit; }
  if ($pg) page_courante($pg);
  $titre = ($pg['titre_seo'] ?? '') ?: (($pg['titre_menu'] ?? '') ? $pg['titre_menu'] . ' – CGA NDP' : $titreDefaut);
  $description = ($pg['description'] ?? '') ?: null;
  return $pg;
}
