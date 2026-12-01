<?php
/*
 * Réglages du site modifiables depuis l'administration.
 * Les valeurs de config.php servent de valeurs de départ ; dès qu'un réglage est enregistré
 * dans l'administration, c'est la valeur de la base qui s'applique.
 */

function reglages_defaut(string $cle): array {
  if ($cle === 'site') {
    $exp = defined('EXPERTS') ? EXPERTS : [];
    return [
      'email' => defined('MAIL_CGA') ? MAIL_CGA : 'contact@cgandp.com',
      'whatsapp' => defined('WHATSAPP') ? WHATSAPP : '',
      'whatsapp_actif' => 1,
      'whatsapp_message' => 'Bonjour CGA NDP',
      'agences' => [
        ['ville' => 'Yaoundé', 'titre' => 'Siège 1 – Yaoundé', 'adresse' => 'À droite de la mairie d’Efoulan (Yaoundé 3)', 'tels' => ['+237 693 280 566', '+237 671 041 195'], 'carte' => ''],
        ['ville' => 'Douala', 'titre' => 'Siège 2 – Douala', 'adresse' => 'Entrée face hôpital général, à côté de l’école primaire GRATEL', 'tels' => ['+237 694 463 940'], 'carte' => ''],
      ],
      'reseaux' => array_merge(['Facebook' => null, 'LinkedIn' => null, 'Instagram' => null, 'YouTube' => null, 'TikTok' => null], defined('SOCIAL') ? SOCIAL : []),
      'cotisation_min' => defined('COTISATION_MIN_FCFA') ? COTISATION_MIN_FCFA : 25000,
      'president' => defined('PRESIDENT_NOM') ? PRESIDENT_NOM : '',
      'logo' => 'assets/logo-cga-ndp.jpg',
      'icone' => 'assets/icone.jpg',
      'logo_alt' => 'CGA NDP – Centre de gestion agréé MINFI, Nouvelle Dynamique Pour le Progrès',
      'marque' => 'CGA NDP',
      'pied_presentation' => 'Centre de Gestion Agréé MINFI, Nouvelle Dynamique Pour le Progrès.',
      'pied_arrete' => 'Arrêté n° 00000643/MINFI/DGI/LRI/CSR du 07 août 2023.',
      'pied_activites' => 'Gestion comptable, administrative et fiscale, audit, montage DAO, organisation des entreprises, formations.',
      'pied_mention' => 'Centre de Gestion Agréé NDP',
      'description' => 'CGA NDP, centre de gestion agréé MINFI à Yaoundé et Douala : suivi fiscal, suivi comptable, accompagnement administratif et conseil.',
      'flottant' => ['actif' => 1, 'gros' => '−50 %', 'texte' => 'sur l’IGS et le droit de licence en adhérant au CGA', 'bouton' => 'Prendre rendez-vous', 'lien' => 'rendez-vous.php'],
      'motifs_rdv' => ['Adhésion au CGA', 'Suivi fiscal', 'Suivi ou assistance comptable', 'Tenue comptable', 'Accompagnement administratif', 'Autre demande'],
      'document' => [
        'fichier' => defined('LEAD_PDF') ? LEAD_PDF : 'ressources/calendrier-fiscal-2026.pdf',
        'message_whatsapp' => 'Bonjour CGA NDP, je souhaite recevoir le calendrier fiscal 2026 et la check-list des pièces d’adhésion.',
      ],
      'encadrement' => [
        ['titre' => 'Direction du CGA NDP', 'nom' => '{{president}}', 'texte' => 'Président. Il dirige la structure dans sa stratégie.', 'ref1' => '', 'ref2' => ''],
        ['titre' => 'Expert-comptable agréé CEMAC', 'nom' => (string)($exp['comptable']['nom'] ?? ''), 'texte' => 'Un appui technique pour le volet comptable.',
          'ref1' => !empty($exp['comptable']['agrement_cemac']) ? 'Agrément CEMAC : ' . $exp['comptable']['agrement_cemac'] : '',
          'ref2' => !empty($exp['comptable']['ordre']) ? 'Inscription à l’ordre national : ' . $exp['comptable']['ordre'] : ''],
        ['titre' => 'Conseil fiscal agréé', 'nom' => (string)($exp['fiscal']['nom'] ?? ''), 'texte' => 'Un appui technique pour le volet fiscal.',
          'ref1' => !empty($exp['fiscal']['agrement_cemac']) ? 'Agrément CEMAC : ' . $exp['fiscal']['agrement_cemac'] : '',
          'ref2' => !empty($exp['fiscal']['ordre']) ? 'Inscription à l’ordre national : ' . $exp['fiscal']['ordre'] : ''],
      ],
      'site_url' => defined('SITE_URL') ? SITE_URL : 'https://cgandp.com/',
    ];
  }
  if ($cle === 'simulateur') {
    $bareme = defined('IGS_BAREME') ? IGS_BAREME : [[500000, 20000], [1000000, 30000], [1500000, 40000], [2000000, 50000], [2500000, 60000], [5000000, 150000], [10000000, 300000], [20000000, 500000], [30000000, 1000000], [50000000, 2000000]];
    return [
      'titre' => 'Calculez votre IGS, votre droit de licence et votre économie',
      'bareme' => $bareme,
      'activites' => [
        ['libelle' => 'Commerciale, industrielle, artisanale ou agropastorale', 'plafond' => defined('IGS_PLAFOND_ACTIVITES') ? IGS_PLAFOND_ACTIVITES : 50000000],
        ['libelle' => 'Profession libérale', 'plafond' => defined('IGS_PLAFOND_LIBERALES') ? IGS_PLAFOND_LIBERALES : 30000000],
      ],
      'abattement' => defined('ABATTEMENT_CGA') ? ABATTEMENT_CGA * 100 : 50,
      'licence_actif' => 1,
      'licence_alcool' => defined('LICENCE_ALCOOL') ? LICENCE_ALCOOL : 2,
      'licence_non_alcool' => defined('LICENCE_NON_ALCOOL') ? LICENCE_NON_ALCOOL : 1,
      'licence_regle' => 'plus_eleve',
      'licence_abattue' => 1,
      'classes_representation' => defined('IGS_CLASSES_REPRESENTATION') ? IGS_CLASSES_REPRESENTATION : 7,
      'cotisation_afficher' => 1,
      'libelles' => [
        'activite' => 'Votre activité',
        'ca_alcool' => 'Chiffre d’affaires annuel hors taxes des boissons alcoolisées, en FCFA',
        'ca_non_alcool' => 'Chiffre d’affaires annuel hors taxes des boissons non alcoolisées, en FCFA',
        'ca_autres' => 'Chiffre d’affaires annuel hors taxes des autres activités, en FCFA',
        'attente' => 'Saisissez vos chiffres d’affaires pour voir votre classe et votre économie.',
        'reel' => 'Avec un chiffre d’affaires total de {ca}, votre entreprise relève du <strong>régime du réel</strong> et non de l’IGS (seuil : {seuil}). Demandez un rendez-vous pour étudier votre situation.',
        'ligne_ca' => 'Chiffre d’affaires total : <strong>{ca}</strong>, classe <strong>{classe}</strong> sur {nb_classes}.',
        'ligne_igs' => 'IGS : <strong>{igs}</strong> sans adhésion, <strong>{igs_cga}</strong> avec l’adhésion au CGA.',
        'ligne_licence' => 'Droit de licence ({type}, {multiplicateur} fois l’IGS) : <strong>{licence}</strong> sans adhésion, <strong>{licence_cga}</strong> avec l’adhésion.',
        'ligne_total' => 'Total : <strong>{total}</strong> sans adhésion, <strong>{total_cga}</strong> avec l’adhésion. Économie : <strong>{economie}</strong> par an.',
        'type_alcool' => 'boissons alcoolisées',
        'type_non_alcool' => 'boissons non alcoolisées',
        'type_deux' => 'boissons alcoolisées et non alcoolisées',
        'representation' => 'En plus de l’abattement, l’adhésion vous apporte la représentation face aux impôts et à la mairie.',
        'cotisation' => 'Adhésion annuelle à partir de <strong>{cotisation} FCFA</strong> : comparez ce coût avec votre économie.',
      ],
      'note' => '<p class="note">L’IGS est calculé sur le chiffre d’affaires total, selon le barème en {nb_classes} classes (article C 40 de la loi portant fiscalité locale). Pour un adhérent d’un centre de gestion agréé, il est réduit de {abattement} %, et le droit de licence se calcule sur cet IGS réduit : {licence_alcool} fois son montant pour les boissons alcoolisées, {licence_non_alcool} fois pour les boissons non alcoolisées, le plus élevé seulement si les deux sont vendues. Estimation indicative.</p>',
    ];
  }
  return [];
}

