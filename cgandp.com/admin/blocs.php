<?php
require __DIR__ . '/../inc/admin.php';
exiger_admin();
$q = db()->prepare('SELECT * FROM pages WHERE id = ?'); $q->execute([(int)($_GET['page'] ?? 0)]); $page = $q->fetch(PDO::FETCH_ASSOC);
if (!$page || ($page['lien'] ?? '') !== '' && $page['lien'] !== null) { header('Location: pages.php'); exit; }
$pid = (int)$page['id']; $msg = isset($_GET['nouvelle']) ? 'Page créée. Ajoutez maintenant ses blocs de contenu.' : ''; $err = '';
$self = 'blocs.php?page=' . $pid;

function bloc_par_id(int $id, int $pid): ?array { $q = db()->prepare('SELECT * FROM blocs WHERE id = ? AND page_id = ?'); $q->execute([$id, $pid]); return $q->fetch(PDO::FETCH_ASSOC) ?: null; }
function renumeroter(int $pid): void { $i = 0; foreach (blocs_de_page($pid, true) as $b) db()->prepare('UPDATE blocs SET ordre = ? WHERE id = ?')->execute([$i += 10, $b['id']]); }
function options_defaut(string $type, string $module = ''): array {
  switch ($type) {
    case 'hero': return ['bouton1' => 'Demander un rendez-vous', 'lien1' => 'rendez-vous.php', 'bouton2' => '', 'lien2' => '', 'gros' => '', 'petit' => '', 'image' => ''];
    case 'colonnes': return ['style' => 'cadre', 'colonnes' => [['titre' => 'Titre', 'contenu' => '<p>Texte</p>'], ['titre' => 'Titre', 'contenu' => '<p>Texte</p>']]];
    case 'bandeau': case 'chiffres': return ['elements' => []];
    case 'faq': return ['elements' => [['question' => 'Votre question ?', 'reponse' => '<p>La réponse.</p>']]];
    case 'appel': return ['bouton' => 'Demander un rendez-vous', 'lien' => 'rendez-vous.php'];
    case 'galerie': return ['images' => []];
    case 'module': return ['module' => $module, 'limite' => 3];
  }
  return [];
}

