# Préparer WEVA sur Hostinger

## Statut

La configuration et cette procédure préparent un hébergement mutualisé PHP/MySQL. Rien n’a été publié sur Hostinger : le domaine, le compte d’hébergement et une préproduction Hostinger ne sont pas disponibles dans cet environnement. Il faudra valider les étapes marquées « sur l’hébergement » avant toute mise en ligne.

WEVA n’a besoin ni de Node.js, ni de Composer, ni de framework, ni de VPS. Le code exige PHP 8.0 ou plus récent, PDO MySQL et `fileinfo` pour vérifier les fichiers envoyés. Hostinger ne propose actuellement que PHP 8.2 ou plus récent dans son sélecteur : choisir PHP 8.2 ou une version supérieure compatible.

## Choisir l’emplacement du site

Le site peut être installé à la racine du domaine, par exemple dans `public_html/`, ou dans un sous-dossier, par exemple `public_html/weva/`. Les chemins des pages, des ressources, du manifeste et du service worker sont calculés à partir de l’emplacement détecté.

Pour l’installation :

1. Créer le site ou sous-domaine de préproduction dans hPanel.
2. Envoyer le code dans le dossier correspondant à son document root.
3. Garder le fichier `.htaccess` à la racine de WEVA et les fichiers `.htaccess` des répertoires privés.
4. Ne pas envoyer `.git/`, `.local/`, `.agents/`, `attached_assets/`, `tests/`, `server/`, `.replit`, `replit.md`, ce guide ni la base locale `storage/weva.sqlite`.
5. Dans hPanel, vérifier que les fichiers `.htaccess` sont pris en charge. Les règles de protection bloquent les dossiers privés et la suite de tests.

## Base MySQL et configuration privée

1. Dans hPanel, créer une base MySQL et un utilisateur, puis utiliser l’encodage `utf8mb4`.
2. Importer `database/schema.mysql.sql` dans cette base vide via phpMyAdmin. Ce schéma crée les tables et les données initiales; ne pas importer `schema.sqlite.sql`.
3. Copier `config/database.example.php` sur le serveur sous `config/database.local.php`.
4. Dans cette copie privée, renseigner `driver => mysql`, le nom de base, l’utilisateur et le mot de passe fournis par Hostinger. Pour une application PHP sur Hostinger, l’hôte MySQL indiqué dans sa documentation est `localhost`, port `3306`.
5. Ne jamais envoyer les vrais identifiants dans Git, dans ce guide ou dans les fichiers d’exemple. `config/database.local.php` est ignoré par Git et bloqué par les règles d’accès web.

Replit sélectionne SQLite pour son environnement isolé. Hors de Replit, le pilote par défaut est maintenant MySQL : si la configuration MySQL manque, l’application doit échouer plutôt que créer silencieusement une base SQLite de production. WampServer continue d’utiliser MySQL quand `config/database.local.php` y est configuré.

## Stockage des photos et justificatifs

Le stockage externe au document root est recommandé :

1. Créer un dossier privé, par exemple `/home/UTILISATEUR/weva-private/uploads`, en dehors de `public_html`.
2. Vérifier que le processus PHP peut y créer des sous-dossiers et des fichiers.
3. Dans `config/database.local.php`, régler `storage_path` sur le chemin absolu du dossier `uploads`, ou fournir `WEVA_PRIVATE_STORAGE_DIR`.

Les chemins déjà enregistrés dans la base restent relatifs à WEVA; le serveur les résout dans le dossier privé configuré. Si aucun chemin externe n’est défini, le stockage reste dans `storage/uploads`, qui est protégé par `.htaccess` et par l’endpoint d’accès contrôlé. Ne pas donner de permission d’écriture générale à `public_html`.

Chaque photo ou justificatif est limité à 1,5 Mo et à quatre fichiers par envoi. Dans **Websites → Manage site → PHP Configuration**, vérifier des limites au moins équivalentes à `upload_max_filesize = 2M`, `post_max_size = 10M` et `max_file_uploads >= 4`, dans la limite autorisée par le plan. Ne pas ajouter de directives `php_value` au `.htaccess` sans vérifier qu’elles sont acceptées par la configuration PHP active.

## Créer le premier compte administrateur

Les comptes admin ne se créent jamais depuis l’inscription publique. Après l’import MySQL, exécuter `php database/create-admin.php` dans un terminal privé. La commande demande le mot de passe sans l’afficher ni l’écrire dans le projet.

