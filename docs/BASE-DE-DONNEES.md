# Base de données

Les tables sont créées par `database/migrations`, qui font foi. Ce document aide à s'y repérer.

## Conventions

- Toute table d'école est créée avec `SchoolBlueprint::create` : `id`, `school_id`, dates de création et de modification.
- `SchoolBlueprint::link` relie `(school_id, x_id)` à `(school_id, id)`. La base refuse un lien entre deux écoles, et refuse d'effacer une ligne encore utilisée.
- **Argent :** entiers en F CFA. `App\Support\Money` les affiche et les partage.
- **Notes et moyennes :** entiers en centièmes. 12,75 s'écrit `1275`. `App\Support\Score` fait les conversions et les moyennes.
- **Téléphones :** `+225` suivi de 10 chiffres, ou un autre indicatif. `App\Services\Schooling\Phone`.
- **États :** texte court, défini dans `app/Enums`.
- Le SQL doit fonctionner sur SQLite et MySQL.

## Vue d'ensemble

```mermaid
erDiagram
    schools ||--o{ users : "comptes"
    schools ||--o{ programs : "filières"
    programs ||--o{ levels : "niveaux"
    levels ||--o{ teaching_units : "UE"
    teaching_units ||--o{ subjects : "matières"
    levels ||--o{ student_groups : "groupes"
    academic_years ||--o{ semesters : ""
    academic_years ||--o{ student_groups : ""
    subjects ||--o{ courses : ""
    student_groups ||--o{ courses : ""
    semesters ||--o{ courses : ""
    students ||--o{ enrolments : "une par année"
    levels ||--o{ enrolments : ""
    enrolments ||--o{ instalments : "échéances"
    enrolments ||--o{ payments : "reçus"
    courses ||--o{ assessments : "évaluations"
    assessments ||--o{ grades : ""
    students ||--o{ grades : ""
    deliberations ||--o{ semester_results : ""
    students ||--o{ semester_results : ""
```

L'inscription (`enrolments`) est au centre : elle relie un étudiant, une année, un niveau, un groupe et ses frais.

## Écoles et comptes

| Table | Contenu | À savoir |
|---|---|---|
| `schools` | Nom, adresse web (`slug`), couleurs, réglages, fin d'abonnement | `settings` passe avant `School::RULES`. Dès que la direction enregistre les règles, toutes y sont copiées : changer ensuite une valeur par défaut n'a plus d'effet pour cette école. `is_verified` ouvre la page publique |
| `users` | Comptes de toutes les écoles et de la plateforme | E-mail unique sur toute l'installation. `school_id` vide pour la plateforme |
| `school_signups` | Demandes d'ouverture en attente | Seule l'empreinte du lien est gardée. Effacées après 24 heures, à la demande suivante |
| `activity_logs` | Journal des actions sensibles | Garde le nom de l'auteur même si son compte disparaît |

## Scolarité

| Table | Contenu | À savoir |
|---|---|---|
| `academic_years`, `semesters` | Années et semestres | Une fois clôturés, ils ne changent plus |
| `programs`, `levels` | Filières et niveaux | `head_id` : responsable. Le niveau porte les frais et le nombre de tranches |
| `student_groups` | Groupes d'un niveau pour une année | `capacity` : places |
| `teaching_units`, `subjects` | UE et matières | Crédits sur l'UE, coefficient sur la matière |
| `courses` | Matière, groupe, semestre, enseignant | |
| `students` | Dossier | Matricule unique par école. `user_id` vide tant qu'il n'a pas de compte |
| `student_guardians` | Parents rattachés | `granted_at` vide : le parent ne voit rien |
| `enrolments` | Inscription d'une année | Une seule par étudiant et par année |
| `student_files` | Pièces du dossier | Le fichier est dans `storage/app/private` |
| `applications` | Préinscriptions | `student_id` rempli après inscription |
| `rooms`, `timetable_slots`, `timetable_changes` | Salles, créneaux de la semaine, changements ponctuels | |
| `class_sessions`, `absences` | Appels et absences | L'alerte compte les minutes non justifiées |

## Notes

| Table | Contenu | À savoir |
|---|---|---|
| `assessments` | Évaluations, avec poids et état | Brouillon, envoyée (affichée « À valider »), validée, publiée |
| `grades` | Une note par étudiant et évaluation | |
| `grade_changes` | Corrections, avec motif | |
| `deliberations` | Un jury par groupe, semestre et session | |
| `semester_results` | Résultat de chaque étudiant | Versions, la dernière avec `is_latest`. `snapshot` : tout ce qui a servi au calcul |
| `issued_documents` | Relevés, certificats, cartes | Réimprimés depuis `snapshot`. `code` : QR code |

## Finances de l'école

| Table | Contenu | À savoir |
|---|---|---|
| `instalments` | Échéances | Refaites si le niveau, la situation ou la remise change |
| `payments` | Reçus | Numéro continu par école. Jamais supprimés. `submission_token` évite un double envoi |
| `cash_sessions` | Ouvertures et clôtures de caisse | |
| `payment_reminders` | Relances préparées | |

Reste dû = somme des `instalments` moins somme des `payments` non annulés. Ce total n'est jamais enregistré.

## Abonnement à SmartCampus

| Table | Contenu | À savoir |
|---|---|---|
| `subscription_invoices` | Factures à l'école | Nombre d'étudiants et prix figés à la création |
| `subscription_payments` | Tentatives de paiement | `settled_position` est unique par facture : une tranche ne compte qu'une fois |

## Communication

`announcements`, `threads`, `thread_members`, `messages`.

## Tables techniques

`sessions`, `cache`, `password_reset_tokens`, `jobs` et `failed_jobs`. Les deux dernières ne servent pas aujourd'hui : rien ne passe par une file d'attente.

## Changer la structure

1. Créer une migration nouvelle. Ne jamais modifier une migration déjà installée quelque part.
2. Utiliser `SchoolBlueprint` pour toute donnée d'école.
3. Écrire la donnée fictive dans `database/seeders` si la démo doit la montrer. Une nouvelle colonne de date se déclare aussi dans `RefreshDemo`.
4. Recréer la base de la démo locale avec `FRESH=1 bash scripts/demo.sh` : sans cela, elle garde l'ancienne structure. `local.sh` le fait à chaque lancement.
5. Lancer les tests sur SQLite, puis laisser GitHub les lancer sur MySQL.
