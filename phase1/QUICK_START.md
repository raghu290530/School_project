# DÉMARRAGE RAPIDE - CTEF

## 🚀 Test en local (5 minutes)

### Étape 1 : Prérequis
- XAMPP, WAMP, ou MAMP installé
- Navigateur web moderne

### Étape 2 : Installation

1. **Copier les fichiers**
   - Copiez le dossier `phase1` dans `htdocs` (XAMPP) ou `www` (WAMP)

2. **Créer la base de données**
   - Ouvrez phpMyAdmin : http://localhost/phpmyadmin
   - Créez une base de données nommée `ctef_db`
   - Importez le fichier `database.sql`

3. **Vérifier la configuration**
   - Ouvrez `config/config.php`
   - Vérifiez que les paramètres sont corrects :
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'ctef_db');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     define('SITE_URL', 'http://localhost/phase1');
     ```

### Étape 3 : Premier test

1. **Accéder au site**
   - Ouvrez : http://localhost/phase1

2. **Se connecter en tant qu'admin**
   - Cliquez sur "Connexion"
   - Email : `admin@ctef.fr`
   - Mot de passe : `admin123`

3. **Explorer l'interface**
   - Tableau de bord
   - Paramètres
   - Utilisateurs
   - Matières
   - Groupes d'examen

### Étape 4 : Tester l'inscription

1. **Déconnectez-vous** (bouton en haut à droite)

2. **Créer une inscription test**
   - Cliquez sur "S'inscrire"
   - Remplissez le formulaire :
     - Prénom : Test
     - Nom : Candidat
     - Date de naissance : 01/01/2005
     - Classe : Terminale (ou autre)
     - Email : test@example.com
     - Téléphone : 0612345678
     - Adresse : 123 Rue Test
     - Ville : Paris
     - Code postal : 75001
     - Parent : Parent Test
     - Contact d'urgence : 0698765432
     - Mot de passe : test123
     - Confirmer : test123
   - Sélectionnez des matières
   - Cliquez sur "Valider l'inscription"

3. **Se connecter en tant qu'étudiant**
   - Email : test@example.com
   - Mot de passe : test123
   - Consultez votre espace personnel

### Étape 5 : Tester les fonctions Manager

1. **Créer un compte Manager**
   - Reconnectez-vous en tant qu'admin
   - Allez dans "Utilisateurs"
   - Créez un manager :
     - Email : manager@ctef.fr
     - Mot de passe : manager123
     - Rôle : Manager

2. **Se connecter en tant que Manager**
   - Déconnectez-vous
   - Connectez-vous avec manager@ctef.fr / manager123
   - Testez :
     - Gérer les inscriptions
     - Marquer un paiement comme reçu
     - Saisir des résultats
     - Générer des rapports

---

## 📋 Scénario de test complet

### 1. Configuration initiale (Admin)
- [ ] Se connecter en tant qu'admin
- [ ] Aller dans Paramètres
- [ ] Vérifier que "Registration open" = Ouvertes
- [ ] Aller dans "Groupes d'examen"
- [ ] Modifier les dates d'examen (ex: dans 1 mois)

### 2. Inscription de candidats
- [ ] Créer 3-5 inscriptions test avec différentes classes
- [ ] Vérifier les emails dans les logs (Admin > Journaux > Emails)

### 3. Gestion des paiements (Manager)
- [ ] Se connecter en tant que manager
- [ ] Aller dans "Gérer les inscriptions"
- [ ] Marquer 2-3 paiements comme reçus
- [ ] Vérifier les changements de statut

### 4. Saisie des résultats (Manager)
- [ ] Aller dans "Saisir les résultats"
- [ ] Sélectionner un candidat payé
- [ ] Entrer des notes pour toutes les matières
- [ ] Enregistrer

### 5. Consultation étudiant
- [ ] Se connecter avec un compte étudiant
- [ ] Vérifier l'affichage des résultats
- [ ] Vérifier le statut de paiement

### 6. Rapports (Manager)
- [ ] Aller dans "Rapports"
- [ ] Consulter la vue d'ensemble
- [ ] Consulter les classements
- [ ] Exporter en CSV

---

## 🔧 Dépannage rapide

### Erreur de connexion à la base de données
```
Solution : Vérifiez que MySQL est démarré dans XAMPP/WAMP
```

### Page blanche
```
Solution : Activez l'affichage des erreurs dans config/config.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Les emails ne s'envoient pas
```
Normal en local : Les emails sont enregistrés dans les logs mais pas envoyés
Vérifiez : Admin > Journaux > Emails
```

### Erreur 404
```
Solution : Vérifiez que le dossier s'appelle bien "phase1"
Ou modifiez SITE_URL dans config/config.php
```

---

## 📱 Test sur mobile

1. Trouvez votre IP locale :
   - Windows : `ipconfig` dans cmd
   - Mac/Linux : `ifconfig` dans terminal

2. Sur votre mobile (même réseau WiFi) :
   - Ouvrez : http://VOTRE_IP/phase1
   - Exemple : http://192.168.1.100/phase1

3. Testez la responsivité :
   - Navigation
   - Inscription
   - Consultation des résultats

---

## ✅ Checklist avant déploiement OVH

- [ ] Tous les tests locaux passent
- [ ] Les inscriptions fonctionnent
- [ ] Les paiements peuvent être marqués
- [ ] Les résultats s'affichent correctement
- [ ] Les rapports se génèrent
- [ ] L'interface est responsive
- [ ] Pas d'erreurs PHP
- [ ] Les logs fonctionnent

**Prêt pour OVH ? Consultez INSTALLATION_OVH.md**

---

## 🎓 Comptes de test créés

Après avoir suivi ce guide, vous aurez :

| Rôle | Email | Mot de passe |
|------|-------|--------------|
| Admin | admin@ctef.fr | admin123 |
| Manager | manager@ctef.fr | manager123 |
| Étudiant | test@example.com | test123 |

⚠️ **Changez tous ces mots de passe en production !**

---

## 📞 Besoin d'aide ?

1. Consultez README.md pour la documentation complète
2. Consultez GUIDE_UTILISATEUR.md pour l'utilisation
3. Vérifiez les logs dans Admin > Journaux
4. Contactez : contact@ctef.fr

---

**Temps estimé : 5-10 minutes**
**Difficulté : Facile**

Bon test ! 🚀
