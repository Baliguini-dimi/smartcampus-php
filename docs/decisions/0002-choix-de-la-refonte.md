# 0002. Choix faits pendant la refonte

Statut : acceptés par défaut le 26 décembre 2026, à relire par Dem's. Chacun est réversible.

| Sujet | Choix | Pourquoi |
|---|---|---|
| Rôle | Un compte a un seul rôle, dans une seule école. Remplace la table d'attribution prévue en 0001. | Le seul cumul connu est « enseignant et responsable de filière ». Le responsable de filière a donc aussi les droits d'un enseignant. |
| Validation des notes | La personne qui a saisi ou envoyé une note ne peut pas la valider, même si son rôle le permet. | Séparation demandée par le cahier des charges. |
| Arrondi | Chaque moyenne affichée est arrondie au centième, demi vers le haut. Le niveau suivant part de la valeur affichée. | Un étudiant peut refaire le calcul avec son relevé et trouver le même résultat. |
| Absence à une évaluation | Compte 0, sauf si elle est justifiée : la note reste alors à compléter. | Règle prudente, à confirmer par l'école. |
| Annulation d'un paiement | Une personne demande, une autre confirme. Le reçu garde son numéro. | Personne n'annule seul un encaissement. |
| Police | Figtree, choisie par Dem's parmi trois. Elle remplace Young Serif et Andika. | Proche du modèle Eduka, une seule police variable à charger. |
| Photos | Aucune photo fournie n'est placée dans le dépôt. | Elles montrent de vraies personnes, dont des mineurs, et de vraies écoles. |
| BTS | Moyennes internes, sans crédits ni compensation. | L'examen final est national. |
| Compensation | Entre les UE d'une même catégorie seulement, au-dessus d'une note plancher réglable (5 sur 20). | Règle prudente, à confirmer par l'école. |
| Matière incomplète | Sans contrôle continu ou sans examen, la décision est « notes incomplètes » tant que cette partie a un poids. | Un résultat partiel ne doit pas passer pour un résultat. |
| Relevé visible | L'étudiant voit un résultat quand toutes les notes utilisées sont publiées. | Le relevé ne doit pas révéler une note non publiée. |
| Annulation après clôture de caisse | Les chiffres clôturés restent figés ; l'annulation est affichée à côté, avec sa date. | Une clôture signée ne change plus. |
| Absences | L'alerte compte les heures non justifiées. Un retard est noté à part. | Règle simple à expliquer. |
| Accès d'un parent | Fermé tant que l'étudiant majeur n'a pas accepté. Une date de naissance inconnue compte comme majeur. | Protection des données par défaut. |
| Relance d'un impayé | Envoyée à l'étudiant. Son contact d'urgence n'est utilisé que pour un mineur. | La dette d'un adulte ne regarde que lui. |
| Photos du site | Photos du dossier de Dem's en local, hors de Git. Les dessins les remplacent si elles manquent. | Dem's veut le style d'Eduka Home 3 ; les personnes visibles n'ont pas encore donné leur accord pour une mise en ligne. |
| Page d'accueil | L'adresse principale montre la première école active. | Une démo doit s'ouvrir sur quelque chose de concret. |
