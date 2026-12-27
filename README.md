# SmartCampus

[![Tests](https://github.com/Baliguini-dimi/smartcampus-php/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/Baliguini-dimi/smartcampus-php/actions/workflows/tests.yml)

Logiciel de gestion en ligne pour les écoles supérieures privées, du BTS au master : inscriptions, emploi du temps, absences, notes, délibérations, frais de scolarité. Une seule installation accueille plusieurs écoles, séparées les unes des autres, chacune avec son abonnement.

**[Voir la démonstration](https://smartcampus-demo.onrender.com)** : données fictives, un bouton par métier, sans mot de passe. Après une période sans visite, le premier affichage peut prendre un moment.

![Accueil de la direction dans SmartCampus](public/screens/direction.webp)

> **État du projet :** en développement. Aucune école ne l'utilise à ce jour, les personnes et les notes affichées sont fictives, et les paiements d'abonnement sont simulés.

## Ce que fait le logiciel

| Métier | Ce qu'il y fait |
|---|---|
| Direction | Tableau de bord, équipe, délibérations, import des étudiants, réglages, journal, abonnement |
| Scolarité | Dossiers, inscriptions, groupes, emploi du temps sans conflit, documents vérifiables par QR code |
| Responsable de filière | Contrôle et publication des notes. Personne ne valide ses propres notes |
| Enseignant | Appel et saisie des notes sur téléphone, avec un brouillon gardé si le réseau tombe |
| Comptabilité | Échéances, encaissements, reçus numérotés, caisse, impayés, relances WhatsApp |
| Étudiant | Notes publiées, emploi du temps, absences, frais, documents |
| Parent | Suivi de son enfant, avec l'accord de l'étudiant s'il est majeur |
| Plateforme | Ouverture et vérification des écoles, suivi des abonnements |

Côté public : une page par école avec préinscription, l'ouverture d'une école avec 30 jours d'essai et la vérification d'un document.

| Saisie des notes | Paiements |
|---|---|
| ![Saisie des notes d'un groupe](public/screens/saisie.webp) | ![Liste des paiements](public/screens/paiements.webp) |

## Lancer en local

Il faut PHP 8.4 avec les extensions `gd`, `intl`, `mbstring`, `pdo_sqlite` et `zip`, Composer 2, Node 22 et Bash (Git Bash sous Windows).

```bash
composer install
npm ci
npm run build
bash scripts/demo.sh
```

Ouvrir <http://localhost:4800/login> et choisir un métier. La création des données prend environ 30 secondes la première fois. Aucun fichier d'environnement n'est nécessaire.

La démo n'enregistre que certaines actions. Pour tout essayer sur une base vide, sans ce blocage : `bash scripts/local.sh`, puis <http://localhost:4820>. Le compte à utiliser est écrit en tête du script ; il demande une application de codes sur téléphone.

## Tester

```bash
php vendor/bin/phpunit
php vendor/bin/pint --test
```

GitHub relance ces tests sur SQLite et sur MySQL 8.4, puis construit l'image de la démo.

## Technique

Laravel 13, PHP 8.4, Blade, Alpine, Tailwind 4, GSAP sur les pages publiques. SQLite pour les tests et la démo, MySQL 8.4 pour une vraie école.

## Documentation

| Pour | Lire |
|---|---|
| Reprendre le projet | [Passation](docs/PASSATION.md), le point d'entrée |
| Comprendre le code | [Architecture](docs/ARCHITECTURE.md), [Base de données](docs/BASE-DE-DONNEES.md) |
| Modifier le code | [Guide du développeur](docs/GUIDE-DEVELOPPEUR.md), [Conventions](AGENTS.md) |
| Installer et maintenir | [Exploitation](docs/EXPLOITATION.md), [Démonstration](docs/DEMO.md) |
| Utiliser le logiciel | [Guide d'utilisation](docs/GUIDE-UTILISATION.md) |
| Connaître les règles | [Règles métier et leurs sources](docs/REGLES-METIER.md) |
| Savoir pourquoi | [Décisions techniques](docs/decisions) |
| Toucher à l'interface | [Direction visuelle](DESIGN.md), [Logo](docs/LOGO.md) |

## Licence

Tous droits réservés. Le code est visible, mais aucune licence n'autorise à le copier, le modifier ou l'exploiter sans l'accord écrit de son auteur. Les bibliothèques utilisées gardent leur propre licence.

Les photos montrent des personnes qui ont accepté d'y figurer pour ce projet. Elles ne sont pas réutilisables.
