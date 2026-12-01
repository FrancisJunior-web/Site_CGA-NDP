<?php
require __DIR__ . '/../inc/admin.php';
require __DIR__ . '/../inc/medias.php';
exiger_admin();
$trop = $_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;

// ---------- API utilisée par le sélecteur de médias (éditeur, champs image) ----------
if (isset($_GET['api'])) {
  header('Content-Type: application/json; charset=utf-8');
  if ($_GET['api'] === 'liste') {
    $t = $_GET['type'] ?? 'tout';
    $sql = 'SELECT id, fichier, type, nom, alt, taille, largeur, hauteur FROM medias' . (in_array($t, ['image', 'video', 'document'], true) ? ' WHERE type = ?' : '') . ' ORDER BY id DESC LIMIT 1000';
    $q = db()->prepare($sql); $q->execute(in_array($t, ['image', 'video', 'document'], true) ? [$t] : []);
    echo json_encode(['ok' => true, 'medias' => $q->fetchAll(PDO::FETCH_ASSOC), 'limite' => taille_lisible(limite_envoi())]); exit;
  }
  if ($_GET['api'] === 'envoyer') {
    if ($trop) { echo json_encode(['ok' => false, 'erreurs' => ['Fichier trop lourd pour l’hébergement (limite : ' . taille_lisible(limite_envoi()) . ').']]); exit; }
    if (!csrf_ok()) { echo json_encode(['ok' => false, 'erreurs' => ['Session expirée : rechargez la page.']]); exit; }
    [$ok, $err] = enregistrer_medias($_FILES['fichiers'] ?? []);
    echo json_encode(['ok' => (bool)$ok, 'medias' => $ok, 'erreurs' => $err]); exit;
  }
  echo json_encode(['ok' => false]); exit;
}

// ---------- page de la médiathèque ----------
$msg = ''; $err = $trop ? 'Envoi refusé : le total dépasse la limite de l’hébergement (' . taille_lisible(limite_envoi()) . ').' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$trop) {
  if (!csrf_ok()) $err = 'La session a expiré. Rechargez la page et réessayez.';
  elseif (isset($_POST['envoyer'])) {
    [$ok, $e] = enregistrer_medias($_FILES['fichiers'] ?? []);
    $msg = $ok ? count($ok) . ' fichier(s) ajouté(s) à la médiathèque.' : ''; $err = implode(' — ', $e);
    if (!$ok && !$e) $err = 'Choisissez au moins un fichier.';
  } elseif (isset($_POST['alt'])) {
    db()->prepare('UPDATE medias SET alt = ?, nom = ? WHERE id = ?')->execute([post_txt('alt'), post_txt('nom', 200), (int)$_POST['id']]); $msg = 'Description enregistrée.';
  } elseif (isset($_POST['suppr'])) {
    $q = db()->prepare('SELECT fichier FROM medias WHERE id = ?'); $q->execute([(int)$_POST['id']]); $f = $q->fetchColumn();
    if ($f) {
      $u = media_utilisations($f);
      if ($u && empty($_POST['confirme'])) $err = 'Ce fichier est encore utilisé : ' . implode(', ', $u) . '. Retirez-le de ces contenus, ou cochez « Supprimer quand même ».';
      else { @unlink(__DIR__ . '/../' . $f); db()->prepare('DELETE FROM medias WHERE id = ?')->execute([(int)$_POST['id']]); $msg = 'Fichier supprimé.'; }
    }
  }
}
$filtre = in_array($_GET['type'] ?? '', ['image', 'video', 'document'], true) ? $_GET['type'] : '';
$q = db()->prepare('SELECT * FROM medias' . ($filtre ? ' WHERE type = ?' : '') . ' ORDER BY id DESC LIMIT 1000'); $q->execute($filtre ? [$filtre] : []);
$rows = $q->fetchAll(PDO::FETCH_ASSOC);
$total = (int)db()->query('SELECT COALESCE(SUM(taille), 0) FROM medias')->fetchColumn();
admin_debut('Médiathèque', ['admin.js']);
?>
<h1>Médiathèque</h1>
<p class="intro">Images, vidéos et documents du site. Ils se réutilisent ensuite dans toutes les rubriques (pages, services, actualités).</p>
<?= messages($msg, $err) ?>
<form method="post" enctype="multipart/form-data" class="form cadre depot">
  <?= champ_csrf() ?><input type="hidden" name="envoyer" value="1">
  <label>Ajouter des fichiers <small class="aide">Images JPG, PNG, WebP, GIF · vidéos MP4, WebM, MOV · documents PDF, Word, Excel, PowerPoint. Limite de l’hébergement : <?= h(taille_lisible(limite_envoi())) ?> par envoi. Les grandes photos sont réduites automatiquement à 1 920 pixels de large.</small>
    <input type="file" name="fichiers[]" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime,application/pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"></label>
  <div><button class="btn btn-bleu" type="submit">Envoyer</button></div>
  <p class="note">Pour une vidéo longue, publiez-la plutôt sur YouTube ou Facebook puis insérez son lien dans le texte (bouton « Vidéo » de l’éditeur) : le site reste rapide et vous n’êtes pas limité par l’hébergement.</p>