Hostinger indique que SSH est disponible à partir de certains plans Web Premium, mais pas sur le plan Single Web. Vérifier que le plan choisi fournit un terminal SSH/CLI avant de compter sur cette commande. Ne pas rendre le script accessible en HTTP et ne pas remplacer cette étape par un mot de passe inséré en clair dans phpMyAdmin.

## PHP, HTTPS et erreurs

Sur l’hébergement, choisir PHP 8.2 ou plus récent dans **PHP Configuration** et vérifier que `PDO`, `pdo_mysql`, `fileinfo`, les sessions et JSON sont disponibles. Les extensions installées peuvent être activées dans l’onglet **PHP Extensions**. Définir `display_errors = Off` et `log_errors = On`; consulter les journaux PHP de hPanel pour diagnostiquer une erreur. Ne pas laisser une page `phpinfo()` publique.

Installer et vérifier le certificat SSL sur le domaine ou sous-domaine avant les tests. Une fois le certificat actif, activer **Force HTTPS** dans hPanel. WEVA met alors le cookie de session en mode `Secure`; le manifeste et le service worker sont prévus pour la racine comme pour un sous-dossier.

## Tâche automatique des remboursements

Les visites authentifiées traitent les remboursements échus quand il y a du trafic. Pour un traitement régulier sans visite, créer dans **Advanced → Cron Jobs** un travail PHP toutes les cinq minutes qui exécute :

`database/refund-expired-requests.php`

hPanel fournit la commande PHP et son préfixe selon le site. Ajouter le chemin absolu du script, sous le dossier du site choisi. Le script refuse toute exécution HTTP et traite au plus 250 remboursements par lancement. Vérifier le résultat dans l’historique ou les journaux de la tâche.

## Vérifications avant d’ouvrir la préproduction

1. Tester `/fr/`, `/en/`, `/admin/login.php` et leurs versions dans un sous-dossier.
2. Depuis une session admin, vérifier le tableau de bord, les utilisateurs, les annonces, les justificatifs, les demandes, les transactions, les paramètres et le journal d’audit.
3. Vérifier qu’un compte public ne peut pas ouvrir l’administration et qu’un justificatif privé n’est accessible qu’à son propriétaire/gestionnaire ou à un admin actif.
4. Tester inscription, connexion, déconnexion, formulaires CSRF, suspension et réactivation de compte, ajout de photos et justificatifs.
5. Vérifier dans le navigateur que le cookie de session possède `Secure`, `HttpOnly` et `SameSite=Lax`, que les pages passent en HTTPS et qu’aucun actif ne reste en HTTP.
6. Vérifier que le manifeste et le service worker ont une portée correcte à `/` ou dans le sous-dossier. Confirmer qu’aucune page HTML, donnée personnelle ou page admin ne se trouve dans le cache.
7. Confirmer que l’accès direct à `/config/`, `/database/`, `/storage/`, `/includes/`, `/views/`, `/i18n/`, `/server/`, `/tests/`, `/.git/` et aux fichiers cachés est refusé.
8. Créer une sauvegarde manuelle des fichiers et de la base avant l’import. Vérifier dans hPanel si le plan choisi inclut des sauvegardes quotidiennes ou hebdomadaires, télécharger une copie et tester la restauration sur une préproduction vide.
9. Contrôler les erreurs PHP, les permissions du dossier privé, les limites d’espace et les résultats du cron. Tester un export SQL et sa restauration avant d’y mettre les données réelles.

Ne jamais exécuter `tests/admin.test.php`, `tests/billing.test.php` ou `tests/deployment.test.php` contre une base de production. Les tests MySQL refusent les bases dont le nom n’est pas le nom réservé de test; les tests SQLite utilisent un fichier temporaire.

## Références Hostinger

- [Bases de données MySQL](https://docs.hostinger.com/websites/databases)
- [Tâches cron](https://docs.hostinger.com/websites/cron-jobs)
- [Certificats SSL et HTTPS forcé](https://docs.hostinger.com/websites/ssl)
- [Sauvegardes et restauration](https://docs.hostinger.com/websites/backups)
- [Changer la version PHP](https://www.hostinger.com/support/1575755-how-to-change-the-php-version-of-your-hostinger-hosting-plan)
- [Extensions et options PHP](https://www.hostinger.com/support/4667515-how-to-manage-php-extensions-and-options-in-hostinger)
- [Limites PHP](https://www.hostinger.com/support/4622479-how-to-change-values-of-php-parameters-in-hostinger)
- [Accès SSH aux plans Hostinger](https://support.hostinger.com/en/articles/1583245-how-to-connect-to-a-hosting-plan-via-ssh-in-hostinger)
