# Démonstration

## Contenu

- **Institut Supérieur des Palétuviers**, école fictive à Abidjan : 8 filières, 61 enseignants, deux années scolaires, environ 1 500 étudiants dont plus de 1 100 inscrits cette année, 56 000 notes, 13 000 absences et 5 200 paiements. Les délibérations de l'année passée sont faites avec le vrai calcul.
- **École des Lagunes** et **Institut du Fromager** : deux petites écoles. L'abonnement de la seconde est terminé, pour voir ce cas.

Les noms sont tirés au hasard dans des listes, les adresses se terminent par `example.test` et les numéros sont remplis de zéros.

L'adresse `/` présente SmartCampus. Le site de l'école fictive est à `/ecole/paletuviers`.

## Comptes

La page de connexion montre un bouton par métier, sans mot de passe. Il n'y a pas de compte de plateforme.

## Démo publique

`Dockerfile` et `render.yaml` préparent une démo sur l'offre gratuite de Render. Ce n'est pas une installation pour une vraie école.

- La base est construite avec l'image. Après 15 minutes sans visite, le service s'arrête et oublie ce que les visiteurs ont fait.
- À chaque démarrage, `demo:refresh` avance toutes les dates, journal compris, d'un nombre entier de semaines. La commande refuse de tourner hors de la démo.
- Avec `APP_DEMO=true`, seules les actions listées dans `ProtectDemo` sont permises. L'inscription d'une école et l'import des étudiants se visitent sans rien enregistrer. L'abonnement se paie toujours en simulation. Ne jamais l'activer sur une vraie base.

Mise en ligne : dans Render, **New**, **Blueprint**, puis le dépôt et la branche. Si l'adresse obtenue n'est pas `https://smartcampus-demo.onrender.com`, corriger `APP_URL` dans `render.yaml` et dans `Dockerfile` : les QR codes la contiennent.
