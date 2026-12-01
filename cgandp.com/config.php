<?php
// À MODIFIER avec les informations de votre hébergeur (base MySQL)
const DB_HOST = '185.98.131.214';
const DB_NAME = 'cgand2803582_4iehha';
const DB_USER = 'cgand2803582_4iehha';
const DB_PASS = '84oeznofhg';
// Accès à l’espace d’administration (/admin) : CHANGEZ le mot de passe
const ADMIN_PASS = 'Perelle@2123';
const ADMIN_USER = 'admin';
// Adresse qui reçoit les demandes de rendez-vous
const MAIL_CGA = 'contact@cgandp.com';
// Numéro WhatsApp (format international, sans + ni espaces)
const WHATSAPP = '237693280566';
// Chiffres clés : remplacez null par le vrai nombre pour l’afficher sur l’accueil (les null restent cachés)
const CHIFFRES = ['Entreprises accompagnées' => 200, 'Années d’expérience' => 3, 'Agences' => 2];

// ===== PARAMÈTRES FISCAUX DU SIMULATEUR (modifiables) =====
// Barème de l'IGS : [chiffre d'affaires strictement inférieur à, IGS annuel en FCFA]
const IGS_BAREME = [
  [500000, 20000], [1000000, 30000], [1500000, 40000], [2000000, 50000], [2500000, 60000],
  [5000000, 150000], [10000000, 300000], [20000000, 500000], [30000000, 1000000], [50000000, 2000000],
];
// Plafond de chiffre d'affaires (FCFA) au-delà duquel on relève du régime du réel
const IGS_PLAFOND_ACTIVITES = 50000000;   // activités commerciales, industrielles, artisanales, agropastorales
const IGS_PLAFOND_LIBERALES = 30000000;   // professions libérales
// Abattement accordé aux adhérents d'un CGA (0.5 = 50 %)
const ABATTEMENT_CGA = 0.5;
// Droit de licence = multiplicateur x IGS (déjà abattu pour l'adhérent)
const LICENCE_ALCOOL = 2;       // boissons alcoolisées
const LICENCE_NON_ALCOOL = 1;   // boissons non alcoolisées
// Si l'entreprise vend les deux types de boissons, seul le droit le plus élevé est dû

// ===== EXPERTS AFFICHÉS DANS « ENCADREMENT TECHNIQUE AGRÉÉ » =====
// Remplacez null par du texte entre apostrophes pour l'afficher sur le site. Les null restent cachés.
// Exemple : 'nom' => 'Nom Prénom', 'agrement_cemac' => 'n° ...', 'ordre' => 'ONECCA, inscrit sous le n° ...'
const EXPERTS = [
  'comptable' => ['nom' => 'DJADJI KOUEMAHA Martial', 'agrement_cemac' => 'numero EC 615', 'ordre' => 'ONECCA, inscrit sous le numero E.C.P N 289'],
  'fiscal'    => ['nom' => 'NGAPNA JEREMIE EBENEZER', 'agrement_cemac' => 'numero 149', 'ordre' => 'ONCFC, inscrit sous le numero 1480'],
];
// Adhésion : tarif d'appel affiché sur le site
const COTISATION_MIN_FCFA = 25000;
// Nom du Président affiché sur le site (modifiable aussi dans l'administration, rubrique Équipe)
const PRESIDENT_NOM = 'Michel Gabin Fokou Kamdem';
// Réseaux sociaux : remplacez null par l'adresse complète de votre page, entre apostrophes
const SOCIAL = ['Facebook' => 'https://www.facebook.com/share/1KJV5hsNQE/?mibextid=wwXIfr', 'LinkedIn' => null, 'Instagram' => null];
// Document offert aux visiteurs (placez le PDF dans le dossier « ressources »)
const LEAD_PDF = 'ressources/calendrier-fiscal-2026.pdf';
// Adresse officielle du site, utilisée dans le plan du site
const SITE_URL = 'https://cgandp.com/';
// Classes de l'IGS (de 1 à ce nombre) pour lesquelles on met en avant la représentation face aux impôts et à la mairie
const IGS_CLASSES_REPRESENTATION = 7;