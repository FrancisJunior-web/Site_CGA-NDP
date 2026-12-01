<?php
require __DIR__ . '/../inc/admin.php';
exiger_admin();
$msg = ''; $err = ''; $edit = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) $err = 'La session a expiré. Rechargez la page et réessayez.';
  else {
    $id = (int)($_POST['id'] ?? 0);
    $q = db()->prepare('SELECT * FROM pages WHERE id = ?'); $q->execute([$id]); $avant = $q->fetch(PDO::FETCH_ASSOC) ?: null;
    if (isset($_POST['suppr'])) {
      if ($avant && !$avant['systeme']) {
        db()->prepare('DELETE FROM blocs WHERE page_id = ?')->execute([$id]); db()->prepare('DELETE FROM pages WHERE id = ?')->execute([$id]);
        $msg = '« ' . $avant['titre_menu'] . ' » supprimé.';
      } else $err = 'Les pages d’origine du site ne peuvent pas être supprimées. Vous pouvez les masquer ou retirer leurs blocs.';
    } elseif (isset($_POST['enreg'])) {
      $estLien = $avant ? ($avant['lien'] !== null && $avant['lien'] !== '') : (($_POST['genre'] ?? '') === 'lien');
      $d = [
        'titre_menu' => post_txt('titre_menu', 80), 'titre_seo' => post_txt('titre_seo', 200), 'description' => post_txt('description', 300),
        'menu' => isset($_POST['menu']) ? 1 : 0, 'pied' => isset($_POST['pied']) ? 1 : 0, 'bouton' => isset($_POST['bouton']) ? 1 : 0,
        'ordre' => (int)($_POST['ordre'] ?? 0), 'actif' => ($avant && $avant['slug'] === 'accueil') ? 1 : (isset($_POST['actif']) ? 1 : 0),
      ];
      $lien = $estLien ? (url_sure(post_txt('lien', 250)) ?? '') : null;
      if ($d['titre_menu'] === '') $err = 'Indiquez le nom de la page (tel qu’il apparaît dans le menu).';
      elseif ($estLien && !$lien) $err = 'Indiquez l’adresse du lien (ex. index.php#agences ou https://…).';
      if ($err) $edit = $d + ['id' => $id, 'slug' => post_txt('slug', 80), 'lien' => $lien, 'systeme' => $avant['systeme'] ?? 0, 'fichier' => $avant['fichier'] ?? null];
      elseif ($avant) {
        $slug = $avant['systeme'] ? $avant['slug'] : slug_unique('pages', post_txt('slug', 80) ?: $d['titre_menu'], $id);
        db()->prepare('UPDATE pages SET slug=?, titre_menu=?, titre_seo=?, description=?, lien=?, menu=?, pied=?, bouton=?, ordre=?, actif=? WHERE id=?')
          ->execute([$slug, $d['titre_menu'], $d['titre_seo'] ?: null, $d['description'] ?: null, $lien, $d['menu'], $d['pied'], $d['bouton'], $d['ordre'], $d['actif'], $id]);
        $msg = 'Réglages enregistrés.';
      } else {
        $slug = $estLien ? slug_unique('pages', 'lien-' . $d['titre_menu']) : slug_unique('pages', post_txt('slug', 80) ?: $d['titre_menu']);
        db()->prepare('INSERT INTO pages (slug, titre_menu, titre_seo, description, lien, menu, pied, bouton, ordre, actif, systeme) VALUES (?,?,?,?,?,?,?,?,?,?,0)')
          ->execute([$slug, $d['titre_menu'], $d['titre_seo'] ?: null, $d['description'] ?: null, $lien, $d['menu'], $d['pied'], $d['bouton'], $d['ordre'], $d['actif']]);
        $nid = (int)db()->lastInsertId();
        if (!$estLien) {
          db()->prepare('INSERT INTO blocs (page_id, type, titre, contenu, options, fond, ordre, actif) VALUES (?,?,?,?,?,?,?,1)')->execute([$nid, 'entete', $d['titre_menu'], '<p>Présentez ici le contenu de cette page.</p>', '{}', 'blanc', 10]);
          header('Location: blocs.php?page=' . $nid . '&nouvelle=1'); exit;
        }
        $msg = 'Lien ajouté au menu.';
      }
    }
  }
}
if (!$edit && isset($_GET['id'])) { $q = db()->prepare('SELECT * FROM pages WHERE id = ?'); $q->execute([(int)$_GET['id']]); $edit = $q->fetch(PDO::FETCH_ASSOC) ?: null; }
$nouveau = isset($_GET['nouveau']) ? ($_GET['nouveau'] === 'lien' ? 'lien' : 'page') : null;
$pages = db()->query('SELECT p.*, (SELECT COUNT(*) FROM blocs b WHERE b.page_id = p.id) AS nb FROM pages p ORDER BY ordre, id')->fetchAll(PDO::FETCH_ASSOC);
admin_debut('Pages et rubriques', ['admin.js']);
?>
<h1>Pages et rubriques du site</h1>
<?= messages($msg, $err) ?>
<?php if ($edit || $nouveau):
  $e = $edit ?: ['id' => 0, 'slug' => '', 'titre_menu' => '', 'titre_seo' => '', 'description' => '', 'lien' => $nouveau === 'lien' ? '' : null, 'menu' => 1, 'pied' => 1, 'bouton' => 0, 'ordre' => 80, 'actif' => 1, 'systeme' => 0, 'fichier' => null];
  $estLien = $e['lien'] !== null; ?>
  <form method="post" class="form cadre suivi">
    <h2><?= $e['id'] ? 'Réglages de « ' . h($e['titre_menu']) . ' »' : ($estLien ? 'Nouveau lien dans le menu' : 'Nouvelle page') ?></h2>
    <?= champ_csrf() ?><input type="hidden" name="enreg" value="1"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><input type="hidden" name="genre" value="<?= $estLien ? 'lien' : 'page' ?>">
    <?= champ_texte('titre_menu', $e['titre_menu'], 'Nom dans le menu', 80, '', true) ?>
    <?php if ($estLien): ?>
      <?= champ_texte('lien', $e['lien'], 'Adresse du lien', 250, 'Une section de l’accueil (index.php#agences), une page du site (service.php?s=conseil) ou un site externe (https://…).', true) ?>
    <?php else: ?>
      <?php if (!$e['systeme']): ?><?= champ_texte('slug', $e['slug'], 'Adresse de la page (facultatif)', 80, 'Mots séparés par des tirets, sans accents. Laissez vide pour la créer à partir du nom. La page s’ouvrira à l’adresse page.php?p=…') ?><?php endif; ?>
      <?= champ_texte('titre_seo', $e['titre_seo'], 'Titre affiché dans l’onglet et sur Google', 200, 'Laissez vide pour utiliser « Nom – CGA NDP ».') ?>
      <label>Description pour Google <small class="aide">Une ou deux phrases (300 caractères au plus).</small><textarea name="description" rows="2" maxlength="300"><?= h($e['description']) ?></textarea></label>
    <?php endif; ?>
    <div class="deux-champs">
      <?= champ_case('menu', $e['menu'], 'Afficher dans le menu du haut') ?>
      <?= champ_case('pied', $e['pied'], 'Afficher dans le pied de page') ?>
      <?= champ_case('bouton', $e['bouton'], 'Présenter comme un bouton rouge dans le menu') ?>
      <?php if (($e['slug'] ?? '') !== 'accueil'): ?><?= champ_case('actif', $e['actif'], $estLien ? 'Lien actif' : 'Page en ligne (décochée : la page est masquée)') ?><?php endif; ?>
    </div>
    <?= champ_texte('ordre', (string)$e['ordre'], 'Position dans le menu (le plus petit en premier)', 6, '', false, 'number') ?>
    <div class="barre-actions"><button class="btn btn-bleu" type="submit"><?= $e['id'] ? 'Enregistrer' : ($estLien ? 'Ajouter le lien' : 'Créer la page et ajouter du contenu') ?></button>
      <?php if ($e['id'] && !$estLien): ?><a class="btn btn-clair-b" href="blocs.php?page=<?= (int)$e['id'] ?>">Modifier le contenu</a><?php endif; ?>
      <a href="pages.php">Retour à la liste</a></div>
  </form>
