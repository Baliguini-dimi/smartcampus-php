# 0002. Choix faits pendant la refonte

Statut : acceptés par défaut le 26 décembre 2026, à relire par Dem's. Chacun est réversible.

| Sujet | Choix | Pourquoi |
|---|---|---|
| Rôle | Un compte a un seul rôle, dans une seule école. Remplace la table d'attribution prévue en 0001. | Le seul cumul connu est « enseignant et responsable de filière ». Le responsable de filière a donc aussi les droits d'un enseignant. |
| Validation des notes | La personne qui a saisi ou envoyé une note ne peut pas la valider, même si son rôle le permet. | Séparation demandée par le cahier des charges. |
| Arrondi | Chaque moyenne affichée est arrondie au centième, demi vers le haut. Le niveau suivant part de la valeur affichée. | Un étudiant peut refaire le calcul avec son relevé et trouver le même résultat. |
| Absence à une évaluation | Compte 0, sauf si elle est justifiée : la note reste alors à compléter. | Règle prudente, à confirmer par l'école. |
| Annulation d'un paiement | Une personne demande, une autre confirme. Le reçu garde son numéro. | Personne n'annule seul un encaissement. |
| Polices | Young Serif et Andika, proposées dans le dossier de départ. | Un seul fichier à changer si Dem's en préfère d'autres : `resources/css/tokens.css`. |
| Photos | Aucune photo fournie n'est placée dans le dépôt. | Elles montrent de vraies personnes, dont des mineurs, et de vraies écoles. |
| BTS | Même calcul que les autres cycles, sans délivrer le diplôme. | L'examen final est national. |
