<?php
require __DIR__ . '/../inc/admin.php';
exiger_admin();
function sur(string $s): string { return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s; }
$rows = db()->query('SELECT * FROM leads_telechargements ORDER BY id DESC LIMIT 2000')->fetchAll(PDO::FETCH_ASSOC);
if (isset($_GET['csv'])) {
  header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="documents-telecharges.csv"');
  echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w');
  fputcsv($o, ['Nom ou entreprise', 'WhatsApp', 'E-mail', 'Source', 'Date'], ';');
  foreach ($rows as $r) fputcsv($o, [sur($r['nom']), $r['whatsapp'], sur((string)$r['email']), $r['source'], $r['cree_le']], ';');
  exit;
}
$titre = 'Documents téléchargés – Administration'; $base = '../'; $sansFlottant = true;
require __DIR__ . '/../inc/header.php';
?>
<section class="bloc"><div class="wrap">
  <?php require __DIR__ . '/../inc/admin_nav.php'; ?>
  <h1>Documents téléchargés</h1>
  <p><?= count($rows) ?> personne(s) ont demandé le calendrier fiscal et la check-list.
  <?php if ($rows): ?> <a class="btn btn-bleu" href="leads.php?csv=1">Télécharger la liste (Excel)</a><?php endif; ?></p>
  <?php foreach ($rows as $r): ?>
  <div class="cadre ligne-art"><div><strong><?= h($r['nom']) ?></strong><br><small><a href="https://wa.me/<?= h(preg_replace('/[^0-9]/', '', $r['whatsapp'])) ?>"><?= h($r['whatsapp']) ?></a><?= $r['email'] ? ' · ' . h($r['email']) : '' ?> · <?= h($r['cree_le']) ?></small></div></div>
  <?php endforeach; ?>
</div></section>
<?php require __DIR__ . '/../inc/footer.php'; ?>
