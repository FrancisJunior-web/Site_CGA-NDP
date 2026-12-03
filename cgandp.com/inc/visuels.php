<?php
/*
 * Éléments visuels communs (refonte 2026) : miniatures optimisées, icônes, fil d'Ariane, métadonnées SEO.
 * Aucune logique métier ici : uniquement de la présentation.
 */

/** Miniature optimisée (WebP ou JPEG) créée une fois puis mise en cache dans uploads/cache. Retourne l'original si GD est absent. */
function miniature(?string $src, int $w = 800): string {
  $src = (string)$src;
  if ($src === '' || preg_match('#^(https?:)?//#i', $src) || strpos($src, '..') !== false) return $src;
  try {
    $racine = dirname(__DIR__);
    $abs = $racine . '/' . ltrim($src, '/');
    if (!is_file($abs) || !function_exists('imagecreatetruecolor')) return $src;
    $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) return $src;
    $sortie = function_exists('imagewebp') ? 'webp' : 'jpg';
    $rel = 'uploads/cache/' . substr(md5($src . '|' . filemtime($abs)), 0, 14) . '-' . $w . '.' . $sortie;
    if (is_file($racine . '/' . $rel)) return $rel;
    $info = @getimagesize($abs); if (!$info) return $src;
    if ($info[0] <= $w && filesize($abs) < 160000) return $src; // déjà léger
    $im = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($abs) : ($info[2] === IMAGETYPE_WEBP ? (function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($abs) : false) : @imagecreatefromjpeg($abs));
    if (!$im) return $src;
    $sw = imagesx($im); $sh = imagesy($im); $nw = min($sw, $w); $nh = (int)round($sh * $nw / $sw);
    $dst = imagecreatetruecolor($nw, $nh);
    if ($sortie === 'webp') { imagealphablending($dst, false); imagesavealpha($dst, true); } else { imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); }
    imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $sw, $sh);
    if (!is_dir($racine . '/uploads/cache')) @mkdir($racine . '/uploads/cache', 0755, true);
    $ok = $sortie === 'webp' ? @imagewebp($dst, $racine . '/' . $rel, 82) : @imagejpeg($dst, $racine . '/' . $rel, 84);
    return $ok ? $rel : $src;
  } catch (Throwable $e) { return $src; }
}

