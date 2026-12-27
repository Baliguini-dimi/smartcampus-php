# 0005 : inscription en ligne des écoles

Date : 27 décembre 2026. Validé par Dem's.

## Décision

Une direction ouvre seule son école sur `/ouvrir-une-ecole` et reçoit 30 jours d'essai. La page publique de l'école reste fermée jusqu'à la validation de la plateforme.

## Pourquoi

- L'essai immédiat évite d'attendre un rendez-vous.
- Une page publique ouverte tout de suite permettrait de se faire passer pour un vrai établissement et de récolter des noms et des téléphones par la préinscription.

## Fonctionnement

1. Le formulaire crée une demande, pas une école. Un lien part à l'adresse saisie.
2. Le lien vaut 24 heures et sert une fois. Seule son empreinte est enregistrée.
3. Le mot de passe choisi, l'école et le compte de direction sont créés ensemble.
4. La direction voit les étapes à faire. La plateforme voit « À vérifier » et le contact de la direction, puis valide.

## Protections

- La page répond la même chose si l'adresse a déjà un compte. Seul son propriétaire l'apprend, par message.
- Le message ne reprend aucun texte du formulaire.
- 3 demandes par heure et par adresse, 10 par connexion Internet. Champ piège pour les robots.
- Un document émis par une école non validée n'est pas déclaré authentique.
- Une école qui change de nom repasse « À vérifier » et sa page publique se ferme. Corriger des majuscules ou des accents ne compte pas.
- Les demandes expirées sont effacées à la demande suivante.
- Fermé dans la démonstration, et sur un serveur où les messages sont seulement écrits dans un fichier (`MAIL_MAILER=log`) : personne ne recevrait le lien.

## Essayer

`bash scripts/local.sh` ouvre une base vide sur `http://localhost:4820`. Le lien s'affiche à l'écran, aucun message ne part.

## Limites connues

- Aucun service d'envoi n'est choisi. Sans lui, l'inscription reste fermée en ligne.
- Une personne peut demander un autre essai avec une autre adresse. La plateforme le voit dans la liste.
