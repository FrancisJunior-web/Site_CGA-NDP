<?php
require __DIR__ . '/../inc/admin.php';
exiger_admin();
$msg = ''; $err = ''; $edit = null; $dir = __DIR__ . '/../uploads/evenements';
function enregistrer_photo(array $f, int $id, string $dir): ?string {
  if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10 * 1024 * 1024) return null;
  $info = @getimagesize($f['tmp_name']); if (!$info) return null;
  $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null; if (!$ext) return null;
  if (!is_dir($dir)) @mkdir($dir, 0755, true);
  $nom = $id . '-' . bin2hex(random_bytes(6)) . '.' . $ext; $dest = $dir . '/' . $nom;
  if (function_exists('imagecreatetruecolor')) {
    $src = $ext === 'jpg' ? @imagecreatefromjpeg($f['tmp_name']) : ($ext === 'png' ? @imagecreatefrompng($f['tmp_name']) : (function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($f['tmp_name']) : false));
    if ($src) {
      if ($ext === 'jpg' && function_exists('exif_read_data')) { $ex = @exif_read_data($f['tmp_name']); $ang = [3 => 180, 6 => -90, 8 => 90][$ex['Orientation'] ?? 1] ?? 0; if ($ang) $src = imagerotate($src, $ang, 0); }
      $sw = imagesx($src); $sh = imagesy($src); $w = min($sw, 1600); $hh = (int)round($sh * $w / $sw);
      $dst = imagecreatetruecolor($w, $hh); imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $hh, $sw, $sh);
      $ok = $ext === 'jpg' ? imagejpeg($dst, $dest, 82) : ($ext === 'png' ? imagepng($dst, $dest) : imagewebp($dst, $dest, 82));
      if ($ok) return $nom;
    }
  }
  return move_uploaded_file($f['tmp_name'], $dest) ? $nom : null;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
  $id = (int)($_POST['id'] ?? 0);
  if (isset($_POST['suppr'])) {
    $q = db()->prepare('SELECT fichier FROM evenement_photos WHERE evenement_id = ?'); $q->execute([$id]);
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $f) @unlink($dir . '/' . basename($f));
    foreach (['evenement_photos', 'inscriptions'] as $t) db()->prepare("DELETE FROM $t WHERE evenement_id = ?")->execute([$id]);
    db()->prepare('DELETE FROM evenements WHERE id = ?')->execute([$id]); $msg = 'Événement supprimé.';
  } elseif (isset($_POST['suppr_photo'])) {
    $q = db()->prepare('SELECT fichier FROM evenement_photos WHERE id = ? AND evenement_id = ?'); $q->execute([(int)$_POST['photo'], $id]); $f = $q->fetchColumn();
    if ($f) { @unlink($dir . '/' . basename($f)); db()->prepare('DELETE FROM evenement_photos WHERE id = ?')->execute([(int)$_POST['photo']]); $msg = 'Photo supprimée.'; }
    $_GET['id'] = $id;
  } elseif (isset($_POST['ajout_photos'])) {
    $n = 0; $fs = $_FILES['photos'] ?? null;
    if ($fs && is_array($fs['name'])) foreach ($fs['name'] as $k => $_) {
      $f = ['tmp_name' => $fs['tmp_name'][$k], 'error' => $fs['error'][$k], 'size' => $fs['size'][$k]];
      if ($f['error'] === UPLOAD_ERR_NO_FILE) continue;
      $nom = enregistrer_photo($f, $id, $dir);
      if ($nom) { db()->prepare('INSERT INTO evenement_photos (evenement_id, fichier) VALUES (?,?)')->execute([$id, $nom]); $n++; }
    }
    if ($n) $msg = $n . ' photo(s) ajoutée(s).'; else $err = 'Aucune photo ajoutée. Utilisez des fichiers JPG, PNG ou WebP de 10 Mo maximum.';
    $_GET['id'] = $id;
  } elseif (isset($_POST['enreg'])) {
    $type = $_POST['type'] ?? ''; $titre = mb_substr(trim($_POST['titre'] ?? ''), 0, 200); $date = trim($_POST['date_evt'] ?? '');
    $lieu = mb_substr(trim($_POST['lieu'] ?? ''), 0, 200); $desc = mb_substr(trim($_POST['description'] ?? ''), 0, 600);
    $part = ($_POST['participants'] ?? '') !== '' ? max(0, (int)$_POST['participants']) : null;
    $places = ($_POST['places'] ?? '') !== '' ? max(1, (int)$_POST['places']) : null;
    $insc = isset($_POST['inscription']) ? 1 : 0; $actif = isset($_POST['actif']) ? 1 : 0;
    $e = ['id' => $id, 'type' => $type, 'titre' => $titre, 'date_evt' => $date, 'lieu' => $lieu, 'description' => $desc, 'participants' => $part, 'inscription' => $insc, 'places' => $places, 'actif' => $actif];
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if ($titre === '') $err = 'Indiquez un intitulé.';
    elseif (!in_array($type, TYPES_EVT, true)) $err = 'Choisissez un type.';
    elseif (!$d || $d->format('Y-m-d') !== $date) $err = 'Indiquez une date valide.';
    if ($err) $edit = $e;
    elseif ($id) {
      db()->prepare('UPDATE evenements SET type=?, titre=?, date_evt=?, lieu=?, description=?, participants=?, inscription=?, places=?, actif=? WHERE id=?')->execute([$type, $titre, $date, $lieu, $desc, $part, $insc, $places, $actif, $id]);
      $msg = 'Événement enregistré.'; $_GET['id'] = $id;
    } else {
      db()->prepare('INSERT INTO evenements (type, titre, date_evt, lieu, description, participants, inscription, places, actif) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$type, $titre, $date, $lieu, $desc, $part, $insc, $places, $actif]);
      $_GET['id'] = (int)db()->lastInsertId(); $msg = 'Événement créé. Vous pouvez maintenant ajouter des photos.';
    }
  }
}
if (!$edit && !empty($_GET['id'])) { $q = db()->prepare('SELECT * FROM evenements WHERE id = ?'); $q->execute([(int)$_GET['id']]); $edit = $q->fetch(PDO::FETCH_ASSOC) ?: null; }
$e = $edit ?: ['id' => 0, 'type' => TYPES_EVT[0], 'titre' => '', 'date_evt' => '', 'lieu' => '', 'description' => '', 'participants' => '', 'inscription' => 0, 'places' => '', 'actif' => 1];
$photos = [];
if ($e['id']) { $q = db()->prepare('SELECT id, fichier FROM evenement_photos WHERE evenement_id = ? ORDER BY id'); $q->execute([$e['id']]); $photos = $q->fetchAll(PDO::FETCH_ASSOC); }
$rows = db()->query('SELECT e.*, (SELECT COUNT(*) FROM evenement_photos p WHERE p.evenement_id = e.id) AS nb_photos, (SELECT COALESCE(SUM(nb), 0) FROM inscriptions i WHERE i.evenement_id = e.id) AS nb_inscrits FROM evenements e ORDER BY e.date_evt DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
$titre = 'Séminaires – Administration'; $base = '../'; $sansFlottant = true;
require __DIR__ . '/../inc/header.php';
?>
<section class="bloc"><div class="wrap">
  <?php require __DIR__ . '/../inc/admin_nav.php'; ?>
  <h1>Gérer les séminaires et descentes sur le terrain</h1>
  <?php if ($msg): ?><p class="ok"><?= h($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><div class="erreur" role="alert"><p><?= h($err) ?></p></div><?php endif; ?>
  <form method="post" class="form cadre">
    <h2><?= $e['id'] ? 'Modifier l’événement' : 'Nouvel événement' ?></h2>
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="enreg" value="1"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
    <label>Type <select name="type"><?php foreach (TYPES_EVT as $t): ?><option<?= $e['type'] === $t ? ' selected' : '' ?>><?= h($t) ?></option><?php endforeach; ?></select></label>
    <label>Intitulé <input name="titre" value="<?= h($e['titre']) ?>" maxlength="200" required></label>
    <label>Date <input type="date" name="date_evt" value="<?= h($e['date_evt']) ?>" required></label>
    <label>Lieu (quartier, ville) <input name="lieu" value="<?= h($e['lieu']) ?>" maxlength="200"></label>
    <label>Description (facultatif) <textarea name="description" rows="4" maxlength="600"><?= h($e['description']) ?></textarea></label>
    <label>Nombre de participants (à renseigner après l’événement) <input type="number" name="participants" min="0" value="<?= h($e['participants']) ?>"></label>
    <label class="coche"><input type="checkbox" name="inscription" value="1" <?= $e['inscription'] ? 'checked' : '' ?>> Ouvrir les inscriptions en ligne (événements à venir)</label>
    <label>Nombre de places (facultatif, pour limiter les inscriptions) <input type="number" name="places" min="1" value="<?= h($e['places']) ?>"></label>
    <label class="coche"><input type="checkbox" name="actif" value="1" <?= $e['actif'] ? 'checked' : '' ?>> Afficher sur le site</label>
    <div><button class="btn btn-bleu" type="submit">Enregistrer</button> <?php if ($e['id']): ?><a class="btn btn-clair-b" href="evenements.php">Nouvel événement</a><?php endif; ?></div>
  </form>
  <?php if ($e['id']): ?>
  <div class="cadre" style="margin-top:20px">
    <h2>Photos</h2>
    <?php if ($photos): ?><div class="vignettes"><?php foreach ($photos as $p): ?>
      <figure><img src="../uploads/evenements/<?= h($p['fichier']) ?>" alt="">
        <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><input type="hidden" name="photo" value="<?= (int)$p['id'] ?>"><button class="lien" name="suppr_photo" value="1" type="submit">Retirer</button></form></figure>
    <?php endforeach; ?></div><?php else: ?><p>Aucune photo pour le moment.</p><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="form">
      <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><input type="hidden" name="ajout_photos" value="1">
      <label>Ajouter des photos (JPG, PNG ou WebP, 10 Mo maximum chacune) <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></label>
      <div><button class="btn btn-bleu" type="submit">Envoyer les photos</button></div>
    </form>
  </div>
  <?php endif; ?>
  <h2 class="sous">Vos événements</h2>
  <?php if (!$rows): ?><p>Aucun événement pour le moment.</p><?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <div class="cadre ligne-art">
    <div><strong><?= h($r['titre']) ?></strong><br><small><?= h(date_longue(new DateTimeImmutable($r['date_evt']))) ?> · <?= h($r['type']) ?> · <?= (int)$r['nb_photos'] ?> photo(s) · <?= (int)$r['nb_inscrits'] ?> inscrit(s)<?= $r['actif'] ? '' : ' · masqué' ?></small></div>
    <div class="actions"><a href="evenements.php?id=<?= (int)$r['id'] ?>">Modifier</a><a href="inscrits.php?id=<?= (int)$r['id'] ?>">Inscrits</a>
      <form method="post" onsubmit="return confirm('Supprimer cet événement, ses photos et ses inscriptions ?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="lien" name="suppr" value="1" type="submit">Supprimer</button></form></div>
  </div>
  <?php endforeach; ?>
</div></section>
<?php require __DIR__ . '/../inc/footer.php'; ?>
