# Architecture

SmartCampus est une seule application Laravel, découpée par domaine. Le serveur fabrique les pages en Blade. Alpine ajoute les interactions, sans interface séparée ni API publique. Les raisons sont dans [la décision 0001](decisions/0001-stack-et-architecture.md).

## Les dossiers

| Dossier | Rôle |
|---|---|
| `routes/` | Un fichier par domaine. `web.php` les rassemble |
| `app/Http/Controllers/<Domaine>` | Valider, appeler un service, répondre. Aucun calcul |
| `app/Http/Middleware` | École courante, abonnement, double authentification, démo, en-têtes |
| `app/Services/<Domaine>` | Les règles métier |
| `app/Models` | Accès aux données |
| `app/Enums` | Rôles, permissions, états |
| `app/Support` | École courante, argent, notes, menu, outils de migration |
| `resources/views` | Pages, composants et documents PDF |
| `resources/js`, `resources/css` | Interactions et styles. Couleurs et tailles dans `tokens.css` |
| `config/billing.php` | Prix, essai, délais de l'abonnement |

| Domaine | Contrôleurs et services | Contenu |
|---|---|---|
| Scolarité | `Schooling` | Années, filières, étudiants, import, emploi du temps, absences, équipe |
| Notes | `Grading` | Évaluations, validation, délibérations, dossier de l'étudiant et du parent |
| Finances | `Finance` | Échéances, reçus, caisse, impayés de scolarité |
| Abonnement | `Billing` | Ce que l'école paie à SmartCampus. À ne pas confondre avec les finances |
| Communication | `Communication`, avec `Schooling/MessagingService` | Annonces, messages |
| Plateforme | `Platform` | Écoles, vérification, règlements |
| Public | `Public`, avec `SchoolOpening` | Page SmartCampus, pages d'école, inscription, vérification |
| Pilotage | `DashboardController`, `Dashboard` | Un tableau de bord par rôle |

## Le trajet d'une demande

```mermaid
flowchart TD
    A[Navigateur] --> B[En-têtes de sécurité et session]
    B --> C{Compte actif ? Action permise en démo ?}
    C --> D[Connexion et double authentification]
    D --> E[SetCurrentSchool : école du compte]
    E --> F[EnsureSubscription : lecture seule si l'accès est fini]
    F --> G[Permission de la route]
    G --> H[Contrôleur : validation et droit sur l'objet]
    H --> I[Service : règle métier, transaction, journal]
    I --> J[(Base de données)]
    H --> K[Page Blade, PDF ou redirection]
```

Deux exceptions :

- Les pages publiques d'une école prennent l'école dans l'adresse, `/ecole/{slug}`, au lieu du compte.
- Les pages d'abonnement ne passent pas par `EnsureSubscription` : une école dont l'accès est fini doit pouvoir payer.

L'ordre compte. L'école est fixée **avant** que Laravel ne lise les modèles de l'adresse. L'identifiant d'une autre école donne donc une erreur 404.

## La séparation des écoles

Une colonne `school_id`, une seule base, trois protections :

1. **Un filtre automatique.** Tout modèle qui étend `SchoolModel` ne voit que l'école courante et reçoit son `school_id` seul.
2. **Un échec fermé.** Sans école définie, `CurrentSchool` lève une erreur au lieu de tout renvoyer.
3. **La base elle-même.** Chaque lien entre deux tables contient aussi `school_id` : relier une note à l'étudiant d'une autre école est refusé.

Le filtre ne couvre pas `User`, `School`, `ActivityLog`, `SchoolSignup`, `DB::table()`, ni les règles `exists` et `unique`. Pour ces cas, utiliser `$school->users()` et `App\Support\InSchool`.

Pour agir dans une école hors d'une page (commande, test, plateforme) :

```php
app(CurrentSchool::class)->during($school, fn () => Student::count());
```

## Les droits

Un compte a un seul rôle, dans une seule école. `Role::permissions()` donne la liste de chaque rôle, et chaque permission devient un droit Laravel.

