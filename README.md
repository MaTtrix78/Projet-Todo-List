# Projet PHP – ToDo List

Application web de gestion de listes de tâches développée en PHP et MySQL. Elle permet à chaque utilisateur de créer un compte, d'organiser ses listes, de gérer ses tâches (statut, priorité, échéance), de les filtrer ou trier et de suivre son avancement depuis un tableau de bord.

---

## Prérequis

- Serveur web local avec **PHP 8.2 ou supérieur** et extension **PDO MySQL** (ex. WampServer, XAMPP, Laragon)
- Serveur de base de données **MySQL** (avec phpMyAdmin ou client en ligne de commande)
- **Git** pour cloner le dépôt

---

## Installation pas à pas

### 1. Cloner le dépôt

Ouvrez un terminal dans le répertoire racine de votre serveur web (ex. `C:\wamp64\www` sous WampServer ou `htdocs` sous XAMPP) et exécutez :

```bash
git clone https://github.com/MaTtrix78/Projet-Todo-List.git
cd Projet-Todo-List
```

### 2. Créer et initialiser la base de données

1. Ouvrez **phpMyAdmin** (`http://localhost/phpmyadmin`).
2. Allez dans l'onglet **Importer** (le script `bdd.sql` exécute automatiquement `DROP DATABASE IF EXISTS todo_app` puis `CREATE DATABASE todo_app` avec l'interclassement `utf8mb4_unicode_ci`).
3. Sélectionnez le fichier `bdd.sql` situé à la racine du projet et cliquez sur **Exécuter**.
4. Vérifiez que la base `todo_app` contient bien les trois tables (`utilisateur`, `liste`, `tache`) ainsi que les données de test (2 utilisateurs, 4 listes, 20 tâches).

### 3. Configurer la connexion à la base de données

Ouvrez le fichier `inc/connexion_bdd.php` et vérifiez les paramètres de connexion à MySQL selon votre environnement local :

```php
$dsn = 'mysql:host=localhost;dbname=todo_app;charset=utf8mb4';
$utilisateurBdd = 'root';
$motDePasseBdd = '';
```

> Sous WampServer par défaut, l'identifiant est `root` et le mot de passe est vide (`''`).

### 4. Lancer l'application

1. Démarrez les services **Apache** et **MySQL** dans WampServer (ou votre serveur local).
2. Ouvrez votre navigateur à l'adresse suivante :
   `http://localhost/Projet-Todo-List/index.php`

---

## Comptes de test

Le script `bdd.sql` crée automatiquement deux comptes utilisateurs accompagnés de 4 listes et 20 tâches couvrant tous les statuts (`a_faire`, `en_cours`, `terminee`) et toutes les priorités (`basse`, `moyenne`, `haute`, `urgente`) :

| Identifiant | Email             | Mot de passe          |
| ----------- | ----------------- | --------------------- |
| `alice`     | `alice@exemple.fr` | `MotDePasseAlice123!` |
| `bob`       | `bob@exemple.fr`   | `MotDePasseBob456!`   |

---

## Structure du projet

```text
Projet-Todo-List/
├── css/
│   └── style.css          # Feuille de style principale de l'application
├── inc/
│   ├── connexion_bdd.php  # Connexion PDO à MySQL (try/catch + error_log)
│   ├── connexion.php      # Page et traitement de la connexion utilisateur
│   ├── deconnexion.php    # Traitement de la déconnexion
│   ├── entete.php         # Gabarit haut de page (HTML <head>, menu et messages flash)
│   ├── fonctions.php      # Fonctions utilitaires, libellés, filtrage et tri
│   ├── init.php           # Démarrage commun (session, ini_set, inclusions)
│   ├── inscription.php    # Page et traitement de l'inscription utilisateur
│   ├── introuvable.php    # Gabarit de la page 404
│   ├── listes.php         # Page « Mes listes » (consultation, création, renommage, suppression)
│   ├── pied.php           # Gabarit bas de page (pied de page et fermeture HTML)
│   ├── requetes.php       # Requêtes SQL préparées PDO
│   └── tache.php          # Page d'une liste (tâches, filtres, tri et actions)
├── bdd.sql                # Script de création de la base, des tables et des données de test
├── index.php              # Page d'accueil / Tableau de bord
└── README.md              # Documentation du projet
```

---

## Fonctionnalités

- **Gestion des comptes** : inscription avec contrôle des saisies et hachage sécurisé du mot de passe (`password_hash()` / `password_verify()`), connexion, déconnexion et accès restreint aux pages privées.
- **Gestion des listes** : affichage des listes personnelles avec compteur de tâches et pourcentage d'avancement, création, renommage et suppression (entraînant la suppression en cascade des tâches associées).
- **Gestion des tâches** : création, changement de statut (`À faire`, `En cours`, `Terminée`), attribution d'une priorité (`Basse`, `Moyenne`, `Haute`, `Urgente`), gestion d'une échéance et suppression.
- **Filtres, recherche et tri** : filtrage par statut et priorité, recherche par mot-clé dans le titre et tri dynamique des tâches (titre, échéance, date de création).
- **Tableau de bord** : récapitulatif chiffré des tâches de l'utilisateur connecté et affichage des 5 prochaines tâches non terminées classées par échéance.
- **Sécurité et gestion des erreurs** : requêtes préparées PDO, échappement HTML (`htmlspecialchars()`), protection des routes privées par session, validation côté serveur et journalisation des erreurs techniques via `error_log()` sans exposition côté client.
