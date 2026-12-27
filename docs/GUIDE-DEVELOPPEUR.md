# Guide du développeur

Les conventions courtes sont dans [AGENTS.md](../AGENTS.md), qui fait référence. Ce guide montre comment les appliquer.

## Travailler au quotidien

1. Lancer `bash scripts/demo.sh` pour voir l'application remplie, ou `bash scripts/local.sh` pour enregistrer librement.
2. Modifier le PHP ou une vue, puis recharger la page.
3. Après une modification dans `resources/css` ou `resources/js`, ou une classe Tailwind nouvelle dans une vue, relancer `npm run build`.

Hors production, oublier de précharger une relation provoque une erreur. C'est voulu : ajouter `with()` à la requête.

La démo tourne en mode production, pour ressembler au vrai site. `local.sh` est plus strict sur les relations, mais n'applique pas la politique de contenu.

## Ajouter un écran, pas à pas

Exemple imaginaire : une liste de stages, avec une ligne par étudiant. Les stages ne sont pas prévus au plan, ils servent seulement d'illustration. Dans le code, `ApplicationController` (préinscriptions) et `StudentController` montrent des écrans semblables.

1. **Droit.** Choisir une permission dans `app/Enums/Permission.php`. En ajouter une seulement si aucune ne convient, puis la donner aux rôles dans `Role::permissions()`. Attention à qui la possède déjà : `students.view` ouvre aussi l'écran au responsable de filière, `students.manage` le limite à la scolarité et à la direction.
2. **Table.** Si besoin, une migration avec `SchoolBlueprint` et un modèle qui étend `SchoolModel`.

   ```php
   SchoolBlueprint::create('internships', function (Blueprint $table) {
       SchoolBlueprint::link($table, 'student_id', 'students');
       $table->string('company');
   });
   ```

   Puis `FRESH=1 bash scripts/demo.sh`, sinon la base de la démo n'a pas la nouvelle table.

3. **Service.** La règle métier dans `app/Services/<Domaine>`. Plusieurs écritures liées vont dans `DB::transaction`. Un refus lève `ValidationException::withMessages`, avec une phrase claire en français.
4. **Contrôleur.** Valider, appeler le service, répondre. Si le rôle ne voit qu'une partie des étudiants, partir de `Student::visibleTo($user)`. Pour un identifiant venu d'un formulaire, utiliser `InSchool::exists('students')`, jamais `exists:students,id`.
5. **Route.** Dans le fichier du domaine, avec `->middleware('can:...')`. Placer une adresse fixe avant une adresse à paramètre : `etudiants/importer` avant `etudiants/{student}`.
6. **Vue.** `<x-layouts.app title="..." :back="...">`, puis `x-field`, `x-empty`, `x-status`. Regarder `DESIGN.md` avant de créer un style.
7. **Menu.** Si l'écran est une entrée principale, l'ajouter dans `app/Support/Navigation.php`. Les quatre premières entrées d'un rôle forment la barre du téléphone.
8. **Journal.** `ActivityLog::record('domaine.action', 'Phrase en français')` pour une action sensible.
9. **Démo.** Un formulaire est refusé par défaut. L'autoriser dans `ProtectDemo` seulement s'il est sans danger entre visiteurs, sinon afficher `<x-demo-note route="..." />`.
10. **Tests.** Voir plus bas.
11. **Contrôle à l'œil.** À 360 px et sur ordinateur, avec le clavier, et sans erreur dans la console.

## Pièges fréquents

| Piège | Conséquence | À faire |
|---|---|---|
| `User::find($id)` avec un identifiant de formulaire | Accès à un compte d'une autre école | `$school->users()->findOrFail($id)` |
| `DB::table('students')` | Voit toutes les écoles | Passer par le modèle |
| Écrire un script dans une page | Bloqué par le navigateur | `resources/js`, avec les données dans `<x-data>` |
| Calculer un montant ou une note avec des décimales | Erreurs d'arrondi | `Money` et `Score` |
| Lire un solde ou un numéro sans verrou | Doublon entre deux personnes | `SchoolLock::acquire()` au début de la transaction |
| Recalculer un ancien résultat | Un relevé déjà remis change | Lire `snapshot` |
| Nouvelle colonne de date dans la démo | Elle vieillit | La déclarer dans `RefreshDemo` |

## Tester

```bash
php vendor/bin/phpunit                                  # tout, une à deux minutes
php vendor/bin/phpunit tests/Feature/Finance            # un domaine
php vendor/bin/phpunit --filter test_name               # un test
php vendor/bin/pint app database routes tests           # corrige la mise en forme
```

Les tests utilisent SQLite en mémoire et n'ont besoin d'aucun réglage. `Tests\Concerns\CreatesSchool` fournit l'essentiel :

```php
$school = $this->createSchool();
$this->enter($this->createMember($school, Role::Registrar));  // connexion, double authentification comprise
$student = $this->createStudent($school);
$count = $this->inSchool($school, fn () => Student::count());
```

Chaque nouvel écran a au moins :

- le cas normal ;
- un rôle sans droit, qui reçoit 403 ;
- une donnée d'une autre école, qui répond 404 ;
- le refus principal, par exemple un montant trop élevé.

Un test ne tourne que sur MySQL : il est annoncé comme sauté en local, et GitHub le lance. SQLite ignore les verrous, donc deux actions exactement simultanées ne sont couvertes par aucun test local.

`python scripts/crawl.py` ouvre les pages de chaque rôle sur la démo locale et signale les erreurs et les lenteurs.

Non couvert par les tests : le rendu visuel, les animations, le mode hors ligne et l'impression des PDF.

## Livrer

1. Partir de `main` à jour, sur une branche `feat/...`, `fix/...` ou `docs/...`.
2. Commits petits, en anglais, avec un préfixe : `feat:`, `fix:`, `docs:`, `refactor:`.
3. Ouvrir une pull request. Trois contrôles doivent passer : `PHP 8.4`, `MySQL 8.4` et `Demo image`.
4. La fusion dans `main` met la démo publique à jour.

Avant d'envoyer : aucun secret, aucune vraie personne, aucun vrai numéro. Le dépôt est public.

## Tenir la documentation à jour

| Changement | Document |
|---|---|
| Choix technique ou règle durable | Un nouveau fichier dans `docs/decisions` |
| Règle de calcul, de paiement ou d'inscription | `REGLES-METIER.md` |
| Table ou colonne importante | `BASE-DE-DONNEES.md` |
| Variable, commande ou dépendance | `EXPLOITATION.md`, `README.md` |
| Écran ou métier | `GUIDE-UTILISATION.md`, captures dans `public/screens` |
| Limite ajoutée ou levée | `PASSATION.md` |