// ------------------------------------------------------------------ actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) $err = 'La session a expiré. Rechargez la page et réessayez.';
  else {
    $id = (int)($_POST['id'] ?? 0); $b = $id ? bloc_par_id($id, $pid) : null;
    if (isset($_POST['ajouter'])) {
      $type = $_POST['type'] ?? '';
      $module = '';
      if (strpos($type, 'module:') === 0) { $module = substr($type, 7); $type = 'module'; if (!isset(MODULES[$module])) $type = ''; }
      if (isset(TYPES_BLOCS[$type])) {
        $ordre = (int)db()->query('SELECT COALESCE(MAX(ordre), 0) FROM blocs WHERE page_id = ' . $pid)->fetchColumn() + 10;
        $titres = ['entete' => $page['titre_menu'], 'texte' => 'Nouveau titre', 'colonnes' => 'Nouveau titre', 'faq' => 'Questions fréquentes', 'appel' => 'Prêt à adhérer ?', 'hero' => 'Votre grand titre', 'galerie' => 'Galerie'];
        $contenus = ['texte' => '<p>Rédigez votre texte ici.</p>', 'entete' => '<p>Introduction de la page.</p>', 'appel' => '<p>Envoyez votre demande, nous vous confirmons un rendez-vous.</p>', 'hero' => '<p>Votre accroche.</p>'];
        db()->prepare('INSERT INTO blocs (page_id, type, titre, contenu, options, fond, ordre, actif) VALUES (?,?,?,?,?,?,?,1)')
          ->execute([$pid, $type, $type === 'module' ? (MODULES[$module] ?? '') : ($titres[$type] ?? null), $contenus[$type] ?? null, json_encode(options_defaut($type, $module), JSON_UNESCAPED_UNICODE), 'blanc', $ordre]);
        header('Location: ' . $self . '&id=' . (int)db()->lastInsertId() . '&cree=1'); exit;
      }
      $err = 'Choisissez le type de bloc à ajouter.';
    } elseif ($b && (isset($_POST['monter']) || isset($_POST['descendre']))) {
      $l = blocs_de_page($pid, true); $ids = array_column($l, 'id'); $i = array_search($b['id'], $ids);
      $j = isset($_POST['monter']) ? $i - 1 : $i + 1;
      if ($j >= 0 && $j < count($ids)) { [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; foreach ($ids as $k => $x) db()->prepare('UPDATE blocs SET ordre = ? WHERE id = ?')->execute([($k + 1) * 10, $x]); }
      $msg = 'Ordre modifié.';
    } elseif ($b && isset($_POST['basculer'])) {
      db()->prepare('UPDATE blocs SET actif = ? WHERE id = ?')->execute([$b['actif'] ? 0 : 1, $b['id']]); $msg = $b['actif'] ? 'Bloc masqué (il reste enregistré).' : 'Bloc affiché.';
    } elseif ($b && isset($_POST['dupliquer'])) {
      db()->prepare('INSERT INTO blocs (page_id, type, titre, contenu, options, fond, ancre, ordre, actif) VALUES (?,?,?,?,?,?,?,?,0)')->execute([$pid, $b['type'], $b['titre'], $b['contenu'], $b['options'], $b['fond'], null, $b['ordre'] + 5]);
      renumeroter($pid); $msg = 'Bloc dupliqué. La copie est masquée tant que vous ne l’affichez pas.';
    } elseif ($b && isset($_POST['suppr'])) {
      db()->prepare('DELETE FROM blocs WHERE id = ?')->execute([$b['id']]); renumeroter($pid); $msg = 'Bloc supprimé.';
    } elseif ($b && isset($_POST['enreg'])) {
      $o = options_bloc($b); $t = $b['type'];
      $titre = post_txt('titre', 250); $contenu = post_riche('contenu');
      $o['serre'] = isset($_POST['serre']) ? 1 : 0; $o['etroit'] = isset($_POST['etroit']) ? 1 : 0; $o['titre_petit'] = isset($_POST['titre_petit']) ? 1 : 0;
      $P = $_POST['o'] ?? [];
      switch ($t) {
        case 'hero':
          foreach (['bouton1', 'lien1', 'bouton2', 'lien2', 'gros', 'petit', 'image_alt'] as $k) $o[$k] = post_txt($k, 250, $P);
          $o['image'] = post_media('image', $P); break;
        case 'colonnes':
          $o['style'] = in_array($P['style'] ?? '', ['cadre', 'abat', 'simple'], true) ? $P['style'] : 'cadre';
          $o['colonnes'] = array_map(function ($c) { return ['gros' => post_txt('gros', 40, $c), 'titre' => post_txt('titre', 200, $c), 'image' => post_media('image', $c), 'contenu' => post_riche('contenu', $c), 'etiquette' => post_txt('etiquette', 120, $c), 'etiquette_style' => ($c['etiquette_style'] ?? '') === 'bleu' ? 'bleu' : 'vert']; }, lignes($P['colonnes'] ?? []));
          $o['apres'] = post_riche('apres', $P); break;
        case 'bandeau':
          $o['elements'] = array_map(function ($c) { return ['titre' => post_txt('titre', 120, $c), 'texte' => post_txt('texte', 200, $c)]; }, lignes($P['elements'] ?? [])); break;
        case 'chiffres':
          $o['elements'] = array_map(function ($c) { return ['nombre' => post_txt('nombre', 20, $c), 'libelle' => post_txt('libelle', 120, $c)]; }, lignes($P['elements'] ?? [])); break;
        case 'faq':
          $o['elements'] = array_map(function ($c) { return ['question' => post_txt('question', 300, $c), 'reponse' => post_riche('reponse', $c)]; }, lignes($P['elements'] ?? [])); break;
        case 'appel':
          $o['bouton'] = post_txt('bouton', 120, $P); $o['lien'] = post_txt('lien', 250, $P); break;
        case 'galerie':
          $o['images'] = post_galerie('images', $P); break;
        case 'module':
          if (isset(MODULES[$P['module'] ?? ''])) $o['module'] = $P['module'];
          foreach (['lien_texte', 'bouton', 'titre_ok', 'texte_ok'] as $k) if (isset($P[$k])) $o[$k] = post_txt($k, 400, $P);
          foreach (['limite', 'jours'] as $k) if (isset($P[$k])) $o[$k] = max(1, min(100, (int)$P[$k]));
          break;
      }
      $fond = array_key_exists($_POST['fond'] ?? '', FONDS) ? $_POST['fond'] : 'blanc';
      $ancre = trim(preg_replace('/[^a-z0-9-]+/', '-', strtolower(post_txt('ancre', 60))), '-');
      db()->prepare('UPDATE blocs SET titre = ?, contenu = ?, options = ?, fond = ?, ancre = ?, actif = ? WHERE id = ?')
        ->execute([$titre, $contenu, json_encode($o, JSON_UNESCAPED_UNICODE), $fond, $ancre ?: null, isset($_POST['actif']) ? 1 : 0, $b['id']]);
      $msg = 'Bloc enregistré.'; $_GET['id'] = $b['id'];
    }
  }
}