/** Icônes SVG (trait fin, 24 px). Décoratives : masquées aux lecteurs d'écran. */
function ico(string $n, string $classe = 'ico'): string {
  static $p = [
    'check' => '<path d="M20 6 9 17l-5-5"/>',
    'check-cercle' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>',
    'fleche' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
    'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'pin' => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.800 12 21 12 21Z"/><circle cx="12" cy="9.500" r="2.500"/>',
    'whatsapp' => '<path d="M3.500 20.500 5 16a8.500 8.500 0 1 1 3.200 3.100Z"/><path d="M9 8.500c0 3.500 3 6.500 6.500 6.500l1-1.800-2-1-1 .8a4 4 0 0 1-2-2l.8-1-1-2Z"/>',
    'calendrier' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'horloge' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'doc' => '<path d="M7 3h7l5 5v13H7Z"/><path d="M14 3v5h5M10 13h6M10 17h6"/>',
    'calcul' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M12 11h2M16 11h0M8 15h2M12 15h2M8 18h0M16 15v3"/>',
    'bouclier' => '<path d="M12 3 5 6v5c0 4.500 3 8.200 7 10 4-1.800 7-5.500 7-10V6Z"/><path d="m9 12 2 2 4-4"/>',
    'balance' => '<path d="M12 4v16M7 20h10M5 8h14M5 8l-3 7a3 3 0 0 0 6 0Zm14 0-3 7a3 3 0 0 0 6 0Z"/>',
    'courbe' => '<path d="M4 4v16h16"/><path d="m7 15 4-4 3 3 5-6"/>',
    'mallette' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 13h18"/>',
    'chapeau' => '<path d="m2 9 10-5 10 5-10 5Z"/><path d="M6 11.500V16c0 1.500 3 3 6 3s6-1.500 6-3v-4.500M22 9v6"/>',
    'loupe' => '<circle cx="11" cy="11" r="6"/><path d="m20 20-4-4"/>',
    'equipe' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0M16 5a3 3 0 0 1 0 6M18 14a6 6 0 0 1 3 6"/>',
    'batiment' => '<path d="M4 21V5l8-2 8 2v16M2 21h20M9 8h2M13 8h2M9 12h2M13 12h2M9 16h2M13 16h2"/>',
    'etoile' => '<path d="m12 3 2.700 5.600 6.100.9-4.400 4.300 1 6.100L12 17l-5.400 2.900 1-6.100L3.200 9.500l6.100-.9Z"/>',
    'chevron' => '<path d="m6 9 6 6 6-6"/>',
    'gauche' => '<path d="m15 5-7 7 7 7"/>',
    'droite' => '<path d="m9 5 7 7-7 7"/>',
    'telecharger' => '<path d="M12 3v12m-5-5 5 5 5-5M4 21h16"/>',
    'facebook' => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8.500A.5.5 0 0 1 14 8Z"/>',
    'linkedin' => '<path d="M5 9v10M5 5v.01M10 19V9m0 4a4 4 0 0 1 8 0v6"/>',
    'instagram' => '<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.500"/><path d="M16.500 7.500v.01"/>',
    'youtube' => '<rect x="3" y="6" width="18" height="12" rx="4"/><path d="m10 9.500 5 2.500-5 2.500Z"/>',
    'tiktok' => '<path d="M14 4v10.500a3.500 3.500 0 1 1-3.500-3.500M14 4c0 2.500 2 4.500 5 4.500"/>',
    'lien' => '<path d="M10 14a4 4 0 0 0 5.700 0l3-3a4 4 0 0 0-5.700-5.700l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3a4 4 0 0 0 5.700 5.700l1-1"/>',
    'alerte' => '<path d="M12 4 2.500 20h19Z"/><path d="M12 10v4m0 3v.01"/>',
    'quote' => '<path d="M7 17c-2 0-3-1.500-3-3.500C4 10 6 7.500 9 7M17 17c-2 0-3-1.500-3-3.500 0-3.500 2-6 5-6.500"/>',
  ];
  $d = $p[$n] ?? $p['doc'];
  return '<svg class="' . $classe . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
}

/** Icône représentant un service, choisie selon son titre. */
function icone_service(string $titre): string {
  $t = mb_strtolower($titre, 'UTF-8');
  foreach ([['fiscal', 'bouclier'], ['comptab', 'calcul'], ['dsf', 'calcul'], ['formation', 'chapeau'], ['audit', 'loupe'], ['planification', 'courbe'],
            ['business', 'mallette'], ['création', 'mallette'], ['creation', 'mallette'], ['dao', 'mallette'], ['juridique', 'balance']] as $m)
    if (strpos($t, $m[0]) !== false) return ico($m[1]);
  return ico('doc');
}

/** Page courante (définie par preparer_page / page.php) pour le fil d'Ariane. */
function page_courante(?array $pg = null): ?array { static $c = null; if ($pg !== null) $c = $pg; return $c; }

/** Fil d'Ariane : [[libellé, url|null], ...] précédé de « Accueil ». */
function fil_ariane(array $etapes, string $base = ''): string {
  $h = '<nav class="fil" aria-label="Fil d’Ariane"><ol><li><a href="' . h($base) . 'index.php">Accueil</a></li>';
  $n = count($etapes);
  foreach ($etapes as $i => $e) {
    $h .= '<li' . ($i === $n - 1 ? ' aria-current="page"' : '') . '>' . ($e[1] && $i < $n - 1 ? '<a href="' . h($e[1]) . '">' . h($e[0]) . '</a>' : '<span>' . h($e[0]) . '</span>') . '</li>';
  }
  $liste = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url_site() . '/']];
  foreach ($etapes as $i => $e) {
    $el = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => (string)$e[0]];
    if ($e[1] && $i < $n - 1) $el['item'] = url_site() . '/' . ltrim((string)$e[1], '/');
    $liste[] = $el;
  }
  $json = json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $liste], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
  return $h . '</ol></nav><script type="application/ld+json">' . $json . '</script>';
}