<?php else: ?>
  <p class="intro">Chaque page est composée de blocs (textes, images, vidéos, colonnes, questions…) que vous pouvez modifier, déplacer, masquer ou supprimer. Vous pouvez aussi créer de nouvelles pages et choisir ce qui apparaît dans le menu.</p>
  <p><a class="btn btn-rouge" href="pages.php?nouveau=page">Créer une page</a> <a class="btn btn-clair-b" href="pages.php?nouveau=lien">Ajouter un lien au menu</a></p>
  <?php foreach ($pages as $p): $lien = $p['lien'] !== null && $p['lien'] !== ''; ?>
  <div class="cadre ligne-art">
    <div><strong><?= h($p['titre_menu']) ?></strong>
      <?= $lien ? '<span class="etiquette">Lien</span>' : ($p['systeme'] ? '<span class="etiquette">Page d’origine</span>' : '<span class="etiquette vert">Page créée</span>') ?>
      <?= $p['actif'] ? '' : '<span class="etiquette gris">Masquée</span>' ?>
      <br><small><?= $lien ? h($p['lien']) : h(url_page($p)) . ' · ' . (int)$p['nb'] . ' bloc(s)' ?><?= $p['menu'] ? ' · menu' : '' ?><?= $p['pied'] ? ' · pied de page' : '' ?></small></div>
    <div class="actions">
      <?php if (!$lien): ?><a class="btn btn-bleu btn-petit" href="blocs.php?page=<?= (int)$p['id'] ?>">Modifier le contenu</a><?php endif; ?>
      <a href="pages.php?id=<?= (int)$p['id'] ?>">Réglages</a>
      <a href="<?= h(lien_site($lien ? $p['lien'] : url_page($p), '../')) ?>" target="_blank" rel="noopener">Voir</a>
      <?php if (!$p['systeme']): ?><form method="post" onsubmit="return confirm('Supprimer définitivement « <?= h(addslashes($p['titre_menu'])) ?> » et tout son contenu ?')"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="lien" name="suppr" value="1" type="submit">Supprimer</button></form><?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php admin_fin(); ?>
