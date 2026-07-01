# INSTALLATION SUR OVH

## Étape 1 : Préparation

1. Connectez-vous à votre espace client OVH
2. Accédez à votre hébergement web
3. Notez vos identifiants de base de données MySQL

## Étape 2 : Upload des fichiers

### Via FTP (FileZilla recommandé)
1. Téléchargez FileZilla : https://filezilla-project.org/
2. Connectez-vous avec vos identifiants FTP OVH :
   - Hôte : ftp.votre-domaine.fr ou ftp.cluster0XX.hosting.ovh.net
   - Utilisateur : votre login FTP
   - Mot de passe : votre mot de passe FTP
   - Port : 21

3. Uploadez tous les fichiers dans le dossier `www/` (ou `public_html/`)

## Étape 3 : Création de la base de données

1. Dans l'espace client OVH, allez dans "Bases de données"
2. Créez une nouvelle base de données MySQL
3. Notez :
   - Nom de la base de données
   - Nom d'utilisateur
   - Mot de passe
   - Serveur (ex: mysql51-XX.pro)

4. Accédez à phpMyAdmin via le lien fourni par OVH
5. Sélectionnez votre base de données
6. Cliquez sur "Importer"
7. Sélectionnez le fichier `database.sql`
8. Cliquez sur "Exécuter"

## Étape 4 : Configuration

1. Éditez le fichier `config/config.php` via FTP ou le gestionnaire de fichiers OVH
2. Modifiez les paramètres :

```php
define('DB_HOST', 'mysql51-XX.pro');      // Serveur MySQL OVH
define('DB_NAME', 'votre_base');          // Nom de votre base
define('DB_USER', 'votre_user');          // Utilisateur MySQL
define('DB_PASS', 'votre_password');      // Mot de passe MySQL
define('SITE_URL', 'https://ctef.fr');    // Votre domaine
```

3. Sauvegardez le fichier

## Étape 5 : Permissions

Via le gestionnaire de fichiers OVH ou FTP :
1. Clic droit sur le dossier `uploads/`
2. Permissions : 755 (rwxr-xr-x)

## Étape 6 : Test

1. Accédez à https://ctef.fr
2. Vous devriez voir la page d'accueil
3. Cliquez sur "Connexion"
4. Utilisez les identifiants par défaut :
   - Email : admin@ctef.fr
   - Mot de passe : admin123

## Étape 7 : Configuration SMTP OVH

Pour l'envoi d'emails via OVH :

1. Connectez-vous en tant qu'admin
2. Allez dans "Paramètres"
3. Configurez :
   - Serveur SMTP : ssl0.ovh.net
   - Port SMTP : 587
   - Nom d'utilisateur : votre-email@ctef.fr
   - Mot de passe : mot de passe de votre email
   - Email expéditeur : noreply@ctef.fr
   - Nom expéditeur : CTEF

## Étape 8 : Sécurisation

1. **Changez le mot de passe admin** :
   - Allez dans "Utilisateurs"
   - Supprimez l'admin par défaut
   - Créez un nouveau compte admin avec un mot de passe fort

2. **Désactivez l'affichage des erreurs** :
   - Éditez `config/config.php`
   - Changez : `error_reporting(0);` et `ini_set('display_errors', 0);`

3. **Activez HTTPS** :
   - Dans l'espace client OVH, activez le certificat SSL gratuit Let's Encrypt
   - Attendez quelques minutes pour l'activation
   - Modifiez `SITE_URL` dans `config/config.php` pour utiliser `https://`

## Étape 9 : Installation de PHPMailer (optionnel)

### Si Composer est disponible sur votre hébergement :
```bash
cd www/
composer require phpmailer/phpmailer
```

### Sinon, installation manuelle :
1. Téléchargez PHPMailer : https://github.com/PHPMailer/PHPMailer/archive/master.zip
2. Extrayez l'archive
3. Créez le dossier `vendor/phpmailer/phpmailer/` sur votre serveur
4. Uploadez les fichiers de PHPMailer dans ce dossier

## Dépannage

### Erreur de connexion à la base de données
- Vérifiez les identifiants dans `config/config.php`
- Assurez-vous que la base de données est créée
- Vérifiez que l'utilisateur a les droits sur la base

### Erreur 500
- Vérifiez les permissions des fichiers (644) et dossiers (755)
- Consultez les logs d'erreur dans l'espace client OVH
- Vérifiez la version PHP (minimum 7.4)

### Emails non envoyés
- Vérifiez la configuration SMTP dans les paramètres
- Testez avec un email de votre domaine comme expéditeur
- Consultez les journaux d'emails dans l'interface admin

### Page blanche
- Activez temporairement l'affichage des erreurs dans `config/config.php`
- Vérifiez les logs PHP dans l'espace client OVH

## Support OVH

- Documentation : https://docs.ovh.com/fr/hosting/
- Support : https://www.ovh.com/fr/support/
- Téléphone : 1007 (depuis la France)

## Vérification finale

✓ Le site s'affiche correctement
✓ La connexion admin fonctionne
✓ Les inscriptions peuvent être créées
✓ Les emails sont envoyés
✓ HTTPS est activé
✓ Le mot de passe admin a été changé

Votre site CTEF est maintenant opérationnel !
