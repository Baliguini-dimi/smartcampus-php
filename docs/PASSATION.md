# Passation

Pour toute personne ou tout outil qui reprend le code. Mis à jour le 26 décembre 2026. Les conventions de code sont dans `AGENTS.md`.

## En bref

Laravel 13 et PHP 8.4, un seul projet, rendu serveur en Blade. Alpine pour les interactions, Tailwind 4 pour le style, GSAP sur les pages publiques seulement. SQLite pour les tests et la démo, MySQL 8.4 prévu pour une vraie école.

## Où se trouve quoi

| Sujet | Emplacement |
|---|---|
| Règles métier | `app/Services/{Schooling,Grading,Finance,Dashboard}` |
| Rôles et permissions | `app/Enums/Role.php`, `app/Enums/Permission.php` |
| Séparation des écoles | `app/Models/SchoolModel.php`, `app/Support/{CurrentSchool,InSchool,SchoolBlueprint}.php` |
| Routes | un fichier par domaine dans `routes/` |
| Couleurs et tailles | `resources/css/tokens.css` |
| Mode hors ligne | `public/sw.js`, `public/offline.html` |
| Messages en français | `resources/lang/fr` |

## Règles à ne pas casser

1. **Une école ne lit jamais les données d'une autre.** Le filtre est automatique sur `SchoolModel`, mais pas sur `User`, `DB::table()` ni les règles `exists` et `unique`.
2. **Un résultat délibéré n'est jamais recalculé.** Une correction crée une nouvelle version, avec les règles et coefficients du jour du jury.
3. **Personne ne valide ses propres notes, personne n'annule seul un paiement.**
4. **Un reçu ne se supprime pas.** Il est annulé et garde son numéro.
5. **Notes en centièmes, argent en francs entiers.** Jamais de nombre à virgule.
6. **Le service worker ne garde que les notes et l'emploi du temps.** Ne jamais y ajouter les finances ou une liste de personnes. Changer `VERSION` quand son contenu change.

## Installer pour une vraie école

Rien n'a encore été installé en production. À prévoir : MySQL 8.4, HTTPS, une adresse d'envoi d'e-mails, le mode démo éteint, les migrations, puis le premier compte de plateforme. Aucune commande ne crée ce compte pour l'instant.

Sauvegarder la base et `storage/app/private`, qui contient les pièces des étudiants, et tester une restauration.

Avant toute donnée réelle : formalités auprès de l'ARTCI, règles de calcul relues par l'école, avis juridique sur la durée de conservation.

## Limites connues

- Mesures faites sur un PC avec SQLite. Ni MySQL ni l'image Docker n'ont encore été essayés : le workflow GitHub est écrit pour cela.
- Deux semestres par année au plus. Les découpages libres d'un BTS ne sont pas gérés.
- Pas de suppression d'une filière, d'une UE, d'une matière, d'un groupe ou d'une salle.
- La part de l'État pour un étudiant affecté n'est pas suivie échéance par échéance.
- Une caisse ouverte par un compte désactivé ne peut être fermée par personne.
- Un nouveau créneau ne tient pas compte des déplacements ponctuels déjà saisis.
- Avec SQLite, les noms accentués sont classés après les autres.
- La relance WhatsApp s'adresse au contact d'urgence si l'étudiant n'a pas de numéro : à restreindre aux mineurs avant un usage réel.
- Hors de cette version : quiz, supports de cours, assistant IA, bibliothèque, logement, transport, paiement en ligne.
