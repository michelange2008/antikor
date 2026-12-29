# antikor
Site d'Antikor - La SCOP de vétérinaires

## Connexion à l’intranet

Les administrateurs ayant le rôle `antikor` créent les comptes depuis l’intranet avec un nom, une adresse électronique et un rôle unique. Le rôle `antikor` donne tous les droits d’administration. Le rôle `invité`, sélectionné par défaut, permet la consultation et les calculs sans modifier les données partagées. Le rôle `fevec` permet en plus de créer, modifier et supprimer les aliments, leurs types et les stades de récolte depuis **Alimentation → Gérer les aliments**. Un type ou un stade ne peut être supprimé que si aucun aliment ne l’utilise. L’inscription publique reste fermée.

- **Lien par courriel** — saisir l’adresse du compte et ouvrir le dernier lien reçu sur un appareil personnel. La connexion ouvre directement l’accueil de l’intranet et reste mémorisée pendant 90 jours. Le lien est valable dix minutes et utilisable une fois. Les simples requêtes de prévisualisation ne le consomment pas. Sans JavaScript, utiliser le bouton de connexion. Une confirmation d’identité en cours de session ramène à l’opération demandée sans renouveler la mémorisation.
- **Clé d’accès** — après une première connexion, aller dans **Profil → Gérer mes clés d’accès** et enregistrer une clé. Pour mémoriser l’appareil, cocher la case avant d’utiliser la clé. Sous Firefox pour Linux sur ordinateur, la connexion et l’ajout de clé sont masqués. La révocation reste disponible.
- **Mémorisation** — réserver les 90 jours aux appareils personnels. Ce délai fixe court à partir de la connexion. Les sessions mémorisées avant la mise à jour gardent leur échéance initiale. La déconnexion explicite invalide aussi les jetons de reconnexion automatique du compte sur les autres navigateurs.
- **Opérations sensibles** — la modification ou la suppression du profil et la gestion des clés nécessitent une vérification datant de moins de cinq minutes. Confirmer par clé ou par lien dans le même navigateur, puis reprendre l’opération. Révoquer une clé ferme dès la prochaine requête les sessions ouvertes avec cette clé.

### Récupération administrative sans messagerie

Depuis un terminal privé sur le serveur qui héberge le site, se placer à la racine du projet et remplacer l’adresse ci-dessous par celle d’un compte `antikor` existant.

```sh
php artisan antikor:secours admin@example.org
```

Ouvrir l’URL affichée dans une fenêtre privée, confirmer la connexion puis enregistrer une clé depuis le profil ou rétablir l’envoi SMTP. Le lien ne nécessite ni courriel ni clé. Il est confidentiel, à usage unique et valable dix minutes. Ne pas le transmettre. La connexion de secours ne propose pas de mémorisation. Fermer la session après intervention.

La commande ne crée aucun compte et n’attribue aucun rôle. Elle vérifie le rôle à la génération et le site le contrôle de nouveau à l’utilisation. Un nouveau lien de secours remplace le précédent. Les demandes de lien par courriel sont indépendantes. Le terminal et le serveur web doivent utiliser le même cache persistant et la même configuration. En production, `APP_URL` doit utiliser HTTPS.

### Déploiement

Vérifier que `APP_URL` correspond à l’adresse HTTPS réellement utilisée, avec le bon sous-domaine et, le cas échéant, le chemin du site. Éviter plusieurs adresses concurrentes. Définir `SESSION_SECURE_COOKIE=true` en production. Conserver la valeur de `APP_KEY`, utilisée par défaut pour identifier les comptes auprès des clés. En développement, utiliser HTTPS ou `http://localhost` avec le port et le chemin corrects.

La connexion par courriel utilise le transport Laravel existant (`MAIL_MAILER`, paramètres SMTP et expéditeur) et un cache persistant avec verrous (`CACHE_DRIVER=file` sur un serveur unique ou Redis partagé). Aucun processus de file d’attente supplémentaire n’est requis. Vider le cache invalide les liens en attente, y compris les liens de secours. L’envoi est limité à trois courriels par compte en dix minutes. En production, éviter de journaliser les URL complètes de `/login/link/`, qui contiennent un jeton temporaire. Si `APP_URL` désigne localhost, ouvrir le lien sur le poste de développement.

Si les clés d’accès sont déjà installées, cette mise à jour ne nécessite aucune nouvelle migration. La colonne historique `password` est conservée pour la compatibilité avec Laravel. Les nouveaux comptes reçoivent une empreinte aléatoire interne. Aucune route ne permet de se connecter ou de réinitialiser un accès avec un mot de passe.

Après récupération du dépôt et sauvegarde de la base, installer les dépendances verrouillées et reconstruire les caches. Pour une première installation, lancer également `php artisan migrate --force` avant `php artisan optimize`.

```sh
composer install --no-dev --optimize-autoloader
php artisan optimize
```

Les fichiers compilés de `public/build` sont suivis dans Git. Pour les reconstruire en développement, lancer `npm ci` puis `npm run build`.