// ------------------------------------------------------------------ formulaires
function rep_ligne(string $contenu): string {
  return '<div class="rep-ligne"><div class="rep-outils"><button type="button" data-rep="haut" title="Monter">↑</button><button type="button" data-rep="bas" title="Descendre">↓</button><button type="button" data-rep="suppr">Retirer</button></div>' . $contenu . '</div>';
}
/** Liste de lignes répétables : $f(préfixe du nom, valeurs) produit le contenu d'une ligne. */
function repeteur(string $nom, array $lignes, callable $f, string $libAjout, string $titre, string $aide = ''): string {
  $h = '<fieldset class="repeteur"><legend>' . h($titre) . '</legend>' . ($aide ? '<p class="aide">' . h($aide) . '</p>' : '') . '<div class="rep-liste">';
  foreach (array_values($lignes) as $i => $l) $h .= rep_ligne($f($nom . '[' . $i . ']', (array)$l));
  return $h . '</div><template>' . rep_ligne($f($nom . '[__i__]', [])) . '</template><p><button type="button" class="btn btn-clair-b btn-petit rep-ajouter">' . h($libAjout) . '</button></p></fieldset>';
}

$b = !empty($_GET['id']) ? bloc_par_id((int)$_GET['id'], $pid) : null;
admin_debut('Contenu : ' . $page['titre_menu'], ['admin.js']);
$voir = '../' . (url_page($page));
?>
<p><a href="pages.php">← Pages et rubriques</a></p>
<?php if ($b):
  $o = options_bloc($b); $t = $b['type'];
  if (isset($_GET['cree']) && $_SERVER['REQUEST_METHOD'] !== 'POST') $msg = 'Bloc ajouté en bas de la page. Remplissez-le puis enregistrez.'; ?>
  <h1><?= h(TYPES_BLOCS[$t] ?? $t) ?><?= $t === 'module' ? ' : ' . h(MODULES[$o['module'] ?? ''] ?? '') : '' ?></h1>
  <p class="aide">Page « <?= h($page['titre_menu']) ?> » · <a href="<?= h($voir) ?><?= $b['ancre'] ? '#' . h($b['ancre']) : '' ?>" target="_blank" rel="noopener">Voir sur le site</a> · <a href="<?= h($self) ?>">Retour à la liste des blocs</a></p>
  <?= messages($msg, $err) ?>
  <form method="post" class="form cadre suivi">
    <?= champ_csrf() ?><input type="hidden" name="enreg" value="1"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
    <?php
    $aideJetons = 'Mots-clés remplacés automatiquement : {{cotisation_min}}, {{abattement}}, {{classes_representation}}, {{nb_classes}}, {{president}}, {{annee}}.';
    if ($t === 'module' && ($o['module'] ?? '') === 'simulateur') {
      echo '<p class="ok">Les textes, le barème et les règles du simulateur se règlent dans <a href="simulateur.php">Simulateur IGS</a>. Ici, vous choisissez seulement sa place dans la page et son fond.</p><input type="hidden" name="titre" value="' . h($b['titre']) . '">';
    } elseif ($t === 'hero') {
      echo champ_texte('titre', $b['titre'], 'Grand titre', 250, '', true);
    } elseif (!in_array($t, ['bandeau', 'chiffres'], true)) {
      echo champ_texte('titre', $b['titre'], $t === 'entete' ? 'Titre de la page' : 'Titre de la section (facultatif)', 250);
    }

    switch ($t) {
      case 'entete': case 'texte':
        echo champ_riche('contenu', $b['contenu'], $t === 'entete' ? 'Introduction' : 'Contenu', $t === 'texte' ? 360 : 160, $aideJetons); break;
      case 'hero':
        echo champ_riche('contenu', $b['contenu'], 'Texte sous le titre', 140);
        echo '<div class="deux-champs">' . champ_texte('o[bouton1]', $o['bouton1'] ?? '', 'Bouton principal (rouge) : texte', 120) . champ_texte('o[lien1]', $o['lien1'] ?? '', 'Bouton principal : adresse', 250)
          . champ_texte('o[bouton2]', $o['bouton2'] ?? '', 'Second bouton (contour) : texte', 120) . champ_texte('o[lien2]', $o['lien2'] ?? '', 'Second bouton : adresse', 250) . '</div>';
        echo '<fieldset><legend>Partie droite</legend><p class="aide">Soit le cercle « −50 % », soit une image. Si une image est choisie, elle remplace le cercle.</p><div class="deux-champs">'
          . champ_texte('o[gros]', $o['gros'] ?? '', 'Texte du cercle (grand)', 40) . champ_texte('o[petit]', $o['petit'] ?? '', 'Texte du cercle (petit)', 120) . '</div>'
          . champ_media('o[image]', $o['image'] ?? '', 'Image à la place du cercle') . champ_texte('o[image_alt]', $o['image_alt'] ?? '', 'Description de l’image', 250) . '</fieldset>';
        break;
      case 'colonnes':
        echo champ_riche('contenu', $b['contenu'], 'Texte avant les colonnes (facultatif)', 100);
        echo champ_choix('o[style]', $o['style'] ?? 'cadre', ['cadre' => 'Cartes encadrées', 'abat' => 'Grand chiffre rouge (ex. −50 %)', 'simple' => 'Colonnes simples, sans cadre'], 'Présentation');
        echo repeteur('o[colonnes]', $o['colonnes'] ?? [], function ($n, $c) {
          return '<div class="deux-champs">' . champ_texte($n . '[titre]', $c['titre'] ?? '', 'Titre', 200) . champ_texte($n . '[gros]', $c['gros'] ?? '', 'Grand chiffre (facultatif, ex. −50 %)', 40) . '</div>'
            . champ_media($n . '[image]', $c['image'] ?? '', 'Image (facultatif)') . champ_riche($n . '[contenu]', $c['contenu'] ?? '', 'Texte', 120)
            . '<div class="deux-champs">' . champ_texte($n . '[etiquette]', $c['etiquette'] ?? '', 'Mention en bas (facultatif, ex. Inclus dans l’adhésion)', 120)
            . champ_choix($n . '[etiquette_style]', $c['etiquette_style'] ?? 'vert', ['vert' => 'Vert', 'bleu' => 'Bleu'], 'Couleur de la mention') . '</div>';
        }, 'Ajouter une colonne', 'Colonnes', '2 colonnes côte à côte, 3 ou 6 sur trois colonnes. Sur téléphone, elles s’empilent.');
        echo champ_riche('o[apres]', $o['apres'] ?? '', 'Texte après les colonnes (facultatif)', 100, $aideJetons);
        break;
      case 'bandeau':
        echo repeteur('o[elements]', $o['elements'] ?? [], function ($n, $c) { return '<div class="deux-champs">' . champ_texte($n . '[titre]', $c['titre'] ?? '', 'En gras', 120) . champ_texte($n . '[texte]', $c['texte'] ?? '', 'Texte', 200) . '</div>'; }, 'Ajouter un point fort', 'Points forts', 'Quatre éléments donnent le meilleur rendu.');
        break;
      case 'chiffres':
        echo repeteur('o[elements]', $o['elements'] ?? [], function ($n, $c) { return '<div class="deux-champs">' . champ_texte($n . '[nombre]', $c['nombre'] ?? '', 'Nombre (ex. 200)', 20) . champ_texte($n . '[libelle]', $c['libelle'] ?? '', 'Libellé (ex. Entreprises accompagnées)', 120) . '</div>'; }, 'Ajouter un chiffre', 'Chiffres clés', 'Un nombre entier s’anime à l’affichage. Laissez le nombre vide pour masquer un chiffre.');
        break;
      case 'faq':
        echo champ_riche('contenu', $b['contenu'], 'Texte d’introduction (facultatif)', 80);
        echo repeteur('o[elements]', $o['elements'] ?? [], function ($n, $c) { return champ_texte($n . '[question]', $c['question'] ?? '', 'Question', 300) . champ_riche($n . '[reponse]', $c['reponse'] ?? '', 'Réponse', 100); }, 'Ajouter une question', 'Questions et réponses');
        break;
      case 'appel':
        echo champ_riche('contenu', $b['contenu'], 'Texte', 80);
        echo '<div class="deux-champs">' . champ_texte('o[bouton]', $o['bouton'] ?? '', 'Texte du bouton', 120) . champ_texte('o[lien]', $o['lien'] ?? '', 'Adresse du bouton', 250) . '</div>';
        break;
      case 'galerie':
        echo champ_riche('contenu', $b['contenu'], 'Texte (facultatif)', 80);
        echo champ_galerie('o[images]', (array)($o['images'] ?? []), 'Images de la galerie');
        break;
      case 'module':
        $m = $o['module'] ?? '';
        $aides = ['services' => 'Les services se gèrent dans <a href="services.php">Services</a>.', 'encadrement' => 'Les cartes (direction, experts) se modifient dans <a href="parametres.php#encadrement">Paramètres du site</a>.',
          'equipe' => 'Les membres se gèrent dans <a href="equipe.php">Équipe</a>.', 'agences' => 'Les adresses et téléphones se modifient dans <a href="parametres.php#agences">Paramètres du site</a>.',
          'ressource' => 'Le document à télécharger se dépose dans <a href="parametres.php#document">Paramètres du site</a>.', 'actualites' => 'Les articles se gèrent dans <a href="blog.php">Actualités</a>.', 'liste_articles' => 'Les articles se gèrent dans <a href="blog.php">Actualités</a>.',
          'temoignages' => 'Les témoignages se gèrent dans <a href="temoignages.php">Témoignages</a>.', 'liste_temoignages' => 'Les témoignages se gèrent dans <a href="temoignages.php">Témoignages</a>.',
          'echeances' => 'Les dates se gèrent dans <a href="echeances.php">Échéances</a>.', 'liste_echeances' => 'Les dates se gèrent dans <a href="echeances.php">Échéances</a>.',
          'sensibilisation' => 'Les événements se gèrent dans <a href="evenements.php">Séminaires</a>.', 'liste_evenements' => 'Les événements se gèrent dans <a href="evenements.php">Séminaires</a>.',
          'formulaire_rdv' => 'Les motifs proposés et les agences se modifient dans <a href="parametres.php">Paramètres du site</a>. Les demandes arrivent dans <a href="index.php">Rendez-vous</a>.'];
        if (isset($aides[$m])) echo '<p class="ok">' . $aides[$m] . ' Ce bloc les affiche automatiquement.</p>';
        echo '<input type="hidden" name="o[module]" value="' . h($m) . '">';
        if ($m !== 'simulateur') echo champ_riche('contenu', $b['contenu'], 'Texte d’introduction (facultatif)', 80);
        if (in_array($m, ['actualites', 'temoignages', 'echeances', 'sensibilisation'], true)) echo '<div class="deux-champs">' . champ_texte('o[limite]', (string)($o['limite'] ?? 3), 'Nombre d’éléments affichés', 3, '', false, 'number') . champ_texte('o[lien_texte]', $o['lien_texte'] ?? '', 'Texte du lien « voir tout »', 120) . '</div>';
        if (in_array($m, ['echeances', 'liste_echeances'], true)) echo champ_texte('o[jours]', (string)($o['jours'] ?? 45), 'Afficher les échéances des combien de prochains jours ?', 3, '', false, 'number');
        if ($m === 'ressource') echo champ_texte('o[bouton]', $o['bouton'] ?? '', 'Texte du bouton', 120);
        if ($m === 'formulaire_rdv') echo champ_texte('o[titre_ok]', $o['titre_ok'] ?? '', 'Titre affiché après l’envoi', 200) . champ_texte('o[texte_ok]', $o['texte_ok'] ?? '', 'Message affiché après l’envoi', 400);
        break;
    }
    ?>
    <fieldset><legend>Présentation</legend>
      <div class="deux-champs">
        <?php if (!in_array($t, ['hero', 'bandeau', 'chiffres', 'appel'], true)): ?><?= champ_choix('fond', $b['fond'], FONDS, 'Couleur de fond') ?><?php else: ?><input type="hidden" name="fond" value="<?= h($b['fond']) ?>"><?php endif; ?>
        <?= champ_texte('ancre', $b['ancre'], 'Ancre (facultatif)', 60, 'Permet un lien direct vers ce bloc : ' . url_page($page) . '#ancre') ?>
      </div>
      <div class="deux-champs">
        <?= champ_case('actif', $b['actif'], 'Afficher ce bloc sur le site') ?>
        <?php if (!in_array($t, ['hero', 'bandeau', 'chiffres', 'appel'], true)): ?>
          <?= champ_case('serre', $o['serre'] ?? 0, 'Coller au bloc précédent (sans espace au-dessus)') ?>
          <?= champ_case('etroit', $o['etroit'] ?? 0, 'Largeur réduite (texte plus lisible)') ?>
          <?= champ_case('titre_petit', $o['titre_petit'] ?? 0, 'Titre plus petit (sous-titre)') ?>
        <?php endif; ?>
      </div>
    </fieldset>
    <div class="barre-actions"><button class="btn btn-bleu" type="submit">Enregistrer</button> <a href="<?= h($voir) ?><?= $b['ancre'] ? '#' . h($b['ancre']) : '' ?>" target="_blank" rel="noopener">Voir sur le site</a> <a href="<?= h($self) ?>">Retour à la liste</a></div>
  </form>

