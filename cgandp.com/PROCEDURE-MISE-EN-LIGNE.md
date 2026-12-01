# cgandp.com, version 2 : back-office complet

**Livraison du 15 novembre 2026**, archive `cgandp-v2-mise-a-jour.zip` (44 fichiers, sans `config.php`).

## 1. Ce que la version 2 apporte

| Besoin | Où le faire dans l'administration |
|---|---|
| Créer, rédiger, illustrer les services (texte enrichi, images, vidéos, galerie) | **Services** |
| Modifier, ajouter, masquer, déplacer ou supprimer le contenu de toutes les pages, créer des pages, gérer le menu | **Pages et rubriques** |
| Images, vidéos (fichier ou lien YouTube/Facebook/Vimeo), documents | **Médiathèque** et bouton « Image / Vidéo / Document » de l'éditeur |
| Barème IGS, seuils du réel, abattement, droit de licence, libellés, note légale, historique | **Simulateur IGS** |
| Coordonnées, agences, plan Google Maps, réseaux, logo, pied de page, document offert, mot de passe | **Paramètres du site** |

Le contenu actuel du site est repris tel quel à la première ouverture : l'accueil garde la même apparence, à quelques pixels d'espacement près.

## 2. Mise en ligne chez LWS (20 minutes environ)

1. **Sauvegarde.** Dans le Gestionnaire de fichiers, compressez le dossier du site et téléchargez le ZIP. Dans phpMyAdmin, exportez la base `cgand2803582_4iehha`.
2. **Envoi.** Déposez `cgandp-v2-mise-a-jour.zip` à la racine du site, puis utilisez **Extraire** en acceptant le remplacement des fichiers. `config.php` n'est pas dans l'archive : il n'est pas touché.
3. **Nettoyage.** Supprimez du serveur :
   - `cgandp-v2-mise-a-jour.zip` ;
   - `mise-a-jour-site.zip`, qui expose le code source ;
   - `default_index.html`, l'ancienne page d'attente LWS ;
   - `inc/encadrement.php`, qui n'est plus utilisé.
4. **Droits.** Les dossiers `uploads` et `ressources` doivent être en écriture (755).
5. **Premier passage.** Ouvrez https://cgandp.com : les nouvelles tables se créent seules, en une fois.
6. **Contrôle.** Connectez-vous sur `/admin`. Vérifiez les points suivants :
   - l'écran « Pages et rubriques » liste 10 pages ;
   - les 4 services sont présents ;
   - le simulateur affiche le même résultat qu'avant (exemple : CA « autres activités » de 3 000 000 FCFA, IGS de 150 000 FCFA sans adhésion et de 75 000 FCFA avec).
7. **Mot de passe.** Changez-le dans « Paramètres du site », 10 caractères au moins.

**Retour en arrière :** remettez les fichiers sauvegardés à l'étape 1. Les nouvelles tables (`pages`, `blocs`, `services`, `medias`, `parametres`…) peuvent rester : l'ancien site ne les lit pas.

## 3. Tests effectués (PHP 8.3, base SQLite qui imite MySQL, navigateur Chromium)

| Test | Résultat |
|---|---|
| Syntaxe des 45 fichiers PHP | aucune erreur |
| Nettoyage du texte enrichi (scripts, `onerror`, `javascript:`, iframes étrangères, SVG, formulaires ; conservation des titres, listes, tableaux, images, vidéos) | 39 / 39 |
| Simulateur : nouveau calcul comparé à l'ancien, aux valeurs d'origine | 24 394 cas, 0 écart |
| Simulateur : règles nouvelles (cumul, licence non abattue, licence désactivée, abattement 30 %, pas de plafond) | conformes |
| Parcours complet dans le navigateur (médiathèque, service illustré, blocs, nouvelle page au menu, simulateur et historique, paramètres, document offert, actualité, injection de code, mot de passe, blocage après 5 essais, version mobile) | 54 / 54 |
| Mise à niveau d'une base créée par l'ancien site (rendez-vous, équipe et ancien article conservés et affichés) | conforme |
| Comparaison visuelle avant / après (accueil, À propos, Rendez-vous, Actualités) | identique, à quelques dizaines de pixels d'espacement près |

**Non testé ici :** le serveur MySQL de LWS lui-même. Les instructions SQL utilisées sont standard. La limite d'envoi de fichiers de votre formule LWS s'affiche dans la médiathèque.
