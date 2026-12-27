# Plan du projet

## Livré au 27 décembre 2026

| Lot | Contenu | Fichiers |
|---|---|---|
| Socle | Écoles séparées, rôles, connexion, double authentification, journal | `app/{Enums,Models,Support}`, `app/Http/Middleware`, `database/migrations` |
| Interface | Tokens, composants, site public et ses animations | `DESIGN.md`, `resources/` |
| Scolarité | Années, filières, inscriptions, emplois du temps, absences | `app/Services/Schooling`, `app/Http/Controllers/Schooling` |
| Notes | Saisie, validation, délibération, rattrapage, relevés | `app/Services/Grading`, `app/Http/Controllers/Grading` |
| Finances | Échéanciers, encaissements, reçus, relances, caisse | `app/Services/Finance`, `app/Http/Controllers/Finance` |
| Communication | Annonces, messages | `app/Http/Controllers/Communication` |
| Pilotage | Un tableau de bord par rôle, école fictive | `app/Services/Dashboard`, `database/seeders` |
| Mise en service | PWA, démo, image Docker, tests GitHub | `public/sw.js`, `docker/`, `render.yaml`, `.github/` |
| Abonnement | Factures, essai, lecture seule, paiement simulé | `app/Services/Billing`, `config/billing.php` |
| Écoles en ligne | Inscription, vérification, page de vente | `SchoolOpening`, `SignupController`, `resources/views/public/product.blade.php` |
| Import | Étudiants et argent déjà versé, depuis Excel | `StudentImport`, `StudentImportFile` |

## À faire

- Hébergement avec MySQL, sauvegardes et envoi d'e-mails.
- Paiement réel avec Jèko.
- Photos propres à chaque école.
- Rappels par e-mail.

Hors périmètre : quiz, supports de cours, assistant IA, bibliothèque, logement, transport, stages, encaissement en ligne de la scolarité.
