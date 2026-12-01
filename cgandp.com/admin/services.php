<?php
require __DIR__ . '/../inc/admin.php';
exiger_admin();
$msg = ''; $err = ''; $edit = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) $err = 'La session a expiré. Rechargez la page et réessayez.';
  else {
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['suppr'])) { db()->prepare('DELETE FROM services WHERE id = ?')->execute([$id]); $msg = 'Service supprimé.'; }
    elseif (isset($_POST['basculer'])) { db()->prepare('UPDATE services SET actif = 1 - actif WHERE id = ?')->execute([$id]); $msg = 'Visibilité modifiée.'; }
    elseif (isset($_POST['monter']) || isset($_POST['descendre'])) {
      $ids = db()->query('SELECT id FROM services ORDER BY ordre, id')->fetchAll(PDO::FETCH_COLUMN); $i = array_search($id, array_map('intval', $ids));
      $j = isset($_POST['monter']) ? $i - 1 : $i + 1;
      if ($i !== false && $j >= 0 && $j < count($ids)) { [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; foreach ($ids as $k => $x) db()->prepare('UPDATE services SET ordre = ? WHERE id = ?')->execute([($k + 1) * 10, $x]); }
    } elseif (isset($_POST['enreg'])) {
      $d = ['titre' => post_txt('titre', 200), 'resume' => post_txt('resume', 400), 'contenu' => post_riche('contenu'), 'image' => post_media('image'), 'actif' => isset($_POST['actif']) ? 1 : 0];
      $opt = ['galerie' => post_galerie('galerie'), 'texte_bouton' => post_txt('texte_bouton', 120), 'lien_bouton' => post_txt('lien_bouton', 250), 'titre_seo' => post_txt('titre_seo', 200)];
      if ($d['titre'] === '') { $err = 'Le titre du service est obligatoire.'; $edit = $d + ['id' => $id, 'slug' => post_txt('slug', 120), 'options' => json_encode($opt)]; }
      else {
        $slug = slug_unique('services', post_txt('slug', 120) ?: $d['titre'], $id);
        if ($id) db()->prepare('UPDATE services SET slug=?, titre=?, resume=?, contenu=?, image=?, options=?, actif=?, maj_le=NOW() WHERE id=?')->execute([$slug, $d['titre'], $d['resume'], $d['contenu'], $d['image'] ?: null, json_encode($opt, JSON_UNESCAPED_UNICODE), $d['actif'], $id]);
        else {
          $ordre = (int)db()->query('SELECT COALESCE(MAX(ordre), 0) FROM services')->fetchColumn() + 10;
          db()->prepare('INSERT INTO services (slug, titre, resume, contenu, image, options, ordre, actif, maj_le) VALUES (?,?,?,?,?,?,?,?,NOW())')->execute([$slug, $d['titre'], $d['resume'], $d['contenu'], $d['image'] ?: null, json_encode($opt, JSON_UNESCAPED_UNICODE), $ordre, $d['actif']]);
          $id = (int)db()->lastInsertId();
        }
        $msg = 'Service enregistré.'; $_GET['id'] = $id;
      }
    }
  }
}
if (!$edit && !empty($_GET['id'])) { $q = db()->prepare('SELECT * FROM services WHERE id = ?'); $q->execute([(int)$_GET['id']]); $edit = $q->fetch(PDO::FETCH_ASSOC) ?: null; }
$rows = db()->query('SELECT * FROM services ORDER BY ordre, id')->fetchAll(PDO::FETCH_ASSOC);
admin_debut('Services', ['admin.js']);
?>
<h1>Services</h1>
<?= messages($msg, $err) ?>
<?php if ($edit || isset($_GET['nouveau'])):
  $e = $edit ?: ['id' => 0, 'slug' => '', 'titre' => '', 'resume' => '', 'contenu' => '<h2>Ce que nous faisons</h2><ul class="pts"><li></li></ul>', 'image' => '', 'options' => '{}', 'actif' => 1];
  $o = json_decode((string)$e['options'], true) ?: []; ?>
  <form method="post" class="form cadre suivi">
    <h2><?= $e['id'] ? 'Modifier « ' . h($e['titre']) . ' »' : 'Nouveau service' ?></h2>
    <?= champ_csrf() ?><input type="hidden" name="enreg" value="1"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
    <?= champ_texte('titre', $e['titre'], 'Titre du service', 200, '', true) ?>
    <label>Résumé <small class="aide">Affiché sur la carte du service (accueil, page Services) et en introduction de sa page.</small><textarea name="resume" rows="2" maxlength="400"><?= h($e['resume']) ?></textarea></label>
    <?= champ_media('image', $e['image'], 'Image principale (en haut de la page et sur la carte)') ?>
    <?= champ_riche('contenu', $e['contenu'], 'Contenu détaillé', 380, 'Titres, listes, tableaux, images et vidéos : utilisez les boutons de l’éditeur.') ?>
    <?= champ_galerie('galerie', array_values(array_filter((array)($o['galerie'] ?? []), 'is_string')), 'Galerie d’images en bas de la page (facultatif)') ?>
    <fieldset><legend>Bouton et référencement</legend>
      <div class="deux-champs"><?= champ_texte('texte_bouton', $o['texte_bouton'] ?? '', 'Texte du bouton en bas de page', 120, 'Vide : « Demander un rendez-vous »') ?><?= champ_texte('lien_bouton', $o['lien_bouton'] ?? '', 'Adresse du bouton', 250, 'Vide : rendez-vous.php') ?></div>
      <?= champ_texte('slug', $e['slug'], 'Adresse de la page', 120, 'service.php?s=… — sans accents ni espaces. Changer l’adresse casse les liens déjà partagés.') ?>
      <?= champ_texte('titre_seo', $o['titre_seo'] ?? '', 'Titre pour Google (facultatif)', 200) ?>
    </fieldset>
    <?= champ_case('actif', $e['actif'], 'Afficher ce service sur le site') ?>
    <div class="barre-actions"><button class="btn btn-bleu" type="submit">Enregistrer</button>
      <?php if ($e['id']): ?><a href="../service.php?s=<?= h(rawurlencode($e['slug'])) ?>" target="_blank" rel="noopener">Voir la page</a><?php endif; ?> <a href="services.php">Retour à la liste</a></div>
  </form>
