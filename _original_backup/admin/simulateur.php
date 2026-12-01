<?php
require __DIR__ . '/../inc/admin.php';
exiger_admin();
$msg = ''; $err = '';
function nombre($v): ?float {
  $s = str_replace([' ', "\u{00A0}", "\u{202F}"], '', (string)$v); $s = str_replace(',', '.', $s);
  return is_numeric($s) ? (float)$s : null;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) $err = 'La session a expiré. Rechargez la page et réessayez.';
  elseif (isset($_POST['restaurer'])) {
    $q = db()->prepare("SELECT valeur FROM parametres_historique WHERE id = ? AND cle = 'simulateur'"); $q->execute([(int)$_POST['restaurer']]); $v = $q->fetchColumn();
    if ($v && is_array($a = json_decode($v, true))) { enregistrer_reglage('simulateur', $a); header('Location: simulateur.php?restaure=1'); exit; }
    $err = 'Version introuvable.';
  } elseif (isset($_POST['defaut'])) {
    enregistrer_reglage('simulateur', reglages_defaut('simulateur')); header('Location: simulateur.php?restaure=2'); exit;
  } else {
    $s = reglage('simulateur'); $e = [];
    $s['titre'] = post_txt('titre', 200) ?: $s['titre'];
    // barème
    $bar = [];
    foreach (lignes($_POST['bareme'] ?? []) as $i => $l) {
      $p = nombre($l['plafond'] ?? ''); $m = nombre($l['montant'] ?? '');
      if (($l['plafond'] ?? '') === '' && ($l['montant'] ?? '') === '') continue;
      if ($p === null || $p <= 0 || $m === null || $m < 0) { $e[] = 'Classe ' . ($i + 1) . ' du barème : saisissez un plafond positif et un montant (0 ou plus).'; continue; }
      $bar[] = [$p, $m];
    }
    for ($i = 1; $i < count($bar); $i++) if ($bar[$i][0] <= $bar[$i - 1][0]) $e[] = 'Le barème doit aller du plus petit au plus grand chiffre d’affaires (classe ' . ($i + 1) . ').';
    if (!$bar) $e[] = 'Le barème doit contenir au moins une classe.';
    // activités
    $act = [];
    foreach (lignes($_POST['activites'] ?? []) as $l) {
      $lib = post_txt('libelle', 200, $l); $p = nombre($l['plafond'] ?? '');
      if ($lib === '') continue;
      if ($p === null || $p < 0) { $e[] = 'Activité « ' . $lib . ' » : plafond invalide (0 = pas de plafond).'; continue; }
      $act[] = ['libelle' => $lib, 'plafond' => $p];
    }
    if (!$act) $e[] = 'Indiquez au moins un type d’activité.';
    $ab = nombre($_POST['abattement'] ?? ''); if ($ab === null || $ab < 0 || $ab > 100) $e[] = 'L’abattement doit être un pourcentage entre 0 et 100.';
    $la = nombre($_POST['licence_alcool'] ?? ''); $ln = nombre($_POST['licence_non_alcool'] ?? '');
    if ($la === null || $la < 0 || $ln === null || $ln < 0) $e[] = 'Les multiplicateurs du droit de licence doivent être des nombres positifs.';
    $cot = nombre($_POST['cotisation_min'] ?? '');
    if ($e) $err = implode(' ', $e);
    else {
      $s['bareme'] = $bar; $s['activites'] = $act; $s['abattement'] = $ab;
      $s['licence_actif'] = isset($_POST['licence_actif']) ? 1 : 0; $s['licence_alcool'] = $la; $s['licence_non_alcool'] = $ln;
      $s['licence_regle'] = ($_POST['licence_regle'] ?? '') === 'cumul' ? 'cumul' : 'plus_eleve'; $s['licence_abattue'] = isset($_POST['licence_abattue']) ? 1 : 0;
      $s['classes_representation'] = max(0, (int)($_POST['classes_representation'] ?? 0)); $s['cotisation_afficher'] = isset($_POST['cotisation_afficher']) ? 1 : 0;
      foreach (array_keys($s['libelles']) as $k) if (isset($_POST['lib'][$k])) $s['libelles'][$k] = html_court(mb_substr(trim((string)$_POST['lib'][$k]), 0, 600));
      $s['note'] = post_riche('note');
      enregistrer_reglage('simulateur', $s);
      if ($cot !== null && $cot >= 0) { $site = reglage('site'); $site['cotisation_min'] = $cot; enregistrer_reglage('site', $site, false); }
      header('Location: simulateur.php?ok=1'); exit;
    }
  }
}
if (isset($_GET['ok'])) $msg = 'Paramètres du simulateur enregistrés. Ils s’appliquent immédiatement sur le site.';
if (isset($_GET['restaure'])) $msg = $_GET['restaure'] === '2' ? 'Valeurs d’origine rétablies.' : 'Version précédente rétablie.';
$s = reglage('simulateur'); $L = $s['libelles'];
$fmt = function ($n) { return rtrim(rtrim(number_format((float)$n, 2, ',', ' '), '0'), ','); };
$hist = db()->query("SELECT id, sauve_le FROM parametres_historique WHERE cle = 'simulateur' ORDER BY id DESC LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);
admin_debut('Simulateur IGS', ['admin.js']);
$libs = [
  'activite' => 'Libellé du choix de l’activité', 'ca_alcool' => 'Libellé : CA des boissons alcoolisées', 'ca_non_alcool' => 'Libellé : CA des boissons non alcoolisées', 'ca_autres' => 'Libellé : CA des autres activités',
  'attente' => 'Message avant saisie', 'reel' => 'Message « régime du réel » — {ca} = CA saisi, {seuil} = plafond',
  'ligne_ca' => 'Ligne 1 du résultat — {ca}, {classe}, {nb_classes}', 'ligne_igs' => 'Ligne 2 — {igs}, {igs_cga}', 'ligne_licence' => 'Ligne 3 (droit de licence) — {type}, {multiplicateur}, {licence}, {licence_cga}',
  'ligne_total' => 'Ligne 4 — {total}, {total_cga}, {economie}', 'type_alcool' => 'Nom du type : alcoolisées', 'type_non_alcool' => 'Nom du type : non alcoolisées', 'type_deux' => 'Nom du type : les deux (règle « cumul »)',
  'representation' => 'Message pour les petites classes (représentation)', 'cotisation' => 'Phrase sur la cotisation — {cotisation}',
];
?>
<h1>Simulateur IGS et droit de licence</h1>
<p class="intro">Tous les paramètres du calcul affiché sur le site. Chaque enregistrement conserve la version précédente : vous pouvez revenir en arrière à tout moment.</p>
<?= messages($msg, $err) ?>
<form method="post" class="form cadre suivi">
  <?= champ_csrf() ?>
  <?= champ_texte('titre', $s['titre'], 'Titre de la section', 200) ?>

  <fieldset class="repeteur bareme-rep"><legend>Barème de l’IGS</legend>
    <p class="aide">Une ligne par classe, du plus petit au plus grand chiffre d’affaires. Chaque classe s’applique jusqu’au plafond indiqué (exclu). La classe 1 part de 0. Saisissez les montants en FCFA, avec ou sans espaces.</p>
    <div class="rep-liste">
    <?php $prec = 0; foreach ($s['bareme'] as $i => $l): ?>
      <div class="rep-ligne"><div class="rep-outils"><span class="num-classe"></span><button type="button" data-rep="haut">↑</button><button type="button" data-rep="bas">↓</button><button type="button" data-rep="suppr">Retirer</button></div>
        <div class="trois-champs"><label>CA à partir de <input value="<?= h($fmt($prec)) ?>" disabled></label>
        <label>CA strictement inférieur à <input name="bareme[<?= $i ?>][plafond]" value="<?= h($fmt($l[0])) ?>" inputmode="numeric" required></label>
        <label>IGS annuel (sans abattement) <input name="bareme[<?= $i ?>][montant]" value="<?= h($fmt($l[1])) ?>" inputmode="numeric" required></label></div></div>
    <?php $prec = $l[0]; endforeach; ?>
    </div>
    <template><div class="rep-ligne"><div class="rep-outils"><span class="num-classe"></span><button type="button" data-rep="haut">↑</button><button type="button" data-rep="bas">↓</button><button type="button" data-rep="suppr">Retirer</button></div>
      <div class="trois-champs"><label>CA à partir de <input value="(plafond de la classe précédente)" disabled></label><label>CA strictement inférieur à <input name="bareme[__i__][plafond]" inputmode="numeric" required></label><label>IGS annuel (sans abattement) <input name="bareme[__i__][montant]" inputmode="numeric" required></label></div></div></template>
    <p><button type="button" class="btn btn-clair-b btn-petit rep-ajouter">Ajouter une classe</button></p>
  </fieldset>

  <fieldset class="repeteur"><legend>Types d’activité et seuil du régime du réel</legend>
    <p class="aide">Au-delà du plafond (chiffre d’affaires total), le simulateur indique que l’entreprise relève du régime du réel. Mettez 0 pour ne pas appliquer de plafond.</p>
    <div class="rep-liste">
    <?php foreach ($s['activites'] as $i => $a): ?>
      <div class="rep-ligne"><div class="rep-outils"><button type="button" data-rep="haut">↑</button><button type="button" data-rep="bas">↓</button><button type="button" data-rep="suppr">Retirer</button></div>
        <div class="deux-champs"><label>Libellé <input name="activites[<?= $i ?>][libelle]" value="<?= h($a['libelle']) ?>" maxlength="200"></label><label>Plafond de chiffre d’affaires (FCFA) <input name="activites[<?= $i ?>][plafond]" value="<?= h($fmt($a['plafond'])) ?>" inputmode="numeric"></label></div></div>
    <?php endforeach; ?>
    </div>
    <template><div class="rep-ligne"><div class="rep-outils"><button type="button" data-rep="haut">↑</button><button type="button" data-rep="bas">↓</button><button type="button" data-rep="suppr">Retirer</button></div><div class="deux-champs"><label>Libellé <input name="activites[__i__][libelle]" maxlength="200"></label><label>Plafond de chiffre d’affaires (FCFA) <input name="activites[__i__][plafond]" inputmode="numeric" value="0"></label></div></div></template>
    <p><button type="button" class="btn btn-clair-b btn-petit rep-ajouter">Ajouter un type d’activité</button></p>
  </fieldset>

  <fieldset><legend>Abattement et droit de licence</legend>
    <div class="trois-champs">
      <label>Abattement des adhérents du CGA (%) <input name="abattement" value="<?= h($fmt($s['abattement'])) ?>" inputmode="decimal" required></label>
      <label>Classes concernées par la représentation <small class="aide">Message affiché pour les classes 1 à N (0 = jamais)</small><input type="number" min="0" max="50" name="classes_representation" value="<?= (int)$s['classes_representation'] ?>"></label>
      <label>Cotisation d’adhésion minimale (FCFA) <input name="cotisation_min" value="<?= h($fmt(site('cotisation_min'))) ?>" inputmode="numeric"></label>
    </div>
    <?= champ_case('cotisation_afficher', $s['cotisation_afficher'], 'Afficher la phrase sur la cotisation sous le résultat') ?>
    <?= champ_case('licence_actif', $s['licence_actif'], 'Calculer aussi le droit de licence (affiche les champs « boissons »)') ?>
    <div class="trois-champs">
      <label>Multiplicateur : boissons alcoolisées <small class="aide">Droit de licence = multiplicateur × IGS</small><input name="licence_alcool" value="<?= h($fmt($s['licence_alcool'])) ?>" inputmode="decimal"></label>
      <label>Multiplicateur : boissons non alcoolisées <small class="aide">&nbsp;</small><input name="licence_non_alcool" value="<?= h($fmt($s['licence_non_alcool'])) ?>" inputmode="decimal"></label>
      <?= champ_choix('licence_regle', $s['licence_regle'], ['plus_eleve' => 'Seul le droit le plus élevé est dû', 'cumul' => 'Les deux droits s’additionnent'], 'Si l’entreprise vend les deux types de boissons') ?>
    </div>
    <?= champ_case('licence_abattue', $s['licence_abattue'], 'Pour l’adhérent, le droit de licence est calculé sur l’IGS après abattement') ?>
  </fieldset>

  <fieldset><legend>Textes affichés</legend>
    <p class="aide">Les mots entre accolades sont remplacés par les montants calculés. Vous pouvez utiliser &lt;strong&gt;…&lt;/strong&gt; pour mettre en gras.</p>
    <?php foreach ($libs as $k => $lib): ?>
      <label><?= h($lib) ?><?= in_array($k, ['reel', 'ligne_licence', 'ligne_total', 'cotisation', 'representation', 'attente'], true) ? '<textarea name="lib[' . h($k) . ']" rows="2">' . h($L[$k] ?? '') . '</textarea>' : '<input name="lib[' . h($k) . ']" value="' . h($L[$k] ?? '') . '" maxlength="600">' ?></label>
    <?php endforeach; ?>
    <?= champ_riche('note', $s['note'], 'Note explicative sous le simulateur', 120, 'Mots-clés : {nb_classes}, {abattement}, {licence_alcool}, {licence_non_alcool}, {classes_representation}, {cotisation}. Citez ici le texte de loi applicable.') ?>
  </fieldset>
  <div class="barre-actions"><button class="btn btn-bleu" type="submit">Enregistrer les paramètres</button> <a href="../index.php#simulateur" target="_blank" rel="noopener">Voir sur le site</a></div>
</form>

<h2 class="sous" style="margin-top:36px">Essayer le simulateur (paramètres enregistrés)</h2>
<div class="apercu-sim"><?= simulateur_html(['fond' => 'blanc', 'ancre' => null], ['serre' => 1], '../') ?></div>

<h2 class="sous" style="margin-top:36px">Versions précédentes</h2>
<?php if (!$hist): ?><p>Aucune version précédente pour le moment.</p><?php endif; ?>
<?php foreach ($hist as $hv): ?>
  <form method="post" class="cadre ligne-art" onsubmit="return confirm('Rétablir les paramètres tels qu’ils étaient avant cet enregistrement ?')"><?= champ_csrf() ?>
    <span>Version remplacée le <?= h(date('d/m/Y à H:i', strtotime($hv['sauve_le']))) ?></span><button class="lien" name="restaurer" value="<?= (int)$hv['id'] ?>">Rétablir cette version</button></form>
<?php endforeach; ?>
<form method="post" onsubmit="return confirm('Remettre toutes les valeurs d’origine (celles de config.php) ? La version actuelle restera dans l’historique.')" style="margin-top:12px"><?= champ_csrf() ?><button class="lien" name="defaut" value="1">Revenir aux valeurs d’origine</button></form>
<?php admin_fin(); ?>