function reglage(string $cle): array {
  static $cache = [];
  if (!isset($cache[$cle])) {
    $v = null;
    try { $q = db()->prepare('SELECT valeur FROM parametres WHERE cle = ?'); $q->execute([$cle]); $j = $q->fetchColumn(); if ($j !== false) $v = json_decode($j, true); } catch (Throwable $e) {}
    $cache[$cle] = is_array($v) ? array_replace(reglages_defaut($cle), $v) : reglages_defaut($cle);
  }
  return $cache[$cle];
}

/** Enregistre un réglage et garde l'ancienne version dans l'historique. */
function enregistrer_reglage(string $cle, array $valeur, bool $historiser = true): void {
  $p = db();
  if ($historiser) {
    $q = $p->prepare('SELECT valeur FROM parametres WHERE cle = ?'); $q->execute([$cle]); $ancien = $q->fetchColumn();
    // premier enregistrement : on garde les valeurs d'origine (config.php) comme première version
    if ($ancien === false) $ancien = json_encode(reglages_defaut($cle), JSON_UNESCAPED_UNICODE);
    $p->prepare('INSERT INTO parametres_historique (cle, valeur) VALUES (?, ?)')->execute([$cle, $ancien]);
  }
  $p->prepare('DELETE FROM parametres WHERE cle = ?')->execute([$cle]);
  $p->prepare('INSERT INTO parametres (cle, valeur) VALUES (?, ?)')->execute([$cle, json_encode($valeur, JSON_UNESCAPED_UNICODE)]);
}

