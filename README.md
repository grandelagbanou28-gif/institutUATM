# InstitutUATM — UATM GASA Formation 🌍

> Site web vitrine de l'**Institut UATM GASA Formation** — Université Privée du Bénin · Depuis 1992.

![HTML](https://img.shields.io/badge/HTML-5-orange)
![CSS](https://img.shields.io/badge/CSS-3-blue)
![JS](https://img.shields.io/badge/JavaScript-ES6-yellow)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple)

## ✨ Sections du site

- 🏠 **Accueil** — présentation de l'institut et de son slogan « Le Générateur d'Avenir »
- 🎓 **Facultés** — filières et formations proposées
- 📝 **Admissions** — comment rejoindre l'établissement
- 🔬 **Recherche** — innovation et savoir
- 🏘️ **Hébergement** — la vie sur le campus
- 📰 **Actualités** — nouvelles et événements
- 📞 **Contact** — formulaire de contact relié à un backend PHP

## 🧰 Technologies

- **HTML5 / CSS3 / JavaScript** — interface responsive, aucune dépendance front lourde
- **PHP 7.4+** (backend) — traitement des formulaires de contact
- **MySQL** — stockage des messages via **PDO** (`config/db.php`)
- **Google Fonts** (Cormorant Garamond, Nunito Sans) + **Font Awesome** pour le style

## 🚀 Installation locale

Ce projet se lance sans `npm` : il suffit d'un serveur **Apache + PHP** (XAMPP/WAMP) puis de cloner le dossier dans `htdocs`.

```bash
# 1. Cloner le dépôt dans le dossier web de XAMPP/WAMP
git clone https://github.com/grandelagbanou28-gif/institutUATM.git C:\xampp\htdocs\institutUATM

# 2. Démarrer Apache (et MySQL) dans XAMPP

# 3. Créer la base de données uatm_gasa_db
#    via phpMyAdmin (export/import fourni si disponible)

# 4. Ouvrir le site
http://localhost/institutUATM
```

> 💡 Sans serveur PHP, le site s'affiche mais le formulaire de contact n'enregistrera pas les messages (page hors ligne).

## ⚙️ Configuration

La connexion à la base et les emails administrateurs se configurent dans `config/db.php` :

```php
define('DB_HOST',    'localhost');      // Hôte MySQL
define('DB_NAME',    'uatm_gasa_db');   // Nom de la base
define('DB_USER',    'root');           // Utilisateur
define('DB_PASS',    '');               // Mot de passe (vider pour XAMPP)
define('ADMIN_EMAIL', 'info@uatm-gasa.com');
```

> ⚠️ **Sécurité** : `config/db.php` ne doit jamais être accessible publiquement (hors racine web, ou protégé par `.htaccess`).

Le formulaire de contact intègre un **anti-spam** : maximum `MAX_REQUESTS` (10) tentatives par IP en 10 minutes.

## 📁 Structure du projet

```
institutUATM/
├── index.html          # Page principale (toutes les sections)
├── style.css           # Styles du site
├── script.js           # Interactions et animations
├── contact.php         # Traitement du formulaire de contact
├── config/
│   ├── db.php          # Connexion PDO MySQL + paramètres
│   ├── database/       # Schéma / scripts SQL
│   └── admin/          # Module d'administration des messages
└── *.webp              # Images et visuels
```

## 📄 Licence

Projet académique de l'**Institut UATM GASA Formation** — Université Privée du Bénin.