<?php
/*
 * Création et mise à niveau de la base. Exécuté seulement quand la version enregistrée
 * est inférieure à SCHEMA_VERSION (et non plus à chaque visite).
 * Version 2 : pages, blocs, services, médiathèque, réglages, historique, journal de connexion.
 */

function table_existe(PDO $p, string $t): bool { return (bool)$p->query("SHOW TABLES LIKE '$t'")->fetchColumn(); }
function colonne_existe(PDO $p, string $t, string $c): bool { return (bool)$p->query("SHOW COLUMNS FROM $t LIKE '$c'")->fetch(); }

function installer_schema(PDO $p): void {
  // ---------- tables d'origine (inchangées) ----------
  $p->exec("CREATE TABLE IF NOT EXISTS rendez_vous (
    id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(120) NOT NULL, entreprise VARCHAR(160), telephone VARCHAR(40) NOT NULL,
    email VARCHAR(160), agence VARCHAR(40) NOT NULL, motif VARCHAR(80) NOT NULL, date_souhaitee DATE, message TEXT,
    statut ENUM('en_attente','confirme','refuse') NOT NULL DEFAULT 'en_attente', creneau VARCHAR(120),
    cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
  $p->exec("CREATE TABLE IF NOT EXISTS articles (
    id INT AUTO_INCREMENT PRIMARY KEY, titre VARCHAR(200) NOT NULL, slug VARCHAR(220) NOT NULL UNIQUE, resume VARCHAR(300),
    contenu MEDIUMTEXT NOT NULL, publie TINYINT(1) NOT NULL DEFAULT 0, publie_le DATETIME NULL,
    cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
  $existeEch = table_existe($p, 'echeances');
  $p->exec("CREATE TABLE IF NOT EXISTS echeances (
    id INT AUTO_INCREMENT PRIMARY KEY, titre VARCHAR(200) NOT NULL, categorie VARCHAR(30) NOT NULL DEFAULT 'Fiscal',
    type ENUM('ponctuelle','mensuelle','annuelle') NOT NULL DEFAULT 'ponctuelle', date_ref DATE NULL, jour TINYINT NULL,
    description VARCHAR(400), actif TINYINT(1) NOT NULL DEFAULT 1) CHARACTER SET utf8mb4");
  $p->exec("CREATE TABLE IF NOT EXISTS temoignages (
    id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(120) NOT NULL, entreprise VARCHAR(160), ville VARCHAR(80),
    texte VARCHAR(700) NOT NULL, accord TINYINT(1) NOT NULL DEFAULT 0, actif TINYINT(1) NOT NULL DEFAULT 0,
    cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
  $p->exec("CREATE TABLE IF NOT EXISTS evenements (
    id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(40) NOT NULL, titre VARCHAR(200) NOT NULL, date_evt DATE NOT NULL, lieu VARCHAR(200),
    description VARCHAR(600), participants INT NULL, inscription TINYINT(1) NOT NULL DEFAULT 0, places INT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1) CHARACTER SET utf8mb4");
  $p->exec("CREATE TABLE IF NOT EXISTS evenement_photos (id INT AUTO_INCREMENT PRIMARY KEY, evenement_id INT NOT NULL, fichier VARCHAR(120) NOT NULL) CHARACTER SET utf8mb4");
  $p->exec("CREATE TABLE IF NOT EXISTS inscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY, evenement_id INT NOT NULL, nom VARCHAR(120) NOT NULL, entreprise VARCHAR(160), telephone VARCHAR(40) NOT NULL,
    email VARCHAR(160), nb TINYINT NOT NULL DEFAULT 1, cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
  $p->exec("CREATE TABLE IF NOT EXISTS leads_telechargements (
    id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(160) NOT NULL, whatsapp VARCHAR(40) NOT NULL, email VARCHAR(160) NULL,
    source VARCHAR(60) NOT NULL DEFAULT 'accueil', cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
  foreach (['fonction', 'secteur'] as $col)
    if (!colonne_existe($p, 'temoignages', $col)) $p->exec("ALTER TABLE temoignages ADD COLUMN $col VARCHAR(120) NULL");
  $existeEq = table_existe($p, 'equipe');
  $p->exec("CREATE TABLE IF NOT EXISTS equipe (
    id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(120) NOT NULL, role VARCHAR(200) NOT NULL, description VARCHAR(500),
    photo VARCHAR(120) NULL, ordre INT NOT NULL DEFAULT 0, actif TINYINT(1) NOT NULL DEFAULT 1) CHARACTER SET utf8mb4");
  if (!$existeEq) {
    $ins = $p->prepare('INSERT INTO equipe (nom, role, description, ordre) VALUES (?,?,?,?)');
    foreach ([
      [defined('PRESIDENT_NOM') ? PRESIDENT_NOM : 'Président', 'Président', 'Dirige la structure dans sa stratégie.', 10],
      ['Annie Claire CHEUFA', 'Directrice exécutive et Responsable administrative et fiscale', 'Coordonne toutes les activités du CGA et gère le côté administratif et fiscal.', 20],
      ['Cyriack Romuald BOYOMO', 'Responsable commercial, marketing, recherche et développement', 'Gère la vente, le marketing traditionnel et digital, la recherche et le développement.', 30],
      ['Richie DJEUMENIE', 'Responsable comptable et financier', 'Gère la comptabilité et les finances du CGA.', 40],
      ['Daveline TCHAHO', 'Chef d’agence Littoral', 'Gère les activités du CGA dans la région du Littoral.', 50],
    ] as $m) $ins->execute($m);
  }
  if (!$existeEch) $p->exec("INSERT INTO echeances (titre, categorie, type, jour, description) VALUES ('Déclaration et paiement de la TVA et des retenues à la source', 'Fiscal', 'mensuelle', 15, 'À déposer et à payer avant le 15 du mois suivant la période concernée.')");

  // ---------- version 2 ----------
  if (!colonne_existe($p, 'articles', 'format')) $p->exec("ALTER TABLE articles ADD COLUMN format VARCHAR(10) NOT NULL DEFAULT 'texte'");
  if (!colonne_existe($p, 'articles', 'image')) $p->exec("ALTER TABLE articles ADD COLUMN image VARCHAR(160) NULL");
  $p->exec("CREATE TABLE IF NOT EXISTS parametres (cle VARCHAR(80) NOT NULL PRIMARY KEY, valeur MEDIUMTEXT NOT NULL, maj_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
  $p->exec("CREATE TABLE IF NOT EXISTS parametres_historique (id INT AUTO_INCREMENT PRIMARY KEY, cle VARCHAR(80) NOT NULL, valeur MEDIUMTEXT NOT NULL, sauve_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
  $p->exec("CREATE TABLE IF NOT EXISTS medias (
    id INT AUTO_INCREMENT PRIMARY KEY, fichier VARCHAR(160) NOT NULL, type VARCHAR(20) NOT NULL, nom VARCHAR(200), alt VARCHAR(250),
    taille INT NULL, largeur INT NULL, hauteur INT NULL, cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
  $p->exec("CREATE TABLE IF NOT EXISTS connexions_echouees (id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(64) NOT NULL, cree_le DATETIME NOT NULL) CHARACTER SET utf8mb4");
  $existePages = table_existe($p, 'pages');
  $p->exec("CREATE TABLE IF NOT EXISTS pages (
    id INT AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(80) NOT NULL UNIQUE, titre_menu VARCHAR(80) NOT NULL, titre_seo VARCHAR(200), description VARCHAR(300),
    fichier VARCHAR(60) NULL, lien VARCHAR(250) NULL, menu TINYINT(1) NOT NULL DEFAULT 0, pied TINYINT(1) NOT NULL DEFAULT 0, bouton TINYINT(1) NOT NULL DEFAULT 0,
    ordre INT NOT NULL DEFAULT 0, actif TINYINT(1) NOT NULL DEFAULT 1, systeme TINYINT(1) NOT NULL DEFAULT 0) CHARACTER SET utf8mb4");
  $p->exec("CREATE TABLE IF NOT EXISTS blocs (
    id INT AUTO_INCREMENT PRIMARY KEY, page_id INT NOT NULL, type VARCHAR(30) NOT NULL, titre VARCHAR(250), contenu MEDIUMTEXT, options MEDIUMTEXT,
    fond VARCHAR(20) NOT NULL DEFAULT 'blanc', ancre VARCHAR(60), ordre INT NOT NULL DEFAULT 0, actif TINYINT(1) NOT NULL DEFAULT 1) CHARACTER SET utf8mb4");
  $existeSvc = table_existe($p, 'services');
  $p->exec("CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(120) NOT NULL UNIQUE, titre VARCHAR(200) NOT NULL, resume VARCHAR(400), contenu MEDIUMTEXT,
    image VARCHAR(160) NULL, options MEDIUMTEXT, ordre INT NOT NULL DEFAULT 0, actif TINYINT(1) NOT NULL DEFAULT 1, maj_le DATETIME NULL) CHARACTER SET utf8mb4");
  if (!$existeSvc) semer_services($p);
  if (!$existePages) semer_pages($p);
  $p->exec("DELETE FROM parametres WHERE cle = 'schema_version'");
  $p->prepare("INSERT INTO parametres (cle, valeur) VALUES ('schema_version', ?)")->execute([(string)SCHEMA_VERSION]);
}

function semer_services(PDO $p): void {
  $liste = function (array $pts) { return '<h2>Ce que nous faisons</h2><ul class="pts"><li>' . implode('</li><li>', $pts) . '</li></ul>'; };
  $ins = $p->prepare('INSERT INTO services (slug, titre, resume, contenu, ordre, actif, maj_le) VALUES (?,?,?,?,?,1,NOW())');
  $ins->execute(['suivi-fiscal', 'Suivi fiscal', 'Nous établissons vos déclarations et nous vous représentons face à l’administration fiscale et à la CNPS.',
    $liste(['Établissement de vos déclarations fiscales', 'Représentation de votre entreprise face à l’administration fiscale', 'Représentation de votre entreprise face à la CNPS', '50 % d’abattement sur l’impôt général synthétique et sur le droit de licence, selon votre situation']), 10]);
  $ins->execute(['suivi-comptable', 'Suivi comptable', 'Nous suivons votre comptabilité pour vérifier qu’elle est correcte et à jour.',
    $liste(['Suivi et assistance comptable : si votre entreprise a un comptable en interne, nous vérifions son travail et nous apportons les corrections nécessaires', 'Tenue comptable : si vous nous confiez votre comptabilité, c’est une prestation à part, définie ensemble dans un cahier des charges']), 20]);
  $ins->execute(['accompagnement-administratif', 'Accompagnement administratif', 'Nous vous accompagnons dans vos démarches administratives.', $liste(['Accompagnement dans les démarches administratives de votre entreprise']), 30]);
  $ins->execute(['conseil', 'Conseil', 'Nous répondons à vos questions fiscales, comptables et administratives.', $liste(['Conseil fiscal', 'Conseil comptable', 'Conseil administratif']), 40]);
}

function semer_pages(PDO $p): void {
  $ip = $p->prepare('INSERT INTO pages (slug, titre_menu, titre_seo, description, fichier, lien, menu, pied, bouton, ordre, actif, systeme) VALUES (?,?,?,?,?,?,?,?,?,?,1,?)');
  $pages = [
    // slug, menu, titre SEO, description, fichier, lien, menu, pied, bouton, ordre, système
    ['accueil', 'Accueil', 'Centre de Gestion Agréé Yaoundé Douala – CGA NDP, abattement 50 % IGS', 'Centre de Gestion Agréé à Yaoundé et Douala : abattement de 50 % sur l’IGS et le droit de licence au Cameroun, suivi fiscal et comptable des PME, accompagnement administratif.', 'index.php', null, 0, 0, 0, 0, 1],
    ['avantages', 'Avantages', null, null, null, 'index.php#avantages', 0, 1, 0, 5, 0],
    ['services', 'Services', 'Nos services – CGA NDP', 'Suivi fiscal, suivi comptable, accompagnement administratif et conseil : les services du CGA NDP à Yaoundé et Douala.', 'services.php', null, 1, 1, 0, 10, 1],
    ['sensibilisation', 'Sensibilisation', 'Sensibilisation et séminaires – CGA NDP', 'Séminaires et descentes de sensibilisation du CGA NDP auprès des contribuables à Yaoundé et Douala.', 'sensibilisation.php', null, 1, 1, 0, 20, 1],
    ['actualites', 'Actualités', 'Actualités fiscales – CGA NDP', 'Actualités fiscales du CGA NDP : loi de finances, échéances et conseils pour les entreprises au Cameroun.', 'blog.php', null, 1, 1, 0, 30, 1],
    ['echeances', 'Échéances', 'Calendrier des échéances fiscales – CGA NDP', 'Calendrier des échéances fiscales et sociales à retenir pour vos déclarations et vos paiements au Cameroun.', 'echeances.php', null, 1, 1, 0, 40, 1],
    ['temoignages', 'Témoignages', 'Témoignages d’adhérents – CGA NDP', 'Témoignages d’entreprises accompagnées par le CGA NDP, centre de gestion agréé à Yaoundé et Douala.', 'temoignages.php', null, 0, 1, 0, 50, 1],
    ['a-propos', 'À propos', 'À propos – CGA NDP', 'Découvrez le CGA NDP, centre de gestion agréé MINFI à Yaoundé et Douala, son équipe dirigeante et ses partenaires techniques agréés.', 'a-propos.php', null, 1, 1, 0, 60, 1],
    ['agences', 'Agences', null, null, null, 'index.php#agences', 0, 1, 0, 70, 0],
    ['rendez-vous', 'Prendre rendez-vous', 'Demander un rendez-vous – CGA NDP', 'Demandez un rendez-vous avec le CGA NDP à Yaoundé ou Douala : adhésion, suivi fiscal, suivi comptable, accompagnement administratif.', 'rendez-vous.php', null, 1, 1, 1, 90, 1],
  ];
  $ids = [];
  foreach ($pages as $x) { $ip->execute($x); $ids[$x[0]] = (int)$p->lastInsertId(); }

  $ib = $p->prepare('INSERT INTO blocs (page_id, type, titre, contenu, options, fond, ancre, ordre, actif) VALUES (?,?,?,?,?,?,?,?,1)');
  $o = 0;
  $b = function (string $page, string $type, ?string $titre, ?string $contenu, array $opt = [], string $fond = 'blanc', ?string $ancre = null) use ($ib, $ids, &$o) {
    $o += 10; $ib->execute([$ids[$page], $type, $titre, $contenu, json_encode($opt, JSON_UNESCAPED_UNICODE), $fond, $ancre, $o]);
  };

  // ----- Accueil : reprise à l'identique du contenu actuel -----
  $b('accueil', 'hero', 'Adhérez au CGA NDP : 50 % d’abattement sur l’impôt général synthétique et sur le droit de licence',
    '<p>Centre de gestion agréé par le MINFI, nous prenons en charge le suivi fiscal, le suivi comptable et l’accompagnement administratif de votre entreprise.</p><p class="sous-titre">Pour les PME au régime du réel : suivi fiscal et comptable, TVA, CNPS et retenues à la source.</p>',
    ['bouton1' => 'Demander un rendez-vous', 'lien1' => 'rendez-vous.php', 'bouton2' => 'Voir ce que comprend l’adhésion', 'lien2' => '#services', 'gros' => '−50 %', 'petit' => 'd’abattement dès l’adhésion', 'image' => '']);
  $b('accueil', 'bandeau', null, null, ['elements' => [
    ['titre' => 'Agréé MINFI', 'texte' => 'Arrêté du 07 août 2023'], ['titre' => 'Yaoundé et Douala', 'texte' => 'Deux sièges à votre service'],
    ['titre' => 'Expert-comptable agréé CEMAC', 'texte' => 'Appui technique du CGA'], ['titre' => 'Conseil fiscal agréé', 'texte' => 'Appui technique du CGA']]]);
  $b('accueil', 'colonnes', 'Vos abattements dès l’adhésion', '', ['style' => 'abat', 'colonnes' => [
      ['gros' => '−50 %', 'titre' => 'Impôt général synthétique', 'contenu' => '<p>Pour les entreprises qui relèvent du régime de l’impôt général synthétique (IGS).</p>', 'etiquette' => '', 'etiquette_style' => 'vert'],
      ['gros' => '−50 %', 'titre' => 'Droit de licence', 'contenu' => '<p>Pour les entreprises qui vendent des boissons, alcoolisées ou non.</p>', 'etiquette' => '', 'etiquette_style' => 'vert']],
    'apres' => '<p class="cotis"><strong>Adhésion annuelle à partir de {{cotisation_min}} FCFA.</strong></p><p class="note">L’adhésion ouvre droit à d’autres avantages. Posez-nous la question lors de votre rendez-vous.</p>'], 'blanc', 'avantages');
  $b('accueil', 'colonnes', 'Une offre adaptée à votre régime fiscal', '', ['style' => 'cadre', 'serre' => 1, 'colonnes' => [
      ['gros' => '', 'titre' => 'Entreprises à l’IGS et au droit de licence', 'contenu' => '<ul class="pts"><li>Abattement fiscal de 50 %</li><li>Calcul et déclarations</li><li>Représentation face aux impôts et à la mairie, notamment pour les classes 1 à {{classes_representation}} de l’IGS</li></ul>', 'etiquette' => '', 'etiquette_style' => 'vert'],
      ['gros' => '', 'titre' => 'PME au régime du réel', 'contenu' => '<ul class="pts"><li>Sécurisation fiscale et sociale : TVA, CNPS, retenues à la source</li><li>Fiabilisation des états financiers SYSCOHADA et de la DSF</li><li>Assistance en cas de contrôle fiscal</li><li>Moins de risque de redressement</li></ul>', 'etiquette' => '', 'etiquette_style' => 'vert']]], 'blanc', 'offre');
  $b('accueil', 'module', null, null, ['module' => 'simulateur'], 'gris', 'simulateur');
  $b('accueil', 'module', 'Ce que comprend votre adhésion', null, ['module' => 'services'], 'gris', 'services');
  $b('accueil', 'colonnes', 'Assistance comptable ou tenue comptable ?', '', ['style' => 'cadre', 'serre' => 1, 'titre_petit' => 1, 'colonnes' => [
      ['gros' => '', 'titre' => 'Suivi et assistance comptable', 'contenu' => '<p>Votre entreprise a déjà un comptable en interne. Le CGA vérifie son travail et apporte les corrections nécessaires.</p>', 'etiquette' => 'Inclus dans l’adhésion', 'etiquette_style' => 'vert'],
      ['gros' => '', 'titre' => 'Tenue comptable', 'contenu' => '<p>Vous nous confiez la tenue de votre comptabilité. Nous définissons ensemble un cahier des charges et ses conditions.</p>', 'etiquette' => 'Prestation à part', 'etiquette_style' => 'bleu']]], 'gris');
  $chiffres = [];
  foreach ((defined('CHIFFRES') ? CHIFFRES : []) as $l => $n) if ($n !== null) $chiffres[] = ['nombre' => (string)$n, 'libelle' => $l];
  $b('accueil', 'chiffres', null, null, ['elements' => $chiffres]);
  $b('accueil', 'module', 'Qui pilote le CGA NDP', '<p>Une direction engagée, appuyée par l’accompagnement technique d’un expert-comptable agréé CEMAC et d’un conseil fiscal agréé, afin de mieux remplir son cahier des charges envers ses adhérents.</p>', ['module' => 'encadrement'], 'nuit');
  $b('accueil', 'module', 'Sensibilisation et séminaires', '<p>Le CGA NDP a une mission de sensibilisation : il organise des séminaires et se rend sur le terrain à la rencontre des contribuables.</p>', ['module' => 'sensibilisation', 'limite' => 3, 'lien_texte' => 'Voir toutes nos actions'], 'gris', 'sensibilisation');
  $b('accueil', 'module', 'Ils nous font confiance', null, ['module' => 'temoignages', 'limite' => 3, 'lien_texte' => 'Tous les témoignages'], 'blanc', 'temoignages');
  $b('accueil', 'module', 'Prochaines échéances', null, ['module' => 'echeances', 'limite' => 3, 'jours' => 45, 'lien_texte' => 'Voir tout le calendrier'], 'gris', 'echeances');
  $b('accueil', 'module', 'Actualités fiscales', null, ['module' => 'actualites', 'limite' => 3, 'lien_texte' => 'Toutes les actualités'], 'blanc', 'actualites');
  $b('accueil', 'module', 'Calendrier fiscal 2026 et check-list des pièces d’adhésion', '<p>Téléchargez gratuitement le document pour ne manquer aucune échéance et préparer votre dossier d’adhésion au CGA NDP.</p>', ['module' => 'ressource', 'bouton' => 'Recevoir le document'], 'blanc', 'ressource');
  $b('accueil', 'faq', 'Questions fréquentes', null, ['etroit' => 1, 'elements' => [
    ['question' => 'Qu’est-ce qu’un centre de gestion agréé ?', 'reponse' => '<p>Un CGA est agréé par le ministère des Finances pour accompagner les entreprises adhérentes sur le plan fiscal, comptable et administratif.</p>'],
    ['question' => 'Quels abattements puis-je obtenir en adhérant ?', 'reponse' => '<p>50 % sur l’impôt général synthétique si vous relevez du régime de l’IGS, et 50 % sur le droit de licence si vous vendez des boissons, alcoolisées ou non.</p>'],
    ['question' => 'Le CGA me représente-t-il face à l’administration ?', 'reponse' => '<p>Oui. Nous établissons vos déclarations et nous vous représentons face à l’administration fiscale et à la CNPS.</p>'],
    ['question' => 'Quelle différence entre assistance comptable et tenue comptable ?', 'reponse' => '<p>L’assistance concerne les entreprises qui ont déjà un comptable en interne : nous vérifions son travail et nous le corrigeons. Pour la tenue comptable, vous nous confiez votre comptabilité, sur un cahier des charges défini ensemble.</p>'],
    ['question' => 'Combien coûte l’adhésion au CGA NDP ?', 'reponse' => '<p>L’adhésion annuelle commence à {{cotisation_min}} FCFA. Elle est ajustée selon le régime fiscal et le chiffre d’affaires de l’entreprise. Selon votre situation, l’abattement de 50 % peut couvrir ce coût dès la première année : le simulateur vous aide à comparer. Pour les entreprises des classes 1 à {{classes_representation}} de l’IGS, l’adhésion apporte aussi la représentation face aux impôts et à la mairie, au-delà de l’abattement.</p>'],
    ['question' => 'Comment adhérer ?', 'reponse' => '<p>Demandez un rendez-vous. Nous vous indiquons les conditions et les pièces à fournir.</p>']]], 'gris', 'faq');
  $b('accueil', 'module', 'Nos deux agences', null, ['module' => 'agences'], 'blanc', 'agences');
  $b('accueil', 'appel', 'Prêt à adhérer ?', '<p>Envoyez votre demande, nous vous confirmons un rendez-vous.</p>', ['bouton' => 'Demander un rendez-vous', 'lien' => 'rendez-vous.php']);

  // ----- Autres pages -----
  $b('services', 'entete', 'Nos services', '<p>Suivi fiscal, suivi comptable, accompagnement administratif et conseil : ce que le CGA NDP fait pour votre entreprise.</p>');
  $b('services', 'module', null, null, ['module' => 'services', 'serre' => 1]);
  $b('services', 'appel', 'Prêt à adhérer ?', '<p>Envoyez votre demande, nous vous confirmons un rendez-vous.</p>', ['bouton' => 'Demander un rendez-vous', 'lien' => 'rendez-vous.php']);

  $b('sensibilisation', 'entete', 'Sensibilisation et séminaires', '<p>Le CGA NDP a une mission de sensibilisation : il organise des séminaires et se rend sur le terrain à la rencontre des contribuables.</p>');
  $b('sensibilisation', 'module', null, null, ['module' => 'liste_evenements', 'serre' => 1]);

  $b('actualites', 'entete', 'Actualités fiscales', '<p>Les nouveautés de la loi de finances, les échéances et les conseils du CGA NDP pour les entreprises.</p>');
  $b('actualites', 'module', null, null, ['module' => 'liste_articles', 'serre' => 1]);

  $b('echeances', 'entete', 'Calendrier des échéances', '<p>Les prochaines dates à retenir pour vos déclarations et vos paiements. Elles sont données à titre indicatif : en cas de doute, demandez-nous.</p>');
  $b('echeances', 'module', null, null, ['module' => 'liste_echeances', 'serre' => 1, 'jours' => 75]);

  $b('temoignages', 'entete', 'Témoignages d’adhérents', '<p>Ce que disent les entreprises que nous accompagnons.</p>');
  $b('temoignages', 'module', null, null, ['module' => 'liste_temoignages', 'serre' => 1]);
  $b('temoignages', 'texte', null, '<p><a class="btn btn-rouge" href="rendez-vous.php">Demander un rendez-vous</a></p>', ['serre' => 1]);

  $b('a-propos', 'entete', 'À propos du CGA NDP', '<p>Le CGA NDP, Nouvelle Dynamique Pour le Progrès, est un centre de gestion agréé par le MINFI (arrêté n° 00000643/MINFI/DGI/LRI/CSR du 07 août 2023). Il accompagne les entreprises adhérentes sur le plan fiscal, comptable et administratif, depuis ses deux sièges de Yaoundé et de Douala.</p>');
  $b('a-propos', 'module', 'Notre équipe dirigeante', null, ['module' => 'equipe', 'serre' => 1]);
  $b('a-propos', 'module', 'Qui pilote le CGA NDP', '<p>Une direction engagée, appuyée par l’accompagnement technique d’un expert-comptable agréé CEMAC et d’un conseil fiscal agréé, afin de mieux remplir son cahier des charges envers ses adhérents.</p>', ['module' => 'encadrement'], 'nuit');

  $b('rendez-vous', 'entete', 'Demander un rendez-vous', '<p>Remplissez ce formulaire. Nous confirmons le créneau par téléphone ou par e-mail.</p>', ['etroit' => 1]);
  $b('rendez-vous', 'module', null, null, ['module' => 'formulaire_rdv', 'serre' => 1, 'etroit' => 1, 'titre_ok' => 'Demande envoyée', 'texte_ok' => 'Merci. Nous examinons votre demande et nous vous contactons pour confirmer le rendez-vous.']);
}