/** Texte court pour la balise description : sans HTML, coupé à la fin d'un mot. */
function resume_court(string $t, int $max = 160): string {
  $t = trim((string)preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
  if (mb_strlen($t) <= $max) return $t;
  $c = mb_substr($t, 0, $max);
  $p = mb_strrpos($c, ' ');
  return rtrim($p ? mb_substr($c, 0, $p) : $c, ' ,;:.') . '…';
}

/** Répond par une vraie erreur 404, pour que les moteurs n'indexent pas les adresses inexistantes. */
function page_introuvable(): void {
  http_response_code(404);
  $base = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
  $titre = 'Page introuvable – CGA NDP';
  $description = null;
  $sansIndex = true;
  require __DIR__ . '/header.php';
  echo '<section class="page-hero"><div class="wrap"><h1>Page introuvable</h1><div class="intro"><p>L’adresse demandée n’existe pas ou n’existe plus.</p></div></div></section>'
    . '<section class="bloc"><div class="wrap etroit"><p><a class="btn btn-bleu" href="' . h($base) . 'index.php">Retour à l’accueil</a></p></div></section>';
  require __DIR__ . '/footer.php';
  exit;
}

/** Bandeau d'en-tête commun aux pages intérieures. $meta : HTML déjà échappé affiché sous le titre. */
function entete_page(string $titre, array $fil, string $intro = '', string $base = '', string $extra = '', bool $titreHtml = false): string {
  return '<section class="page-hero"><div class="wrap">' . fil_ariane($fil, $base)
    . '<h1>' . ($titreHtml ? $titre : h($titre)) . '</h1>' . ($intro !== '' ? '<div class="intro">' . $intro . '</div>' : '') . $extra . '</div></section>';
}

/** Liste des services actifs pour les menus et le pied de page. */
function services_menu(): array {
  static $l; if ($l !== null) return $l;
  try { $l = db()->query('SELECT slug, titre FROM services WHERE actif = 1 ORDER BY ordre, id')->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) { $l = []; }
  return $l;
}

/** Vrai si l'élément de menu $mp correspond à la page affichée. */
function menu_actif(array $mp): bool {
  $script = basename((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH)); if ($script === '' ) $script = 'index.php';
  $u = url_page($mp);
  if (!empty($mp['lien']) && preg_match('/^https?:/i', $mp['lien'])) return false;
  if (strpos($u, 'page.php?p=') === 0) return $script === 'page.php' && (($_GET['p'] ?? '') === $mp['slug']);
  $fichier = basename(parse_url($u, PHP_URL_PATH) ?: $u);
  $groupes = ['services.php' => ['services.php', 'service.php'], 'blog.php' => ['blog.php', 'article.php'], 'sensibilisation.php' => ['sensibilisation.php', 'evenement.php']];
  return in_array($script, $groupes[$fichier] ?? [$fichier], true);
}

/** URL absolue du site (sans barre finale). */
function url_site(): string { return rtrim((string)site('site_url'), '/'); }

/** Données structurées schema.org de l'organisation (uniquement des informations déjà publiées sur le site). */
function jsonld_organisation(): string {
  $ag = [];
  foreach (agences() as $a) {
    $tel = array_values(array_filter((array)$a['tels']));
    $ag[] = ['@type' => 'AccountingService', 'name' => (string)site('marque') . ' – ' . $a['ville'], 'address' => ['@type' => 'PostalAddress', 'streetAddress' => (string)$a['adresse'], 'addressLocality' => $a['ville'], 'addressCountry' => 'CM'],
      'telephone' => $tel[0] ?? null, 'parentOrganization' => ['@type' => 'Organization', 'name' => (string)site('marque')]];
  }
  $reseaux = array_values(array_filter((array)site('reseaux'), function ($u) { return $u && preg_match('#^https?://#i', (string)$u); }));
  $d = ['@context' => 'https://schema.org', '@type' => 'AccountingService', 'name' => (string)site('marque'), 'url' => url_site() . '/', 'logo' => url_site() . '/' . ltrim((string)(site('logo') ?: 'assets/logo-cga-ndp.jpg'), '/'),
    'email' => mail_cga(), 'description' => (string)site('description'), 'areaServed' => 'CM', 'department' => $ag, 'sameAs' => $reseaux];
  return json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
}