<?php else:
  $blocs = blocs_de_page($pid, true); ?>
  <h1>Contenu : <?= h($page['titre_menu']) ?></h1>
  <p class="aide"><a href="<?= h($voir) ?>" target="_blank" rel="noopener">Voir la page sur le site</a> · <a href="pages.php?id=<?= $pid ?>">Réglages de la page (menu, titre Google)</a></p>
  <?= messages($msg, $err) ?>
  <?php if (!$blocs): ?><p>Cette page n’a encore aucun bloc.</p><?php endif; ?>
  <?php foreach ($blocs as $i => $x): $o = options_bloc($x);
    $nomType = $x['type'] === 'module' ? (MODULES[$o['module'] ?? ''] ?? 'Élément automatique') : (TYPES_BLOCS[$x['type']] ?? $x['type']);
    $resume = trim(strip_tags(str_replace('<', ' <', (string)$x['contenu']))); ?>
  <div class="cadre ligne-art ligne-bloc<?= $x['actif'] ? '' : ' masque' ?>">
    <form method="post" class="ordre"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
      <button name="monter" value="1" title="Monter" aria-label="Monter"<?= $i === 0 ? ' disabled' : '' ?>>↑</button><button name="descendre" value="1" title="Descendre" aria-label="Descendre"<?= $i === count($blocs) - 1 ? ' disabled' : '' ?>>↓</button></form>
    <div><strong><?= h($x['titre'] ?: $nomType) ?></strong> <span class="etiquette"><?= h($nomType) ?></span><?= $x['actif'] ? '' : '<span class="etiquette gris">Masqué</span>' ?>
      <?php if ($resume !== ''): ?><span class="resume-bloc"><?= h(mb_substr($resume, 0, 160)) ?></span><?php endif; ?></div>
    <div class="actions">
      <a class="btn btn-bleu btn-petit" href="<?= h($self) ?>&id=<?= (int)$x['id'] ?>">Modifier</a>
      <form method="post"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="lien" name="basculer" value="1"><?= $x['actif'] ? 'Masquer' : 'Afficher' ?></button></form>
      <form method="post"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="lien" name="dupliquer" value="1">Dupliquer</button></form>
      <form method="post" onsubmit="return confirm('Supprimer définitivement ce bloc ?')"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="lien" name="suppr" value="1">Supprimer</button></form>
    </div>
  </div>
  <?php endforeach; ?>
  <form method="post" class="form cadre" style="margin-top:24px">
    <h2>Ajouter un bloc</h2><?= champ_csrf() ?><input type="hidden" name="ajouter" value="1">
    <label>Type de bloc <select name="type" required><option value="">Choisir…</option>
      <optgroup label="Contenu à rédiger"><?php foreach (TYPES_BLOCS as $k => $l) if ($k !== 'module') echo '<option value="' . h($k) . '">' . h($l) . '</option>'; ?></optgroup>
      <optgroup label="Éléments automatiques"><?php foreach (MODULES as $k => $l) echo '<option value="module:' . h($k) . '">' . h($l) . '</option>'; ?></optgroup>
    </select></label>
    <div><button class="btn btn-rouge" type="submit">Ajouter en bas de la page</button></div>
    <p class="aide">Pour insérer des images, des vidéos ou des tableaux, ajoutez un bloc « Texte libre » et utilisez les boutons de l’éditeur. Les flèches ↑ ↓ changent l’ordre des blocs.</p>
  </form>
<?php endif; ?>
<?php admin_fin(); ?>
