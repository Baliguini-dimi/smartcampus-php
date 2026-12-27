# 0006 : import des étudiants depuis Excel

Date : 27 décembre 2026. Validé par Dem's.

## Décision

La direction importe ses étudiants depuis un fichier Excel ou CSV, avec leur inscription de l'année et l'argent déjà versé. Le fichier est contrôlé en entier avant tout enregistrement.

## Pourquoi

- La mise en service promise aux écoles comprend cet import. Sans lui, il fallait saisir chaque étudiant.
- Une école qui commence en cours d'année a déjà encaissé. Sans reprise, tous ses étudiants paraîtraient en retard.

## Fonctionnement

1. Le modèle téléchargé contient les niveaux et les groupes de l'école.
2. Le contrôle montre chaque erreur avec sa ligne et sa colonne. Rien n'est enregistré.
3. La confirmation refait le contrôle, sous le verrou de l'école, puis enregistre tout le monde ou personne.

Les règles sont celles de l'inscription d'un seul étudiant : l'import passe par `EnrolmentService` et `PaymentService`.

## Argent repris

Un montant « Déjà versé » crée un reçu au moyen « Reprise » (`PaymentMethod::Opening`). Il baisse la dette. Il ne compte ni dans la caisse, ni dans l'argent reçu aujourd'hui ou par mois, car sa vraie date est inconnue. Il figure dans l'export des paiements, à la date de l'import. Un caissier ne peut pas choisir ce moyen.

## Protections

- Réservé à la direction, fermé dans la démonstration, inscrit au journal.
- 2 Mo et 500 étudiants par fichier. Un classeur dont le contenu décompressé dépasse 60 Mo est refusé.
- Le fichier n'est pas conservé. Ses lignes attendent chiffrées, pour une seule personne, et ne sont plus lisibles par l'application après 30 minutes.
- Une colonne inconnue est refusée : l'ignorer ferait perdre des données sans le dire.

## Bibliothèque

OpenSpout (licence MIT), qui lit ligne par ligne avec peu de mémoire. Un lecteur écrit à la main aurait buté sur les dates et les formules d'Excel.

## Limites connues

- 500 étudiants demandent environ 20 secondes sur MySQL. Le serveur doit accepter une requête de cette durée.
- Un matricule avec une barre oblique (22/001) est refusé, car il sert aussi à nommer des fichiers. Écrire 22-001.
- Avec un cache en base de données, les lignes chiffrées d'un import abandonné restent dans la table jusqu'au contrôle suivant de la même personne.
- L'import ne crée ni compte de connexion, ni note, ni pièce de dossier, et ne s'annule pas en une fois.
