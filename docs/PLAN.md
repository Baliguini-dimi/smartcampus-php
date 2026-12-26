# Plan de la refonte

| Lot | Contenu | Fichiers |
|---|---|---|
| Socle | Écoles séparées, rôles, connexion, double authentification, journal | `app/{Enums,Models,Support}`, `app/Http/Middleware`, `database/migrations` |
| Interface | Tokens, composants, site public | `DESIGN.md`, `resources/` |
| Scolarité | Années, filières, inscriptions, emplois du temps, absences | `app/Services/Schooling`, `app/Http/Controllers/Schooling` |
| Notes | Saisie, validation, délibération, rattrapage, relevés | `app/Services/Grading`, `app/Http/Controllers/Grading` |
| Finances | Échéanciers, encaissements, reçus, relances, caisse | `app/Services/Finance`, `app/Http/Controllers/Finance` |
| Communication | Annonces, messages | `app/Http/Controllers/Communication` |
| Pilotage | Un tableau de bord par rôle, école fictive | `app/Services/Dashboard`, `database/seeders` |
| Mise en service | PWA, démo, image Docker, tests GitHub, passation | `public/sw.js`, `docker/`, `render.yaml`, `.github/` |

Hors de cette version : quiz, supports de cours, assistant IA, bibliothèque, logement, transport, stages, paiement en ligne.
