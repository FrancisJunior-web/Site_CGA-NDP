<?php
$base = $base ?? '';
$description = $description ?? (string)site('description');
$estAdmin = !empty($admin_css) || strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') !== false;
$logo = (string)(site('logo') ?: 'assets/logo-cga-ndp.jpg'); $icone = (string)(site('icone') ?: 'assets/icone.jpg');
$titre = $titre ?? 'CGA NDP';
$cleCanon = array_intersect_key($_GET, ['p' => 1, 's' => 1, 'id' => 1]);
$canon = url_site() . '/' . ltrim((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/') . ($cleCanon ? '?' . http_build_query($cleCanon) : '');
$canon = preg_replace('#/index\.php$#', '/', $canon);
$ogImage = !empty($ogImage) ? $ogImage : url_site() . '/' . ltrim($logo, '/');
$estAccueil = basename((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH)) === 'index.php' || (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) === '/';
$menu = pages_liste('menu'); $svcMenu = services_menu();
?><!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.className+=' js'</script>
<title><?= h($titre) ?></title>
<meta name="description" content="<?= h($description) ?>">
<meta name="theme-color" content="#102544">
<?php if (!empty($sansFlottant) || !empty($sansIndex) || $estAdmin): ?><meta name="robots" content="noindex, nofollow"><?php else: ?>
<link rel="canonical" href="<?= h($canon) ?>">
<meta property="og:type" content="website"><meta property="og:locale" content="fr_FR"><meta property="og:site_name" content="<?= h(site('marque')) ?>">
<meta property="og:title" content="<?= h($titre) ?>"><meta property="og:description" content="<?= h($description) ?>"><meta property="og:url" content="<?= h($canon) ?>"><meta property="og:image" content="<?= h($ogImage) ?>">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?= h($titre) ?>"><meta name="twitter:description" content="<?= h($description) ?>"><meta name="twitter:image" content="<?= h($ogImage) ?>">
<?php endif; ?>
<link rel="icon" href="<?= h($base . $icone) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $base ?>assets/style.css?v=<?= (int)@filemtime(dirname(__DIR__) . '/assets/style.css') ?>">
<?php if ($estAdmin): ?><link rel="stylesheet" href="<?= $base ?>assets/admin.css?v=2"><?php endif; ?>
<?php if (!$estAdmin && $estAccueil): ?><script type="application/ld+json"><?= jsonld_organisation() ?></script><?php endif; ?>
<script src="<?= $base ?>assets/site.js?v=<?= (int)@filemtime(dirname(__DIR__) . '/assets/site.js') ?>" defer></script>
</head><body<?= $estAdmin ? ' class="admin"' : '' ?>>
<a class="saut" href="#contenu">Aller au contenu</a>
<div class="barre"><div class="wrap">
  <a class="barre-mail" href="mailto:<?= h(mail_cga()) ?>"><?= ico('mail') ?><?= h(mail_cga()) ?></a>
  <?php foreach (agences() as $hv => $ha): if (!array_filter((array)$ha['tels'])) continue; ?><span class="barre-tel"><?= ico('phone') ?><?= h($hv) ?> : <?php foreach (array_values(array_filter((array)$ha['tels'])) as $hi => $ht): ?><?= $hi ? ' / ' : '' ?><a href="<?= h(tel_href($ht)) ?>"><?= h($ht) ?></a><?php endforeach; ?></span><?php endforeach; ?>
</div></div>
<header class="haut" id="haut"><div class="wrap haut-in">
  <a href="<?= $base ?>index.php" class="logo"><img src="<?= h($base . $logo) ?>" alt="<?= h(site('logo_alt')) ?>" width="180" height="58"></a>
  <button class="burger" type="button" aria-expanded="false" aria-controls="menu" aria-label="Ouvrir le menu"><span class="burger-barres" aria-hidden="true"><i></i><i></i><i></i></span><span class="burger-txt">Menu</span></button>
  <nav id="menu" aria-label="Navigation principale"><ul class="nav-liste">
<?php foreach ($menu as $mp):
  $u = lien_site(url_page($mp), $base); $act = menu_actif($mp);
  if ($mp['bouton']): ?>
    <li class="nav-cta"><a class="btn btn-rouge" href="<?= h($u) ?>"><?= h($mp['titre_menu']) ?></a></li>
<?php elseif (url_page($mp) === 'services.php' && $svcMenu): ?>
    <li class="nav-item a-sous<?= $act ? ' est-actif' : '' ?>"><a class="nav-lien" href="<?= h($u) ?>"<?= $act ? ' aria-current="page"' : '' ?>><?= h($mp['titre_menu']) ?></a><button type="button" class="sous-bouton" aria-expanded="false" aria-label="Afficher les services"><?= ico('chevron') ?></button>
      <ul class="sous-menu">
        <?php foreach ($svcMenu as $sv): ?><li><a href="<?= h($base) ?>service.php?s=<?= h(rawurlencode($sv['slug'])) ?>"><span class="sm-ico"><?= icone_service($sv['titre']) ?></span><span><?= h($sv['titre']) ?></span></a></li><?php endforeach; ?>
        <li class="sm-tous"><a href="<?= h($u) ?>">Tous nos services <?= ico('fleche') ?></a></li>
      </ul></li>
<?php else: ?>
    <li class="nav-item<?= $act ? ' est-actif' : '' ?>"><a class="nav-lien" href="<?= h($u) ?>"<?= $act ? ' aria-current="page"' : '' ?>><?= h($mp['titre_menu']) ?></a></li>
<?php endif; endforeach; ?>
  </ul></nav>
</div></header>
<main id="contenu">
