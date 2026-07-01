# CTEF - Centre Tamoul d'Enseignements en France

## Description
Système de gestion des examens d'aptitude annuels pour le Centre Tamoul d'Enseignements en France (CTEF).

## Fonctionnalités principales

### Pour les étudiants
- Inscription en ligne avec sélection des matières
- Consultation des résultats
- Suivi du statut de paiement
- Réception des convocations par email

### Pour les managers
- Gestion des inscriptions
- Saisie des résultats
- Envoi des convocations
- Génération de rapports et classements
- Gestion des paiements

### Pour les administrateurs
- Toutes les fonctionnalités des managers
- Gestion des utilisateurs (admins/managers)
- Configuration des matières et groupes d'examen
- Paramètres système
- Consultation des journaux d'activité

## Prérequis
- PHP 7.4 ou supérieur
- MySQL 5.7 ou supérieur
- Serveur web (Apache/Nginx)
- PHPMailer (optionnel, pour l'envoi d'emails via SMTP)

## Installation

### 1. Télécharger les fichiers
Téléchargez tous les fichiers du projet sur votre serveur OVH.

### 2. Créer la base de données
1. Connectez-vous à phpMyAdmin sur votre hébergement OVH
2. Créez une nouvelle base de données (ex: ctef_db)
3. Importez le fichier `database.sql`

### 3. Configuration
Éditez le fichier `config/config.php` et modifiez les paramètres suivants :

```php
define('DB_HOST', 'localhost');           // Hôte de la base de données
define('DB_NAME', 'ctef_db');             // Nom de la base de données
define('DB_USER', 'votre_utilisateur');   // Utilisateur MySQL
define('DB_PASS', 'votre_mot_de_passe');  // Mot de passe MySQL
define('SITE_URL', 'https://ctef.fr');    // URL de votre site
```

### 4. Permissions
Assurez-vous que le dossier `uploads/` est accessible en écriture :
```bash
chmod 755 uploads/
```

### 5. Installation de PHPMailer (optionnel)
Pour l'envoi d'emails via SMTP, installez PHPMailer :

**Option 1 : Via Composer**
```bash
composer require phpmailer/phpmailer
```

**Option 2 : Téléchargement manuel**
1. Téléchargez PHPMailer depuis https://github.com/PHPMailer/PHPMailer
2. Extrayez dans le dossier `vendor/phpmailer/phpmailer/`

Si PHPMailer n'est pas installé, le système utilisera la fonction mail() de PHP.

### 6. Connexion initiale
- URL : https://ctef.fr/login.php
- Email : admin@ctef.fr
- Mot de passe : admin123

**IMPORTANT : Changez ce mot de passe immédiatement après la première connexion !**

## Configuration post-installation

### 1. Paramètres système
Connectez-vous en tant qu'admin et allez dans **Paramètres** pour configurer :
- Année d'examen en cours
- Email de contact
- Délai de paiement
- Ouverture/fermeture des inscriptions

### 2. Configuration SMTP (recommandé)
Pour l'envoi d'emails, configurez les paramètres SMTP dans **Paramètres** :
- Serveur SMTP (ex: ssl0.ovh.net pour OVH)
- Port SMTP (587 pour STARTTLS)
- Nom d'utilisateur SMTP
- Mot de passe SMTP
- Email expéditeur

### 3. Groupes d'examen
Allez dans **Groupes d'examen** pour configurer :
- Dates et heures des examens
- Lieux des examens
- Instructions pour les candidats

### 4. Matières
Les matières par défaut sont déjà créées. Vous pouvez les modifier dans **Matières**.

## Utilisation

### Workflow typique

1. **Ouverture des inscriptions**
   - Admin : Activer les inscriptions dans Paramètres
   - Les étudiants peuvent s'inscrire en ligne

2. **Gestion des inscriptions**
   - Manager : Vérifier les inscriptions dans "Gérer les inscriptions"
   - Marquer les paiements comme reçus

3. **Envoi des convocations**
   - Manager : 2 semaines avant l'examen, envoyer les convocations
   - Les emails sont envoyés automatiquement aux candidats payés

4. **Saisie des résultats**
   - Manager : Après les examens, saisir les résultats
   - Les étudiants peuvent consulter leurs résultats en ligne

5. **Génération des rapports**
   - Manager : Générer les classements et statistiques
   - Exporter en CSV si nécessaire

## Structure des fichiers

```
phase1/
├── config/              # Configuration
│   ├── config.php
│   └── database.php
├── includes/            # Fichiers communs
│   ├── header.php
│   ├── footer.php
│   ├── functions.php
│   └── email.php
├── admin/               # Interface administrateur
├── manager/             # Interface manager
├── student/             # Interface étudiant
├── assets/              # CSS, JS, images
├── uploads/             # Fichiers uploadés
├── index.php            # Page d'accueil
├── login.php            # Connexion
├── register.php         # Inscription
├── logout.php           # Déconnexion
└── database.sql         # Structure de la base de données
```

## Sécurité

- Tous les mots de passe sont hashés avec bcrypt
- Protection CSRF sur tous les formulaires
- Requêtes préparées pour éviter les injections SQL
- Validation et sanitisation des entrées utilisateur
- Sessions sécurisées avec timeout
- Journalisation de toutes les actions importantes

## Support

Pour toute question ou problème :
- Email : contact@ctef.fr
- Consultez les journaux d'activité dans l'interface admin

## Licence

© 2024 Centre Tamoul d'Enseignements en France. Tous droits réservés.
