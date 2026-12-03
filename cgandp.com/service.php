<?php
require __DIR__ . '/inc/bootstrap.php';
$s = null;
try { $q = db()->prepare('SELECT * FROM services WHERE slug = ? AND actif = 1'); $q->execute([(string)($_GET['s'] ?? '')]); $s = $q->fetch(PDO::FETCH_ASSOC); } catch (Throwable $e) { header('Location: services.php'); exit; }
if (!$s) page_introuvable();
$o = json_decode((string)$s['options'], true) ?: [];
$titre = (($o['titre_seo'] ?? '') ?: $s['titre'] . ' – CGA NDP'); $description = $s['resume'] ?: null;
if (!empty($s['image'])) $ogImage = url_site() . '/' . ltrim($s['image'], '/');
require __DIR__ . '/inc/header.php';
$gal = array_filter((array)($o['galerie'] ?? []), 'is_string');
$autres = array_values(array_filter(services_menu(), function ($x) use ($s) { return $x['slug'] !== $s['slug']; }));
echo entete_page($s['titre'], [['Services', 'services.php'], [$s['titre'], null]], $s['resume'] ? '<p>' . h($s['resume']) . '</p>' : '');
?>
<section class="bloc"><div class="wrap detail">
  <article class="detail-corps">
    <?php if ($s['image']): ?><figure class="img-large"><img src="<?= h(miniature($s['image'], 1200)) ?>" alt="<?= h($s['titre']) ?>" width="1200" height="675"></figure><?php endif; ?>
    <?= riche($s['contenu']) ?>
    <?php if ($gal): ?><div class="galerie"><?php foreach (array_values($gal) as $i => $f): ?><a href="<?= h($f) ?>" target="_blank" rel="noopener"><img src="<?= h(miniature($f, 640)) ?>" alt="<?= h($s['titre'] . ' – photo ' . ($i + 1)) ?>" loading="lazy"></a><?php endforeach; ?></div><?php endif; ?>
    <p class="detail-cta"><a class="btn btn-rouge" href="<?= h(($o['lien_bouton'] ?? '') ?: 'rendez-vous.php') ?>"><?= h(($o['texte_bouton'] ?? '') ?: 'Demander un rendez-vous') ?></a></p>
  </article>
  <aside class="detail-aside">
    <div class="cadre aside-carte"><span class="svc-ico"><?= icone_service((string)$s['titre']) ?></span><h2>Parlons de votre situation</h2>
      <p>Un conseiller du CGA NDP vous reçoit à Yaoundé ou à Douala.</p>
      <a class="btn btn-rouge" href="rendez-vous.php"><?= ico('calendrier') ?>Prendre rendez-vous</a>
      <ul class="aside-contacts"><?php foreach (agences() as $av => $aa): foreach (array_slice(array_values(array_filter((array)$aa['tels'])), 0, 1) as $at): ?><li><?= ico('phone') ?><span><?= h($av) ?> : <a href="<?= h(tel_href($at)) ?>"><?= h($at) ?></a></span></li><?php endforeach; endforeach; ?></ul>
    </div>
    <?php if ($autres): ?><nav class="cadre aside-liste" aria-label="Autres services"><h2>Autres services</h2><ul><?php foreach ($autres as $x): ?><li><a href="service.php?s=<?= h(rawurlencode($x['slug'])) ?>"><span class="sm-ico"><?= icone_service((string)$x['titre']) ?></span><?= h($x['titre']) ?></a></li><?php endforeach; ?></ul></nav><?php endif; ?>
  </aside>
</div></section>
<?php require __DIR__ . '/inc/footer.php'; ?>
