# antikor
Site d'Antikor - La SCOP de vétérinaires

## Connexion à l’intranet

Dans **Profil → Gérer mes clés d’accès**, nommer puis ajouter une clé depuis un appareil personnel. La gestion demande une confirmation par clé ou mot de passe si la dernière vérification date de plus de cinq minutes. Le mot de passe et sa réinitialisation restent disponibles.

- Pour se connecter par courriel, saisir le code à six chiffres dans l’onglet initial ou ouvrir le lien reçu. Les deux sont valables dix minutes et remplacés à chaque nouvel envoi. Utiliser l’un invalide l’autre. Cinq erreurs bloquent la saisie du code et laissent le lien disponible. Cocher la mémorisation sur la page du code ou de confirmation si l’appareil est personnel. La consultation du lien seule ne connecte personne. La gestion des clés demande toujours une confirmation par clé ou mot de passe.
- Sur un appareil personnel, cocher « Rester connecté pendant 30 jours » avant de choisir la clé ou le mot de passe. Le délai court dès la connexion et ne se prolonge pas à chaque visite. Les anciens cookies de mémorisation sont remplacés à la prochaine connexion volontaire.
- Révoquer une clé dans le profil ferme à la prochaine requête les sessions ouvertes avec cette clé, y compris si elle est synchronisée. Les sessions ouvertes par mot de passe, par courriel ou avec une autre clé ne sont pas associées à la clé révoquée.
- La déconnexion explicite utilise la déconnexion Laravel standard. Elle invalide aussi les jetons de reconnexion automatique du compte sur les autres navigateurs.

### Déploiement

Vérifier que `APP_URL` correspond à l’adresse HTTPS réellement utilisée, avec le bon sous-domaine et, le cas échéant, le chemin du site. Éviter plusieurs adresses concurrentes. Définir `SESSION_SECURE_COOKIE=true` en production. Conserver la valeur de `APP_KEY`, utilisée par défaut pour identifier les comptes auprès des clés. En développement, utiliser HTTPS ou `http://localhost` avec le port et le chemin corrects.

La connexion par courriel utilise le transport Laravel existant (`MAIL_MAILER`, paramètres SMTP et expéditeur) et un cache persistant avec verrous (`CACHE_DRIVER=file` sur un serveur unique ou Redis partagé). Aucun processus de file d’attente supplémentaire n’est requis. Vider le cache invalide les liens et codes en attente. L’envoi est limité à trois courriels par compte en dix minutes. En production, éviter de journaliser les URL complètes de `/login/link/`, qui contiennent un jeton temporaire. Si `APP_URL` désigne localhost, ouvrir le lien sur le poste de développement.

Après récupération du dépôt et sauvegarde de la base, installer les dépendances verrouillées puis créer la table `passkeys` avant la réouverture du site.

```sh
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

Les fichiers compilés de `public/build` sont suivis dans Git. Pour les reconstruire en développement, lancer `npm ci` puis `npm run build`.
