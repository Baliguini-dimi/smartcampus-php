# Passation

Vérifié le 27 décembre 2026 au commit `3b8f921`.

Point d'entrée pour toute personne qui reprend SmartCampus. Les outils IA lisent d'abord `AGENTS.md`, à la racine.

## 1. En bref

- **But :** permettre à une école supérieure privée ivoirienne de gérer sa scolarité, ses notes et ses frais. Le logiciel est vendu par abonnement.
- **État :** en développement. Une démo publique tourne ; aucune vraie école n'est installée.
- **Fonctionne :** tout ce que décrit le [guide d'utilisation](GUIDE-UTILISATION.md).
- **Simulé :** le paiement en ligne de l'abonnement. Le code des prestataires Jèko et Paystack existe, mais aucun paiement réel n'a été fait.
- **Hors périmètre :** quiz, supports de cours, assistant IA, bibliothèque, logement, transport, stages, encaissement en ligne de la scolarité.

| Terme | Sens | Dans le code |
|---|---|---|
| Filière | Formation de BTS, licence ou master | `Program` |
| Niveau | Année d'une filière, avec ses frais | `Level` |
| UE | Unité d'enseignement, porte les crédits | `TeachingUnit` |
| Matière (ECUE) | Partie d'une UE, porte un coefficient | `Subject` |
| Cours | Une matière, un groupe, un semestre, un enseignant | `Course` |
| Affecté | Étudiant orienté et financé en partie par l'État | `EnrolmentKind::Assigned` |
| Délibération | Décision du jury, qui fige les résultats | `Deliberation`, `SemesterResult` |
| Reprise | Argent versé avant l'arrivée de SmartCampus | `PaymentMethod::Opening` |
| Plateforme | L'équipe de SmartCampus, hors des écoles | `Role::PlatformAdmin`, `Role::Support` |

## 2. Commencer

Suivre « Lancer en local » du [README](../README.md). Deux scripts, sans fichier d'environnement :

| Script | Adresse | Usage |
|---|---|---|
| `bash scripts/demo.sh` | <http://localhost:4800> | École fictive complète. `FRESH=1` la recrée. Seules certaines actions sont permises. |
| `bash scripts/local.sh` | <http://localhost:4820> | Base vide, tout est permis. **Effacée à chaque lancement.** Le compte de plateforme est écrit en tête du script. Une application de codes sur téléphone est nécessaire pour ce compte et pour la direction. |

## 3. Où lire ensuite

| Besoin | Document |
|---|---|
| Suivre une demande, comprendre la séparation des écoles et les droits | [ARCHITECTURE.md](ARCHITECTURE.md) |
| Trouver une table ou un lien | [BASE-DE-DONNEES.md](BASE-DE-DONNEES.md) |
| Ajouter un écran, lancer les bons tests | [GUIDE-DEVELOPPEUR.md](GUIDE-DEVELOPPEUR.md) |
| Installer, sauvegarder, dépanner | [EXPLOITATION.md](EXPLOITATION.md) |
| Connaître une règle de calcul ou de paiement | [REGLES-METIER.md](REGLES-METIER.md) |
| Comprendre un choix | [decisions](decisions) |

Fichiers à ouvrir en premier : `bootstrap/app.php`, `app/Models/SchoolModel.php`, `app/Enums/Role.php`, `routes/web.php`.

## 4. Règles à ne pas casser

| Règle | Gardée par | Test |
|---|---|---|
| Une école ne lit jamais les données d'une autre | `SchoolModel`, clés composées | `IsolationTest`, tests `AccessTest` |
| Un résultat délibéré n'est jamais recalculé : une correction crée une version | `ResultService::revise` | `DeliberationTest` |
| Personne ne valide ses propres notes | `GradingAccess` | `CircuitTest` |
| Personne n'annule seul un paiement | `CancellationService` | `CancellationTest` |
| Un reçu est annulé, jamais supprimé, et garde son numéro | `PaymentService`, `CancellationService` | `PaymentTest`, `CancellationTest` |
| Notes en centièmes et argent en francs entiers, jamais de nombre à virgule | `Score`, `Money` | `GradeCalculatorTest` |
| Un abonnement payé est compté une seule fois, après réponse du prestataire | `SubscriptionService` | `SubscriptionTest`, `JekoTest` |
| La démo refuse toute action non listée | `ProtectDemo` | `DemoTest` |
| Le téléphone ne garde hors ligne que les notes et l'emploi du temps | `public/sw.js` | à vérifier à la main |

En cas de changement dans `public/sw.js`, augmenter `VERSION`. Ne jamais y ajouter les finances ni une liste de personnes.

## 5. Vérifié, et pas encore

| Point | État au 27 décembre 2026 |
|---|---|
| Lancement depuis une copie neuve, en suivant le README | réussi sous Windows |
| Tests sur SQLite | 233 lancés dans cette copie : 232 passent, 1 réservé à MySQL |
| Tests sur MySQL 8.4 | passaient sur GitHub à la dernière fusion, avant l'import. Les tests de l'import passent sur MariaDB |
| Premier compte et retrait d'une double authentification | commandes essayées dans un test, sans vrai e-mail |
| Image Docker de la démo | construite et ouverte par GitHub, en ligne sur Render |
| Import de 500 étudiants | 13 à 21 secondes, mesuré sur MariaDB en local |
| Import d'un fichier rempli dans Excel | non vérifié : seule l'ouverture du modèle a été essayée |
| Installation pour une vraie école | jamais faite |
| Sauvegarde et restauration | jamais essayées |
| Envoi réel d'un e-mail | jamais essayé |
| Paiement réel avec Jèko ou Paystack | jamais essayé |
| Fluidité sur un vrai téléphone modeste | non mesurée |

## 6. Limites connues

- Deux semestres par année au plus. Les découpages libres d'un BTS ne sont pas gérés.
- Une filière, une UE, une matière, un groupe ou une salle ne se suppriment pas.
- La part de l'État pour un étudiant affecté n'est pas suivie échéance par échéance.
- Une caisse ouverte par un compte désactivé ne peut être fermée par personne.
- Un nouveau créneau ne tient pas compte des déplacements ponctuels déjà saisis.
- Avec SQLite, les noms accentués sont classés après les autres.
- Aucun rappel par e-mail : les échéances d'abonnement s'affichent dans l'application, les relances partent à la main par WhatsApp.
- Les photos du site public sont les mêmes pour toutes les écoles.
- Les limites de l'abonnement, de l'inscription et de l'import sont à la fin de chaque décision.

## 7. Avant la première vraie école

1. Choisir un hébergement avec MySQL, HTTPS et sauvegardes, puis suivre [EXPLOITATION.md](EXPLOITATION.md).
2. Choisir un service d'envoi d'e-mails. Sans lui, l'inscription en ligne reste fermée et un mot de passe oublié ne se récupère pas.
3. Faire les formalités auprès de l'ARTCI pour les données personnelles, et vérifier le pays d'hébergement.
4. Faire relire les règles de calcul par l'école et fixer la durée de conservation avec un avis juridique.
5. Faire confirmer la TVA et la facture normalisée par un comptable, puis remplir `issuer` dans `config/billing.php`.
6. Essayer un paiement réel d'une petite somme avec une école fictive.