</form>
<p class="filtres-admin">Afficher : <a href="medias.php"<?= $filtre ? '' : ' class="actif"' ?>>Tout</a><a href="?type=image"<?= $filtre === 'image' ? ' class="actif"' : '' ?>>Images</a><a href="?type=video"<?= $filtre === 'video' ? ' class="actif"' : '' ?>>Vidéos</a><a href="?type=document"<?= $filtre === 'document' ? ' class="actif"' : '' ?>>Documents</a>
  <span class="aide"><?= count($rows) ?> fichier(s) · <?= h(taille_lisible($total)) ?> au total</span></p>
<?php if (!$rows): ?><p>La médiathèque est vide.</p><?php endif; ?>
<div class="grille-medias">
<?php foreach ($rows as $m): ?>
  <div class="carte-media">
    <a href="../<?= h($m['fichier']) ?>" target="_blank" rel="noopener" class="vue">
      <?php if ($m['type'] === 'image'): ?><img src="../<?= h($m['fichier']) ?>" alt="" loading="lazy">
      <?php elseif ($m['type'] === 'video'): ?><video src="../<?= h($m['fichier']) ?>" preload="metadata" muted></video><span class="pastille">Vidéo</span>
      <?php else: ?><span class="doc"><?= h(strtoupper(pathinfo($m['fichier'], PATHINFO_EXTENSION))) ?></span><?php endif; ?>
    </a>
    <form method="post" class="form-mini"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
      <input name="nom" value="<?= h($m['nom']) ?>" maxlength="200" aria-label="Nom">
      <?php if ($m['type'] === 'image'): ?><input name="alt" value="<?= h($m['alt']) ?>" maxlength="250" placeholder="Description de l’image" aria-label="Description de l’image (texte alternatif)"><?php else: ?><input type="hidden" name="alt" value="<?= h($m['alt']) ?>"><?php endif; ?>
      <small><?= h(taille_lisible((int)$m['taille'])) ?><?= $m['largeur'] ? ' · ' . (int)$m['largeur'] . '×' . (int)$m['hauteur'] : '' ?></small>
      <div class="actions"><button class="lien" type="submit">Enregistrer</button><button type="button" class="lien copier" data-url="<?= h($m['fichier']) ?>">Copier l’adresse</button></div>
    </form>
    <form method="post" class="form-mini suppr" onsubmit="return confirm('Supprimer définitivement ce fichier ?')"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
      <label class="coche petit"><input type="checkbox" name="confirme" value="1"> Supprimer quand même s’il est utilisé</label>
      <button class="lien" name="suppr" value="1" type="submit">Supprimer</button></form>
  </div>
<?php endforeach; ?>
</div>
<?php admin_fin(); ?>
