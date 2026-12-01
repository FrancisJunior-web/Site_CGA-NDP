<?php
require __DIR__ . '/../inc/admin.php';
exiger_admin();
$msg = ''; $err = ''; $edit = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
  if (isset($_POST['suppr'])) {
    db()->prepare('DELETE FROM articles WHERE id = ?')->execute([(int)$_POST['id']]); $msg = 'Article supprimé.';
  } elseif (isset($_POST['enreg'])) {
    $i = (int)($_POST['id'] ?? 0); $titre = mb_substr(trim($_POST['titre'] ?? ''), 0, 200); $res = mb_substr(trim($_POST['resume'] ?? ''), 0, 300);
    $cont = post_riche('contenu'); $img = post_media('image'); $pub = isset($_POST['publie']) ? 1 : 0;
    if ($titre === '' || $cont === '') { $err = 'Le titre et le contenu sont obligatoires.'; $edit = ['id' => $i, 'titre' => $titre, 'resume' => $res, 'contenu' => $cont, 'image' => $img, 'format' => 'html', 'publie' => $pub]; }
    elseif ($i) {
      db()->prepare("UPDATE articles SET titre=?, resume=?, contenu=?, image=?, format='html', publie=?, publie_le=IF(?=1 AND publie_le IS NULL, NOW(), publie_le) WHERE id=?")->execute([$titre, $res, $cont, $img ?: null, $pub, $pub, $i]);
      $msg = 'Article enregistré.';
    } else {
      $base = slugifier($titre); $slug = $base; $n = 2;
      while (true) { $q = db()->prepare('SELECT COUNT(*) FROM articles WHERE slug = ?'); $q->execute([$slug]); if (!$q->fetchColumn()) break; $slug = $base . '-' . $n++; }
      db()->prepare("INSERT INTO articles (titre, slug, resume, contenu, image, format, publie, publie_le) VALUES (?,?,?,?,?,'html',?," . ($pub ? 'NOW()' : 'NULL') . ')')->execute([$titre, $slug, $res, $cont, $img ?: null, $pub]);
      $msg = 'Article créé.';
    }
  }
}
if (!$edit && !empty($_GET['id'])) { $q = db()->prepare('SELECT * FROM articles WHERE id = ?'); $q->execute([(int)$_GET['id']]); $edit = $q->fetch(PDO::FETCH_ASSOC) ?: null; }
$e = $edit ?: ['id' => 0, 'titre' => '', 'resume' => '', 'contenu' => '', 'image' => '', 'format' => 'html', 'publie' => 1];
if (($e['format'] ?? 'texte') !== 'html') $e['contenu'] = rendre((string)$e['contenu']); // ancien format converti à l'ouverture
$rows = db()->query('SELECT id, titre, slug, publie, publie_le FROM articles ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
admin_debut('Actualités', ['admin.js']);
?>
  <h1>Actualités</h1>
  <?php if ($msg): ?><p class="ok"><?= h($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><div class="erreur" role="alert"><p><?= h($err) ?></p></div><?php endif; ?>
  <form method="post" class="form cadre suivi">
    <h2><?= $e['id'] ? 'Modifier l’article' : 'Nouvel article' ?></h2>
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="enreg" value="1"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
    <label>Titre <input name="titre" value="<?= h($e['titre']) ?>" maxlength="200" required></label>
    <label>Résumé (une ou deux phrases affichées dans la liste) <textarea name="resume" rows="2" maxlength="300"><?= h($e['resume']) ?></textarea></label>
    <?= champ_media('image', $e['image'] ?? '', 'Image de couverture (facultatif, affichée sur la carte et en haut de l’article)') ?>
    <?= champ_riche('contenu', $e['contenu'], 'Contenu', 420, 'Titres, listes, tableaux, images, vidéos et documents : utilisez les boutons de l’éditeur.') ?>
    <label class="coche"><input type="checkbox" name="publie" value="1" <?= $e['publie'] ? 'checked' : '' ?>> Publier cet article sur le site</label>
    <div><button class="btn btn-bleu" type="submit">Enregistrer</button> <?php if ($e['id']): ?><a class="btn btn-clair-b" href="blog.php">Nouvel article</a><?php endif; ?></div>
  </form>
  <h2 class="sous">Vos articles</h2>
  <?php if (!$rows): ?><p>Aucun article pour le moment.</p><?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <div class="cadre ligne-art">
    <div><strong><?= h($r['titre']) ?></strong><br><small><?= $r['publie'] ? 'Publié le ' . h(date_fr($r['publie_le'])) : 'Brouillon, non visible sur le site' ?></small></div>
    <div class="actions">
      <a href="blog.php?id=<?= (int)$r['id'] ?>">Modifier</a>
      <?php if ($r['publie']): ?><a href="../article.php?s=<?= h($r['slug']) ?>">Voir</a><?php endif; ?>
      <form method="post" onsubmit="return confirm('Supprimer cet article ?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="lien" name="suppr" value="1" type="submit">Supprimer</button></form>
    </div>
  </div>
  <?php endforeach; ?>
<?php admin_fin(); ?>
