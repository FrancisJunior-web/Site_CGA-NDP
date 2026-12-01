<?php
$base = $base ?? '';
$description = $description ?? (string)site('description');
$estAdmin = !empty($admin_css) || strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') !== false;
$logo = (string)(site('logo') ?: 'assets/logo-cga-ndp.jpg'); $icone = (string)(site('icone') ?: 'assets/icone.jpg');
?><!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titre ?? 'CGA NDP') ?></title>
<meta name="description" content="<?= h($description) ?>">
<?php if (!empty($sansFlottant)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<link rel="icon" href="<?= h($base . $icone) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600&family=Source+Serif+4:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $base ?>assets/style.css?v=2">
<?php if ($estAdmin): ?><link rel="stylesheet" href="<?= $base ?>assets/admin.css?v=2"><?php endif; ?>
</head><body<?= $estAdmin ? ' class="admin"' : '' ?>>
<div class="barre"><div class="wrap">
  <a href="mailto:<?= h(mail_cga()) ?>"><?= h(mail_cga()) ?></a>
  <?php foreach (agences() as $hv => $ha): if (!array_filter((array)$ha['tels'])) continue; ?><span><?= h($hv) ?> : <?php foreach (array_values(array_filter((array)$ha['tels'])) as $hi => $ht): ?><?= $hi ? ' / ' : '' ?><a href="<?= h(tel_href($ht)) ?>"><?= h($ht) ?></a><?php endforeach; ?></span><?php endforeach; ?>
</div></div>
<header class="haut"><div class="wrap haut-in">
  <a href="<?= $base ?>index.php" class="logo"><img src="<?= h($base . $logo) ?>" alt="<?= h(site('logo_alt')) ?>"></a>
  <button class="burger" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
  <nav id="menu"><?php foreach (pages_liste('menu') as $mp): ?><a<?= $mp['bouton'] ? ' class="btn btn-rouge"' : '' ?> href="<?= h(lien_site(url_page($mp), $base)) ?>"><?= h($mp['titre_menu']) ?></a><?php endforeach; ?></nav>
</div></header>
