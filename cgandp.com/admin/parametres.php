<?php
require __DIR__ . '/../inc/admin.php';
require __DIR__ . '/../inc/medias.php';
exiger_admin();
$msg = ''; $err = '';
$s = reglage('site');
$trop = $_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
if ($trop) $err = 'Fichier trop lourd pour l’hébergement (limite : ' . taille_lisible(limite_envoi()) . ').';
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) $err = 'La session a expiré. Rechargez la page et réessayez.';
  elseif (isset($_POST['mdp'])) {
    $a = (string)($_POST['actuel'] ?? ''); $n = (string)($_POST['nouveau'] ?? ''); $c = (string)($_POST['confirmation'] ?? '');
    if (!admin_mot_de_passe_ok($a)) $err = 'Le mot de passe actuel est incorrect.';
    elseif (mb_strlen($n) < 10) $err = 'Le nouveau mot de passe doit contenir au moins 10 caractères.';
    elseif ($n !== $c) $err = 'Les deux saisies du nouveau mot de passe sont différentes.';
    else { enregistrer_reglage('admin', ['hash' => password_hash($n, PASSWORD_DEFAULT), 'change_le' => date('Y-m-d H:i')], false); $msg = 'Mot de passe modifié. Utilisez-le à votre prochaine connexion.'; }
  } elseif (isset($_POST['document'])) {
    $doc = (array)$s['document'];
    if (isset($_POST['retirer_doc'])) { if (strpos((string)$doc['fichier'], 'ressources/') === 0) @unlink(__DIR__ . '/../' . $doc['fichier']); $doc['fichier'] = ''; $msg = 'Document retiré : les visiteurs seront dirigés vers WhatsApp.'; }
    $f = $_FILES['fichier'] ?? null;
    if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
      $mime = $f['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : '';
      $ext = ['application/pdf' => 'pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx', 'application/zip' => 'zip'][$mime] ?? null;
      if ($f['error'] !== UPLOAD_ERR_OK) $err = 'Envoi refusé : ' . erreur_envoi((int)$f['error']) . '.';
      elseif (!$ext) $err = 'Format non accepté : envoyez un PDF (ou Word, Excel, ZIP).';
      else {
        $nom = 'document-' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (move_uploaded_file($f['tmp_name'], __DIR__ . '/../ressources/' . $nom)) {
          if (strpos((string)$doc['fichier'], 'ressources/') === 0 && is_file(__DIR__ . '/../' . $doc['fichier'])) @unlink(__DIR__ . '/../' . $doc['fichier']);
          $doc['fichier'] = 'ressources/' . $nom; $msg = 'Document mis en ligne.';
        } else $err = 'Impossible d’écrire dans le dossier « ressources » : vérifiez ses droits (755).';
      }
    }
    $doc['nom'] = preg_replace('/[^A-Za-z0-9._-]/', '-', post_txt('nom_doc', 120));
    $doc['message_whatsapp'] = post_txt('message_whatsapp', 400);
    $s['document'] = $doc; enregistrer_reglage('site', $s);
    if (!$msg && !$err) $msg = 'Réglages du document enregistrés.';
  } else {
    foreach (['email' => 160, 'whatsapp' => 30, 'whatsapp_message' => 300, 'marque' => 60, 'logo_alt' => 250, 'description' => 300, 'pied_presentation' => 300, 'pied_arrete' => 300, 'pied_activites' => 400, 'pied_mention' => 200, 'president' => 120, 'site_url' => 200] as $k => $m) $s[$k] = post_txt($k, $m);
    if (!filter_var($s['email'], FILTER_VALIDATE_EMAIL)) $err = 'L’adresse e-mail de réception n’est pas valide.';
    $s['whatsapp'] = preg_replace('/[^0-9]/', '', $s['whatsapp']);
    $s['whatsapp_actif'] = isset($_POST['whatsapp_actif']) ? 1 : 0;
    $s['logo'] = post_media('logo') ?: 'assets/logo-cga-ndp.jpg'; $s['icone'] = post_media('icone') ?: 'assets/icone.jpg';
    $s['agences'] = [];
    foreach (lignes($_POST['agences'] ?? []) as $a) {
      $ville = post_txt('ville', 40, $a); if ($ville === '') continue;
      $carte = trim((string)($a['carte'] ?? ''));
      if (preg_match('~src="([^"]+)"~', $carte, $m)) $carte = html_entity_decode($m[1]);
      $carte = $carte !== '' && iframe_autorisee($carte) ? $carte : '';
      if (trim((string)($a['carte'] ?? '')) !== '' && !$carte) $err = 'Le plan de « ' . $ville . ' » n’a pas été reconnu : collez le code « Intégrer une carte » de Google Maps.';
      $s['agences'][] = ['ville' => $ville, 'titre' => post_txt('titre', 120, $a) ?: $ville, 'adresse' => post_txt('adresse', 400, $a),
        'tels' => array_values(array_filter(array_map('trim', preg_split('/\R/', post_txt('tels', 400, $a))))), 'carte' => $carte];
    }
    $res = [];
    foreach ((array)($_POST['reseaux'] ?? []) as $k => $u) { $u = trim((string)$u); $res[mb_substr((string)$k, 0, 30)] = preg_match('#^https?://#i', $u) ? mb_substr($u, 0, 300) : null; }
    $s['reseaux'] = $res;
    $s['flottant'] = ['actif' => isset($_POST['fl_actif']) ? 1 : 0, 'gros' => post_txt('fl_gros', 20), 'texte' => post_txt('fl_texte', 120), 'bouton' => post_txt('fl_bouton', 60), 'lien' => post_txt('fl_lien', 250)];
    $s['motifs_rdv'] = array_values(array_filter(array_map(function ($x) { return mb_substr(trim($x), 0, 80); }, preg_split('/\R/', (string)($_POST['motifs_rdv'] ?? '')))));
    if (!$s['motifs_rdv']) $s['motifs_rdv'] = ['Autre demande'];
    $s['encadrement'] = array_map(function ($c) { return ['titre' => post_txt('titre', 120, $c), 'nom' => post_txt('nom', 160, $c), 'texte' => post_txt('texte', 300, $c), 'ref1' => post_txt('ref1', 200, $c), 'ref2' => post_txt('ref2', 200, $c)]; }, lignes($_POST['encadrement'] ?? []));
    if (!$s['agences']) $err = 'Gardez au moins une agence.';
    if (!$err) { enregistrer_reglage('site', $s); header('Location: parametres.php?ok=1'); exit; }
  }
}
if (isset($_GET['ok'])) $msg = 'Paramètres enregistrés.';
$doc = (array)$s['document']; $docOk = ($doc['fichier'] ?? '') !== '' && is_file(__DIR__ . '/../' . $doc['fichier']);
admin_debut('Paramètres du site', ['admin.js']);
$rep = function (string $nom, array $lignes, callable $f, string $aj, string $leg, string $aide = '', string $id = '') {
  $l = function ($c) { return '<div class="rep-ligne"><div class="rep-outils"><button type="button" data-rep="haut">↑</button><button type="button" data-rep="bas">↓</button><button type="button" data-rep="suppr">Retirer</button></div>' . $c . '</div>'; };
  $h = '<fieldset class="repeteur"' . ($id ? ' id="' . $id . '"' : '') . '><legend>' . h($leg) . '</legend>' . ($aide ? '<p class="aide">' . h($aide) . '</p>' : '') . '<div class="rep-liste">';
  foreach (array_values($lignes) as $i => $x) $h .= $l($f($nom . '[' . $i . ']', (array)$x));
  return $h . '</div><template>' . $l($f($nom . '[__i__]', [])) . '</template><p><button type="button" class="btn btn-clair-b btn-petit rep-ajouter">' . h($aj) . '</button></p></fieldset>';
};
?>
<h1>Paramètres du site</h1>
<?= messages($msg, $err) ?>
<form method="post" class="form cadre suivi">
  <?= champ_csrf() ?>
  <fieldset><legend>Coordonnées</legend>
    <div class="deux-champs"><?= champ_texte('email', $s['email'], 'E-mail affiché et qui reçoit les demandes', 160, '', true) ?><?= champ_texte('whatsapp', $s['whatsapp'], 'Numéro WhatsApp', 30, 'Format international sans + ni espaces, ex. 237693280566') ?></div>
    <div class="deux-champs"><?= champ_case('whatsapp_actif', $s['whatsapp_actif'], 'Afficher le bouton WhatsApp en bas de l’écran') ?><?= champ_texte('whatsapp_message', $s['whatsapp_message'], 'Message prérempli WhatsApp', 300) ?></div>
  </fieldset>
  <?= $rep('agences', $s['agences'], function ($n, $a) {
    return '<div class="deux-champs">' . champ_texte($n . '[ville]', $a['ville'] ?? '', 'Ville (nom court)', 40) . champ_texte($n . '[titre]', $a['titre'] ?? '', 'Titre affiché (ex. Siège 1 – Yaoundé)', 120) . '</div>'
      . '<div class="deux-champs"><label>Adresse<textarea name="' . h($n) . '[adresse]" rows="2">' . h($a['adresse'] ?? '') . '</textarea></label><label>Téléphones <small class="aide">Un numéro par ligne</small><textarea name="' . h($n) . '[tels]" rows="2">' . h(implode("\n", (array)($a['tels'] ?? []))) . '</textarea></label></div>'
      . '<label>Plan Google Maps (facultatif) <small class="aide">Dans Google Maps : Partager › Intégrer une carte › Copier le code HTML, puis collez-le ici.</small><textarea name="' . h($n) . '[carte]" rows="2">' . h($a['carte'] ?? '') . '</textarea></label>';
  }, 'Ajouter une agence', 'Agences', 'Elles s’affichent en haut du site, dans le pied de page, dans la section « Nos agences » et dans le formulaire de rendez-vous.', 'agences') ?>
  <fieldset><legend>Réseaux sociaux</legend><p class="aide">Collez l’adresse complète (https://…). Laissez vide pour masquer.</p><div class="deux-champs">
    <?php foreach ($s['reseaux'] as $rn => $ru): ?><?= champ_texte('reseaux[' . $rn . ']', (string)$ru, $rn, 300) ?><?php endforeach; ?></div></fieldset>
  <fieldset><legend>Identité et Google</legend>
    <div class="deux-champs"><?= champ_media('logo', $s['logo'], 'Logo (en haut du site)') ?><?= champ_media('icone', $s['icone'], 'Icône de l’onglet du navigateur (carrée)') ?></div>
    <div class="deux-champs"><?= champ_texte('marque', $s['marque'], 'Nom affiché dans le pied de page', 60) ?><?= champ_texte('logo_alt', $s['logo_alt'], 'Description du logo', 250) ?></div>
    <label>Description par défaut pour Google <textarea name="description" rows="2" maxlength="300"><?= h($s['description']) ?></textarea></label>
    <div class="deux-champs"><?= champ_texte('site_url', $s['site_url'], 'Adresse officielle du site', 200) ?><?= champ_texte('president', $s['president'], 'Nom du Président (si aucun membre « Président » dans Équipe)', 120) ?></div>
  </fieldset>
  <fieldset><legend>Pied de page</legend>
    <?= champ_texte('pied_presentation', $s['pied_presentation'], 'Présentation', 300) ?><?= champ_texte('pied_arrete', $s['pied_arrete'], 'Référence de l’agrément', 300) ?>
    <?= champ_texte('pied_activites', $s['pied_activites'], 'Activités', 400) ?><?= champ_texte('pied_mention', $s['pied_mention'], 'Mention sous les coordonnées', 200) ?>
  </fieldset>
  <fieldset><legend>Encart rouge flottant (à droite de l’écran)</legend>
    <?= champ_case('fl_actif', $s['flottant']['actif'] ?? 0, 'Afficher l’encart') ?>
    <div class="deux-champs"><?= champ_texte('fl_gros', $s['flottant']['gros'] ?? '', 'Grand texte', 20) ?><?= champ_texte('fl_texte', $s['flottant']['texte'] ?? '', 'Petit texte', 120) ?><?= champ_texte('fl_bouton', $s['flottant']['bouton'] ?? '', 'Texte du bouton', 60) ?><?= champ_texte('fl_lien', $s['flottant']['lien'] ?? '', 'Adresse du bouton', 250) ?></div>
  </fieldset>
  <fieldset><legend>Formulaire de rendez-vous</legend>
    <label>Motifs proposés <small class="aide">Un motif par ligne</small><textarea name="motifs_rdv" rows="6"><?= h(implode("\n", (array)$s['motifs_rdv'])) ?></textarea></label>
  </fieldset>
  <?= $rep('encadrement', $s['encadrement'], function ($n, $c) {
    return '<div class="deux-champs">' . champ_texte($n . '[titre]', $c['titre'] ?? '', 'Titre de la carte', 120) . champ_texte($n . '[nom]', $c['nom'] ?? '', 'Nom (ou {{president}})', 160) . '</div>' . champ_texte($n . '[texte]', $c['texte'] ?? '', 'Texte', 300)
      . '<div class="deux-champs">' . champ_texte($n . '[ref1]', $c['ref1'] ?? '', 'Référence 1 (ex. Agrément CEMAC : n° …)', 200) . champ_texte($n . '[ref2]', $c['ref2'] ?? '', 'Référence 2 (ex. Inscription à l’ordre : …)', 200) . '</div>';
  }, 'Ajouter une carte', 'Section « Qui pilote le CGA NDP »', '{{president}} affiche automatiquement le nom du membre « Président » de l’équipe.', 'encadrement') ?>
  <div class="barre-actions"><button class="btn btn-bleu" type="submit">Enregistrer les paramètres</button> <a href="../index.php" target="_blank" rel="noopener">Voir le site</a></div>
</form>

<form method="post" enctype="multipart/form-data" class="form cadre" id="document" style="margin-top:28px">
  <h2>Document offert aux visiteurs</h2><?= champ_csrf() ?><input type="hidden" name="document" value="1">
  <p><?= $docOk ? 'Document en ligne : <strong>' . h(basename($doc['fichier'])) . '</strong> (' . h(taille_lisible((int)filesize(__DIR__ . '/../' . $doc['fichier']))) . '). Il est envoyé après le formulaire « Recevoir le document ».' : 'Aucun document en ligne : après le formulaire, le visiteur est dirigé vers WhatsApp avec le message ci-dessous.' ?></p>
  <label><?= $docOk ? 'Remplacer le document' : 'Déposer le document' ?> <small class="aide">PDF de préférence (Word, Excel ou ZIP acceptés). Limite : <?= h(taille_lisible(limite_envoi())) ?>. Le fichier n’est accessible qu’après le formulaire.</small><input type="file" name="fichier" accept=".pdf,.docx,.xlsx,.zip"></label>
  <?= champ_texte('nom_doc', $doc['nom'] ?? '', 'Nom du fichier reçu par le visiteur (facultatif)', 120, 'ex. calendrier-fiscal-2026.pdf') ?>
  <label>Message WhatsApp si aucun document n’est en ligne<textarea name="message_whatsapp" rows="2"><?= h($doc['message_whatsapp'] ?? '') ?></textarea></label>
  <?php if ($docOk): ?><?= champ_case('retirer_doc', false, 'Retirer le document actuel') ?><?php endif; ?>
  <div><button class="btn btn-bleu" type="submit">Enregistrer</button></div>
</form>

<form method="post" class="form cadre" style="margin-top:28px" autocomplete="off">
  <h2>Mot de passe de l’administration</h2><?= champ_csrf() ?><input type="hidden" name="mdp" value="1">
  <div class="trois-champs">
    <label>Mot de passe actuel<input type="password" name="actuel" required autocomplete="current-password"></label>
    <label>Nouveau mot de passe <small class="aide">10 caractères au moins</small><input type="password" name="nouveau" required minlength="10" autocomplete="new-password"></label>
    <label>Confirmez le nouveau<input type="password" name="confirmation" required minlength="10" autocomplete="new-password"></label>
  </div>
  <div><button class="btn btn-bleu" type="submit">Changer le mot de passe</button></div>
  <p class="note">En cas d’oubli : dans phpMyAdmin, supprimez la ligne « admin » de la table « parametres ». Le mot de passe de config.php redevient alors valable.</p>
</form>
<?php admin_fin(); ?>
