# Conventions de SmartCampus

Laravel 13, PHP 8.4, Blade, Alpine, Tailwind 4. Point d'entrée : `docs/PASSATION.md`. Structure : `docs/ARCHITECTURE.md`. Décisions dans `docs/decisions/`, règles métier dans `docs/REGLES-METIER.md`, direction visuelle dans `DESIGN.md`.

## Langue

Code, identifiants, commentaires et commits en anglais. Interface en français simple, apostrophe courbe (’), sans emoji ni tiret cadratin. Vouvoiement.

## Séparation des écoles

- Une donnée d'école étend `SchoolModel` : filtre automatique, `school_id` rempli seul, erreur si aucune école n'est définie.
- `User` n'est pas filtré : passer par `$school->users()` ou vérifier `school_id`. Jamais de `User::find()` avec un identifiant venu d'un formulaire.
- `DB::table()` et les règles `exists` et `unique` ne sont pas filtrés : utiliser `App\Support\InSchool`.
- Tables créées avec `SchoolBlueprint::create` et `SchoolBlueprint::link` : la base refuse un lien entre deux écoles.
- Chaque écran a un test d'accès croisé : l'adresse d'une donnée d'une autre école répond 404.

## Droits

- `App\Enums\Permission` et `App\Enums\Role`. Sur la route : `->middleware('can:students.view')`.
- La permission ne suffit pas : vérifier l'objet. Un enseignant ne touche qu'à ses cours, un responsable qu'à ses filières (`programs.head_id`), un étudiant qu'à son dossier, un parent qu'aux enfants dont `granted_at` est rempli.
- Un nouveau formulaire est refusé dans la démo tant que sa route n'est pas dans `ProtectDemo`.
- Une action sensible appelle `ActivityLog::record('domaine.action', 'Phrase en français')`.

## Règles de code

- Contrôleurs courts : validation, appel d'un service, réponse. Règles métier dans `app/Services/<Domaine>`.
- Notes et moyennes : entiers en centièmes, avec `App\Support\Score`. Argent : entiers en F CFA, avec `App\Support\Money`.
- `Finance` concerne l'argent des étudiants, `Billing` l'abonnement de l'école. Le moyen « Reprise » (`PaymentMethod::Opening`) ne vient que de l'import.
- Opérations liées dans `DB::transaction`, avec `lockForUpdate()` pour les numéros et les soldes.
- Le chargement paresseux est interdit hors production : précharger les relations avec `with()`.
- PDF : `App\Services\PdfService`, mise en page en tableaux.
- Listes paginées. SQL portable entre SQLite et MySQL.
- Aucun script dans la page : la politique de sécurité le bloque. Données pour Alpine avec `<x-data :value="..."/>`, lues dans `resources/js`.

## Interface

- `<x-layouts.app title="..." :back="...">`, avec un emplacement `actions`.
- Composants : `x-field` (étiquette, erreur, aide, `options` pour une liste), `x-status tone="good|warn|bad|info"`, `x-empty`, `x-icon`, `x-chart.bars`, `x-chart.columns`.
- Classes : `btn btn-main|btn-line|btn-plain|btn-small`, `sheet`, `table table-stack` avec `data-label` sur chaque cellule, `num`, `input`, `label`, `hint`.
- Conçu à 360 px. Zones tactiles d'au moins 44 px. L'état est toujours écrit, jamais donné par la couleur seule.
- Confirmation : `data-confirm="Question ?"` sur le formulaire.
- Dans les espaces de travail, pas d'animation.

## Tests

PHPUnit, base SQLite en mémoire. `Tests\Concerns\CreatesSchool` crée une école, des membres, des étudiants et ouvre une session.

    php vendor/bin/phpunit tests/Feature/NomDuTest.php
    php vendor/bin/pint app database routes tests

## Interdits

Lire ou afficher un fichier d'environnement ou une clé. Mettre une vraie personne, une vraie école ou un vrai numéro dans le code ou les données : adresses en `example.test`.