function site(string $c) { $s = reglage('site'); return $s[$c] ?? null; }

/** Agences sous la forme [ville => [titre, adresse, tels]] (compatibilité avec l'ancien code). */
function agences(): array {
  $o = [];
  foreach ((array)site('agences') as $a) if (!empty($a['ville'])) $o[$a['ville']] = $a + ['tels' => [], 'titre' => $a['ville'], 'adresse' => ''];
  return $o;
}

function nom_president(): string {
  try { $pn = db()->query("SELECT nom FROM equipe WHERE actif = 1 AND role LIKE 'Président%' ORDER BY ordre, id LIMIT 1")->fetchColumn(); } catch (Throwable $e) { $pn = false; }
  return $pn ?: (string)site('president');
}

/** Remplace les mots-clés {{...}} dans les textes du site. */
function jetons(string $s): string {
  if (strpos($s, '{{') === false) return $s;
  $sim = reglage('simulateur');
  $r = [
    '{{cotisation_min}}' => number_format((float)site('cotisation_min'), 0, ',', ' '),
    '{{abattement}}' => rtrim(rtrim(number_format((float)$sim['abattement'], 2, ',', ''), '0'), ','),
    '{{classes_representation}}' => (string)(int)$sim['classes_representation'],
    '{{nb_classes}}' => (string)count($sim['bareme']),
    '{{annee}}' => date('Y'),
    '{{email}}' => h((string)site('email')),
  ];
  if (strpos($s, '{{president}}') !== false) $r['{{president}}'] = h(nom_president());
  return strtr($s, $r);
}
