# 📚 DOCUMENTATION CTEF - INDEX

Bienvenue dans la documentation du système de gestion d'examens CTEF.

---

## 🚀 DÉMARRAGE

### Pour commencer immédiatement
👉 **[QUICK_START.md](QUICK_START.md)** - Démarrage rapide (5 minutes)
- Installation locale
- Premier test
- Scénarios de test

---

## 📖 DOCUMENTATION PRINCIPALE

### 1. Vue d'ensemble du projet
👉 **[PROJET_RESUME.md](PROJET_RESUME.md)** - Résumé complet
- Toutes les fonctionnalités
- Structure de la base de données
- Identifiants par défaut
- Workflow complet
- Checklist de déploiement

### 2. Documentation technique
👉 **[README.md](README.md)** - Documentation technique
- Description du projet
- Prérequis
- Installation détaillée
- Configuration
- Structure des fichiers
- Sécurité

### 3. Installation sur OVH
👉 **[INSTALLATION_OVH.md](INSTALLATION_OVH.md)** - Guide d'installation OVH
- Étapes détaillées pour OVH
- Configuration FTP
- Configuration base de données
- Configuration SMTP
- Dépannage

### 4. Guide utilisateur
👉 **[GUIDE_UTILISATEUR.md](GUIDE_UTILISATEUR.md)** - Guide pour non-techniques
- Première connexion
- Préparer une nouvelle année
- Gérer les inscriptions
- Envoyer les convocations
- Saisir les résultats
- Générer des rapports
- Résolution de problèmes

---

## 📂 FICHIERS IMPORTANTS

### Configuration
- `config/config.php` - Configuration principale (DB, site URL)
- `config/database.php` - Connexion base de données
- `.htaccess` - Configuration Apache
- `composer.json` - Dépendances PHP

### Base de données
- `database.sql` - Structure complète avec données par défaut

### Code source
- `index.php` - Page d'accueil
- `login.php` - Connexion
- `register.php` - Inscription des candidats
- `logout.php` - Déconnexion
- `unauthorized.php` - Accès refusé

### Interfaces
- `admin/` - Interface administrateur (6 pages)
- `manager/` - Interface manager (6 pages)
- `student/` - Interface étudiant (1 page)

### Ressources
- `assets/css/style.css` - Styles personnalisés
- `assets/js/main.js` - JavaScript
- `includes/` - Fichiers communs (header, footer, fonctions, emails)

---

## 🎯 PAR PROFIL UTILISATEUR

### Vous êtes développeur ?
1. Lisez **[README.md](README.md)**
2. Consultez **[QUICK_START.md](QUICK_START.md)** pour tester
3. Référez-vous à **[PROJET_RESUME.md](PROJET_RESUME.md)** pour les détails

### Vous êtes administrateur système ?
1. Suivez **[INSTALLATION_OVH.md](INSTALLATION_OVH.md)**
2. Consultez **[README.md](README.md)** section Configuration
3. Utilisez **[PROJET_RESUME.md](PROJET_RESUME.md)** pour la checklist

### Vous êtes utilisateur final (non-technique) ?
1. Lisez **[GUIDE_UTILISATEUR.md](GUIDE_UTILISATEUR.md)**
2. Consultez **[QUICK_START.md](QUICK_START.md)** section "Scénario de test"
3. Référez-vous à **[PROJET_RESUME.md](PROJET_RESUME.md)** pour le workflow

---

## 🔑 INFORMATIONS ESSENTIELLES

### Identifiants par défaut
```
Admin:
- Email: admin@ctef.fr
- Mot de passe: admin123

Base de données:
- Nom: ctef_db
- Utilisateur: root (local) / à configurer (OVH)
- Mot de passe: vide (local) / à configurer (OVH)
```

⚠️ **IMPORTANT : Changez le mot de passe admin après l'installation !**

### URLs importantes
```
Page d'accueil: https://ctef.fr
Connexion: https://ctef.fr/login.php
Inscription: https://ctef.fr/register.php
Admin: https://ctef.fr/admin/dashboard.php
Manager: https://ctef.fr/manager/dashboard.php
Étudiant: https://ctef.fr/student/dashboard.php
```

---

## 📊 STATISTIQUES DU PROJET

### Code source
- **31 fichiers PHP** (pages et includes)
- **1 fichier CSS** personnalisé
- **1 fichier JavaScript**
- **1 fichier SQL** (structure + données)

### Base de données
- **11 tables** relationnelles
- **Données par défaut** :
  - 1 administrateur
  - 2 groupes d'examen
  - 15 matières
  - 12 niveaux Tamil
  - 12 paramètres système

### Documentation
- **5 fichiers Markdown** (ce fichier inclus)
- **~500 lignes** de documentation
- **En français** pour faciliter l'utilisation

---

## ✨ FONCTIONNALITÉS CLÉS

### Pour les étudiants
✅ Inscription en ligne
✅ Sélection des matières
✅ Consultation des résultats
✅ Réception d'emails automatiques

### Pour les managers
✅ Gestion des inscriptions
✅ Saisie des résultats
✅ Envoi des convocations
✅ Génération de rapports

### Pour les admins
✅ Toutes les fonctions manager
✅ Gestion des utilisateurs
✅ Configuration du système
✅ Gestion des matières et examens

---

## 🔒 SÉCURITÉ

✅ Mots de passe hashés (bcrypt)
✅ Protection CSRF
✅ Protection SQL injection
✅ Protection XSS
✅ Sessions sécurisées
✅ Journalisation complète

---

## 📞 SUPPORT

### Documentation
- Consultez les fichiers Markdown ci-dessus
- Vérifiez les commentaires dans le code source

### Logs système
- Admin > Journaux > Activité
- Admin > Journaux > Emails

### Contact
- Email : contact@ctef.fr

---

## 🎓 ORDRE DE LECTURE RECOMMANDÉ

### Installation initiale
1. **QUICK_START.md** - Test rapide en local
2. **INSTALLATION_OVH.md** - Déploiement sur OVH
3. **README.md** - Configuration détaillée

### Utilisation quotidienne
1. **GUIDE_UTILISATEUR.md** - Guide complet
2. **PROJET_RESUME.md** - Référence rapide

### Développement/Maintenance
1. **README.md** - Architecture
2. **PROJET_RESUME.md** - Spécifications complètes
3. Code source avec commentaires

---

## ✅ CHECKLIST RAPIDE

### Avant de commencer
- [ ] J'ai lu QUICK_START.md
- [ ] J'ai testé en local
- [ ] J'ai compris le workflow

### Pour l'installation
- [ ] J'ai suivi INSTALLATION_OVH.md
- [ ] La base de données est importée
- [ ] La configuration est correcte
- [ ] Le site est accessible

### Pour l'utilisation
- [ ] J'ai lu GUIDE_UTILISATEUR.md
- [ ] J'ai changé le mot de passe admin
- [ ] J'ai configuré les paramètres
- [ ] J'ai testé une inscription

---

## 🎉 PRÊT À COMMENCER ?

1. **Test local** → [QUICK_START.md](QUICK_START.md)
2. **Installation OVH** → [INSTALLATION_OVH.md](INSTALLATION_OVH.md)
3. **Utilisation** → [GUIDE_UTILISATEUR.md](GUIDE_UTILISATEUR.md)

---

**Version 1.0 - 2024**
**Centre Tamoul d'Enseignements en France**

Bonne utilisation ! 🚀
