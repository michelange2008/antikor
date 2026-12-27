# Audit technique du site Antikor

**Priorité immédiate** — Corriger les autorisations de suppression et mettre à jour Livewire. Avant de rouvrir les fonctions de gestion, vérifier les droits avec un visiteur, un compte ordinaire et un responsable habilité.

## Périmètre et méthode

Revue du projet Laravel fourni, des routes, des composants Livewire, des vues, des migrations et des ressources publiques. Essais dans une copie temporaire avec PHP 8.5.9, Node 22, SQLite en mémoire, une clé de test et un lien de stockage local. Aucun accès à la base de production, aucun test offensif, aucune suppression métier. Aucune conclusion sur une éventuelle intrusion, la configuration du serveur distant, les performances réseau ou la justesse vétérinaire des calculs.

## P0 — À traiter en premier

### 1. Suppression de formations sans autorisation côté serveur

La liste est publique dans `routes/web.php:46`. Dans `app/Livewire/Formations/FormationIndex.php:12-16`, la méthode publique delete supprime la formation sans vérifier les droits. Le bouton est réservé aux comptes connectés dans `resources/views/components/formations/liste-formations.blade.php:6-10`. Cette condition et la confirmation visuelle ne protègent pas l’action côté serveur. Voir la [documentation Livewire sur les actions publiques](https://livewire.laravel.com/docs/3.x/actions#security-concerns).

**Correction** — Retirer l’action du composant public. Dans la gestion, appliquer une politique Laravel à chaque écriture et conditionner le bouton à la même permission. Vérifier qu’un visiteur et un compte sans droit ne peuvent modifier aucune ligne, puis tester le cas autorisé sur des données fictives.

### 2. Version de Livewire concernée par un avis critique

`composer.lock:1893` fixe Livewire 3.5.17. L’[avis officiel GHSA-29cq-5w36-x7w3](https://github.com/livewire/livewire/security/advisories/GHSA-29cq-5w36-x7w3) décrit un risque d’exécution de commandes dans certaines configurations. La version est concernée. L’exploitabilité sur ce site reste inconnue.

**Correction** — Installer une version maintenue intégrant le correctif 3.6.4 ou ultérieur. Recompiler le JavaScript car `resources/js/app.js` importe Livewire depuis vendor. Tester les formulaires et la navigation. Prévoir aussi la migration de Laravel 10.48.25 (`composer.lock:1058`), dont le [support de sécurité a pris fin le 4 février 2025](https://laravel.com/docs/10.x/releases#support-policy). Ces vérifications ciblées ne couvrent pas toutes les dépendances.

## P1 — Accès, intégrité et disponibilité

| Constat | Risque et action recommandée |
| --- | --- |
| Inscription publique et droits de gestion trop larges | `routes/auth.php:15-18` accepte les inscriptions. RegisteredUserController connecte le nouveau compte. `app/Models/User.php:12` n’implémente pas MustVerifyEmail, donc le middleware verified ne bloque pas les comptes non vérifiés. Les routes de gestion dans `routes/web.php:69-85` précèdent le groupe webmin. Par exemple, `app/Livewire/Aromaliste/Produits.php:71-88` modifie et supprime sans contrôle de permission local. Définir les droits métier, les vérifier à chaque écriture et réserver l’inscription aux invitations si l’intranet est privé. La vérification de l’adresse seule ne suffit pas. |
| Composition de préparation fragile | `app/Http/Controllers/PhytoprepController.php:67-77` ignore les deux premiers champs selon leur position puis synchronise toute la relation. Une saisie incomplète peut retirer des produits. Valider explicitement les identifiants, les quantités et la présence de la composition. Distinguer une liste vide volontaire d’un formulaire incomplet. Tester qu’une erreur laisse la composition intacte. |
| Macroéléments indisponibles sur une installation neuve | Après migration, `/macroéléments` renvoie 500. `app/Livewire/ChoixMineral.php:49-50` suppose que le type « minéral » existe. Dans `database/seeders/DatabaseSeeder.php`, seul AlimentSeeder est actif. L’import SQLite échoue sur aliments.alstade_id. La migration `2024_02_25_144201_create_aliments_table.php:18` place nullable après constrained. Charger les référentiels avant les aliments, préciser si le stade est facultatif, aligner schéma et CSV, puis prévoir un message si les données manquent. Valider sur le moteur de production. |
| Lien public vers un fichier de diagnostic | `public/phpinfo.php` pointe vers un fichier existant hors projet. Son exposition HTTP et son contenu restent à confirmer. Retirer ce lien du déploiement public. Vérifier aussi la destination attendue de `public/nextcloud` et limiter la racine web à public/. |

## P2 — Parcours, accessibilité et maintenance

- **Accueil** — La carte Phytothérapie de `storage/app/public/json/welcome.json` renvoie à l’accueil. La relier au contenu prévu ou indiquer son indisponibilité. Ajouter un titre principal et une courte présentation de la SCOP.
- **Accessibilité** — Dans `resources/views/alim.blade.php`, deux liens distincts portent le même nom « Calcium ». Les nommer « Macroéléments » et « Oligoéléments et vitamines ». Dans `resources/views/parasito.blade.php`, toute l’information principale est une image avec alternative vide. Fournir le contenu en HTML. Remplacer la div de suppression des formations par un bouton nommé accessible au clavier.
- **Référencement** — Les gabarits guest et app utilisent un titre global sans description propre aux pages. Donner à chaque rubrique un titre distinct et un résumé. Vérifier les pages rendues avec la configuration réelle.
- **Navigation interne** — `routes/web.php:65-67` demande une vue dashboard absente. Rediriger vers la route home ou ajouter la vue. La méthode visites de HomeController renvoie « coucou ». Retirer cette route provisoire ou terminer son écran.
- **Statistiques** — `resources/views/layouts/app.blade.php:20-38` et `resources/js/matomo.js` initialisent tous deux Matomo et demandent un suivi de page. Garder une seule initialisation. Contrôler qu’une navigation produit une seule vue, y compris avec Livewire.
- **Performances** — La liste charge toutes les formations et la vue consulte les relations especes et duree pour chaque ligne. Précharger les relations et mesurer le nombre de requêtes sur un catalogue rempli. Les quatre fichiers cachés .xdp-*.shp-* dans `storage/app/public/img/icones` occupent environ 33 Mio sur disque. Les exclure du déploiement après vérification de leur usage. Ce volume ne correspond pas au poids téléchargé par les visiteurs.
- **Portabilité** — `app/Traits/LitJson.php:28-33` utilise un chemin relatif et ne renvoie rien si le fichier manque malgré son type de retour. Utiliser le disque public Laravel ou storage_path, contrôler le JSON et gérer les erreurs. Éviter de livrer un lien public/storage absolu propre à une machine.

## Résultats reproductibles

| Vérification locale | Résultat |
| --- | --- |
| Analyse syntaxique PHP hors Blade dans app, resources, routes, database, config et tests | Aucune erreur signalée |
| npm run build avec les dépendances fournies | Réussi |
| Migrations SQLite en mémoire | 30 migrations réussies, import des aliments en échec lors du peuplement |
| PHPUnit depuis la racine, URL par défaut incluant /antikor | 21 échecs sur 24, principalement des réponses 404. Vider le cache des routes ne les résout pas. |
| PHPUnit depuis la racine avec APP_URL=http://localhost | 23 sur 24 réussis. L’accueil échoue sur le chemin relatif du JSON. |
| PHPUnit depuis public/ avec la même URL | 24 sur 24 réussis, 56 assertions, deux avertissements de dépréciation dont un de PHPUnit |
| Rendu par le noyau Laravel depuis public/ après migration, sans données métier | 12 réponses 200 sur 13. Seule la page des macroéléments renvoie 500. |

Les douze réponses 200 concernent l’accueil, Antikor, les formations, le parasitisme, l’alimentation, la reproduction, les quatre pages oligovitamines, la connexion et l’inscription. Le rendu HTML ne valide ni les interactions JavaScript ni les parcours avec données réelles. La suite actuelle couvre surtout les comptes et le profil. Ajouter en priorité des tests d’autorisations, d’initialisation de la base et de conservation des compositions.
