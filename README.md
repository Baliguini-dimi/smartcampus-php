# SmartCampus

Application de gestion pour les écoles privées de l'enseignement supérieur : inscriptions, emploi du temps, absences, notes, délibérations, frais de scolarité. Une installation accueille plusieurs écoles, séparées les unes des autres.

Le projet est en développement. Il n'est utilisé par aucune école à ce jour, et les données fournies sont fictives.

## Ce qu'elle fait

- **Étudiant et parent** : notes publiées, emploi du temps, absences, frais, documents. Un parent n'accède au dossier d'un étudiant majeur qu'avec son accord.
- **Enseignant** : appel et saisie des notes sur téléphone, avec un brouillon gardé si le réseau tombe.
- **Responsable de filière** : validation des notes. Personne ne valide les notes de ses propres cours.
- **Scolarité** : dossiers, inscriptions, groupes, emploi du temps avec contrôle des conflits, certificats et relevés vérifiables par QR code.
- **Comptabilité** : échéances, encaissements, reçus numérotés, caisse, impayés. Une annulation demande deux personnes.
- **Direction** : tableau de bord, délibérations, équipe, réglages, journal.
- **Public** : présentation des formations, préinscription, vérification d'un document.

## Essayer en local

Il faut PHP 8.4 (extensions gd, intl, pdo_sqlite, zip), Composer et Node 22.

```bash
composer install
npm ci
npm run build
bash scripts/demo.sh
```

La démo s'ouvre sur http://localhost:4800. La première fois, la création des données prend environ 30 secondes. `FRESH=1 bash scripts/demo.sh` les recrée.

## Tests

```bash
php vendor/bin/phpunit
php vendor/bin/pint --test
```

## Documentation

- [docs/PASSATION.md](docs/PASSATION.md) : reprendre le code
- [docs/DEMO.md](docs/DEMO.md) : données fictives et démo publique
- [docs/REGLES-METIER.md](docs/REGLES-METIER.md) : règles LMD, BTS et données personnelles, avec leurs sources
- [docs/decisions](docs/decisions) : choix techniques
- [DESIGN.md](DESIGN.md) : direction visuelle