| Rôle | Peut |
|---|---|
| Direction | Tout gérer dans son école, sauf saisir les notes, faire l'appel et encaisser |
| Scolarité | Formations, étudiants, emploi du temps, absences, documents, annonces |
| Responsable de filière | Droits d'un enseignant, plus la validation et la lecture dans ses filières |
| Comptabilité | Voir les finances et encaisser |
| Enseignant | Appel et notes de ses cours |
| Étudiant, parent | Lire son dossier, ou celui de son enfant après accord |
| Administrateur plateforme | Ouvrir, vérifier et suivre les écoles, sans voir leurs dossiers |
| Support plateforme | La même chose en lecture |

La permission ne suffit pas : le code vérifie aussi l'objet, avec `visibleTo` sur les modèles ou `GradingAccess` pour les notes. Il n'y a pas de classes Policy, contrairement à ce que prévoyait la décision 0001.

La double authentification est obligatoire pour la direction et la plateforme, facultative pour les autres.

## Les notes

```mermaid
stateDiagram-v2
    [*] --> Brouillon : l'enseignant crée
    Brouillon --> Envoyée : il envoie
    Envoyée --> Brouillon : renvoyée avec un motif
    Envoyée --> Validée : une autre personne valide
    Validée --> Publiée : publication
```

L'état « Envoyée » s'affiche « À valider ». Après validation, une note se corrige encore, avec un motif gardé dans l'historique.

`GradeCalculator` calcule sans toucher à la base : évaluations, matière, UE, semestre. `ResultService` rassemble les données et clôt la délibération. Chaque résultat garde une copie JSON des notes, coefficients et règles du jour (`snapshot`), que le relevé imprime. Corriger un résultat ajoute une version.

## Les finances

L'inscription crée les échéances à partir des frais du niveau, remise déduite. Un paiement baisse le solde et crée un reçu. `SchoolLock` verrouille la ligne de l'école, ce qui évite deux reçus au même numéro ou un solde dépassé.

Les espèces demandent une caisse ouverte. Les autres moyens demandent une référence, unique tant que le reçu n'est pas annulé. La « Reprise », créée par l'import, ne compte ni dans la caisse ni dans les encaissements du jour ou du mois.

## L'abonnement

```mermaid
sequenceDiagram
    participant D as Direction
    participant S as SmartCampus
    participant P as Prestataire
    D->>S: Crée la facture et choisit de payer
    S->>P: Demande de paiement avec une référence
    P-->>D: Page de paiement
    P->>S: Message signé
    S->>P: Quel est le statut de cette référence ?
    P-->>S: Statut, montant, devise
    S->>S: Compare, verrouille, compte une seule fois
```

Le message et le retour de la personne ne prouvent rien : seule la réponse du prestataire ouvre l'accès. `PaymentGateway` est l'interface commune à `JekoGateway`, `PaystackGateway` et `SimulatedGateway`. Le choix se fait avec `BILLING_PROVIDER`.

## Les services extérieurs

| Service | Usage | S'il tombe en panne |
|---|---|---|
| Envoi d'e-mails | Inscription d'une école, mot de passe oublié | Ces deux actions échouent, le reste fonctionne |
| Jèko ou Paystack | Abonnement en ligne | L'école garde son accès jusqu'à la fin prévue et peut payer par virement |
| WhatsApp | Lien préparé pour une relance, envoyé à la main | Aucun effet sur le logiciel |

Il n'y a ni file d'attente ni tâche planifiée : tout se fait pendant la demande.

## La sécurité

- Politique de contenu stricte : aucun script écrit dans une page. Les données pour Alpine passent par `<x-data>`. Elle est désactivée quand `APP_ENV=local`.
- Mots de passe hachés, secrets de double authentification chiffrés avec `APP_KEY`.
- Limites de tentatives sur la connexion, l'inscription, la préinscription et les paiements.
- Changer de mot de passe ferme les autres appareils. Bloquer un compte ferme ses sessions.
- Les pièces des étudiants sont dans `storage/app/private`, jamais dans `public`.
- Les actions sensibles sont inscrites avec `ActivityLog::record`.

## Le téléphone et le hors ligne

Le site s'installe sur un téléphone. `public/sw.js` garde les notes et l'emploi du temps déjà ouverts. L'appel et la saisie des notes gardent un brouillon sur l'appareil (`resources/js/drafts.js`). Se déconnecter efface tout.