<?php else: ?>
  <p class="intro">Les services s’affichent sur l’accueil, sur la page Services et chacun sur sa propre page. Les flèches changent l’ordre d’affichage.</p>
  <p><a class="btn btn-rouge" href="services.php?nouveau=1">Ajouter un service</a></p>
  <?php foreach ($rows as $i => $r): ?>
  <div class="cadre ligne-art ligne-bloc<?= $r['actif'] ? '' : ' masque' ?>">
    <form method="post" class="ordre"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button name="monter" value="1" aria-label="Monter"<?= $i ? '' : ' disabled' ?>>↑</button><button name="descendre" value="1" aria-label="Descendre"<?= $i === count($rows) - 1 ? ' disabled' : '' ?>>↓</button></form>
    <div><strong><?= h($r['titre']) ?></strong><?= $r['actif'] ? '' : '<span class="etiquette gris">Masqué</span>' ?><?= $r['image'] ? '<span class="etiquette vert">Image</span>' : '' ?><span class="resume-bloc"><?= h($r['resume']) ?></span></div>
    <div class="actions"><a class="btn btn-bleu btn-petit" href="services.php?id=<?= (int)$r['id'] ?>">Modifier</a><a href="../service.php?s=<?= h(rawurlencode($r['slug'])) ?>" target="_blank" rel="noopener">Voir</a>
      <form method="post"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="lien" name="basculer" value="1"><?= $r['actif'] ? 'Masquer' : 'Afficher' ?></button></form>
      <form method="post" onsubmit="return confirm('Supprimer définitivement ce service ?')"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="lien" name="suppr" value="1">Supprimer</button></form></div>
  </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php admin_fin(); ?>
