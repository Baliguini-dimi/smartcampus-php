# 0001. Stack et architecture de la refonte

Statut : acceptée par défaut le 26 décembre 2026, à relire par Dem's.

## Contexte

SmartCampus doit devenir une plateforme pour écoles supérieures : inscriptions, notes, délibérations, absences, frais, documents PDF, un écran par métier. Plusieurs écoles partagent l'application.

- Le code actuel est un socle en PHP sans framework. Seuls la connexion et le tableau de bord fonctionnent, il n'y a pas de tests.
- Les utilisateurs sont surtout sur téléphone, avec une connexion lente.
- La démo tourne sur l'offre gratuite de Render : 512 Mo de mémoire, arrêt après 15 minutes sans visite, fichiers et base SQLite locale perdus à chaque redémarrage.
- Dem's maintient le projet seul et a déjà un projet Laravel dont il peut reprendre des solutions.

## Options étudiées

**1. Garder le PHP sans framework**
- Apporte : aucune dépendance, code déjà connu.
- Coûte : il faut écrire et maintenir soi-même les droits, la validation, les migrations, la double authentification et les tests. Une erreur dans ce code maison devient une faille.
- Sortie : difficile, car tout serait spécifique au projet.

**2. Laravel 13, avec Blade, Alpine et Tailwind**
- Apporte : ces briques existent et sont documentées. Les pages arrivent prêtes du serveur, donc avec peu de JavaScript.
- Coûte : gratuit (licence MIT), mais il faut suivre une version majeure par an.
- Sortie : la base SQL reste lisible sans Laravel. Les calculs, écrits en PHP simple, sont réutilisables. Les écrans seraient à refaire.

**3. Reprendre la version Next.js**
- Apporte : TypeScript, un schéma déjà large, quelques écrans pour étudiants, enseignants et cours.
- Coûte : React, Prisma et le rendu mixte à maîtriser, une authentification encore en version bêta, plus de JavaScript à surveiller sur téléphone. Le schéma vise seulement PostgreSQL, et la base PostgreSQL gratuite de Render expire après 30 jours.
- Sortie : la base est réutilisable, mais la logique et les écrans seraient à réécrire.

## Décision

**Laravel 13 et PHP 8.4, avec Blade, Alpine et Tailwind. GSAP seulement sur les pages publiques.** C'est l'option qui demande le moins de code sensible fait maison, et celle que Dem's peut maintenir. Les autres versions servent de référence pour les besoins, pas de base de code.

Versions vérifiées le 26 décembre 2026 :
- Laravel 13 accepte PHP 8.3 à 8.6. Corrections jusqu'au troisième trimestre 2027, sécurité jusqu'au 17 mars 2028.
- PHP 8.4 reçoit des correctifs de sécurité jusqu'au 31 décembre 2028, mais ses corrections ordinaires s'arrêtent le 31 décembre 2026. Passage à 8.5 à prévoir en 2027.
- dompdf 3.1.6 (LGPL 2.1) accepte PHP 7.1 et 8.x. `barryvdh/laravel-dompdf` 3.1.2 (MIT) accepte Laravel 13.

### Une seule application, bien découpée

```text
app/Http       écrans, requêtes validées : aucun calcul ici
app/Services   règles métier par domaine : Formation, Notes, Finances...
app/Models     accès aux données
app/Enums      rôles, permissions, états
app/Policies   qui peut agir sur quel objet
```

### Choix par sujet

**Isolation entre écoles : une colonne `school_id`, pas une base par école.** Une base par école isole mieux, mais multiplie migrations et sauvegardes. Trois protections se complètent :
1. Une portée globale Eloquent, c'est-à-dire un filtre ajouté seul à chaque requête d'un modèle.
2. Un échec fermé : sans école définie, la requête lève une erreur au lieu de tout renvoyer. Les accès de la plateforme passent par un seul chemin explicite et journalisé.
3. Des clés étrangères composées, par exemple `(school_id, student_id)` vers `students (school_id, id)`. Une clé simple n'empêche pas de relier une note à l'étudiant d'une autre école.

La portée ne couvre ni `DB::table()`, ni les règles de validation `exists` et `unique` : y ajouter `school_id` à la main. Les tâches en arrière-plan doivent recevoir l'école explicitement.

**Droits : enums dans le code et policies, pas de bibliothèque.** L'enum dit ce que permet un rôle, la policy vérifie l'objet : cet enseignant a-t-il bien cette classe ? Les rôles sont fixes, donc une bibliothèque comme spatie/laravel-permission n'apporte rien aujourd'hui. L'attribution d'un rôle est stockée dans une table (utilisateur, école, rôle), car un enseignant peut aussi être responsable de filière. À revoir si les écoles veulent créer leurs propres rôles.

**PDF : dompdf, pas de navigateur sans tête.** dompdf est en PHP, alors qu'un navigateur sans tête ajoute Chrome et ses paquets système, trop lourd pour la démo. En échange, dompdf ne gère ni flexbox ni grid : modèles simples, à base de tableaux. Un document par requête, ressources distantes désactivées, lots par petits groupes. La mémoire sera mesurée avec un vrai relevé avant de valider la mise en page.

**Résultats délibérés : figés.** À la délibération, on enregistre un instantané JSON (notes, coefficients, crédits, règles, libellés, numéro de format) et des colonnes de synthèse (moyenne, crédits, décision, mention) pour trier et compter. Le tout est écrit dans une même transaction. Le relevé PDF lit l'instantané. Une correction crée une nouvelle version avec motif et auteur, sans modifier l'ancienne.

**Base : SQLite pour la démo et les tests rapides, MySQL 8.4 LTS pour une vraie école.** Le schéma actuel est déjà en MySQL. PostgreSQL reste possible, car le SQL reste portable : migrations et Eloquent, pas de fonction propre à un moteur, pas de filtre dans le JSON. SQLite ignore `lockForUpdate()` : les tests d'encaissement simultané et de numérotation des reçus tournent aussi sur MySQL dans GitHub Actions.

**Argent : entiers en F CFA.** Pas de nombre à virgule. Une tranche indivisible met le reste sur la dernière échéance.

**Moyennes : entiers en centièmes.** 12,75 devient 1275, les coefficients aussi. On additionne tout, puis on divise une seule fois, avec un arrondi au centième le plus proche (demi vers le haut) dans une seule classe. L'entier évite les erreurs des nombres à virgule, mais ne choisit pas la règle d'arrondi : 9,995 devient 10,00 et valide la matière. À confirmer avec les règles métier.

**Tests : PHPUnit 12.5**, la version du squelette Laravel 13. Priorité à l'isolation des écoles, aux droits par rôle, aux calculs limites et aux paiements. PHPUnit 12 n'est plus corrigé après le 5 février 2027 : passer à la version 13, compatible avec PHP 8.4, dès que Laravel la propose.

### Dès le départ

Secrets dans l'environnement du serveur, journal des actions sensibles, développement et production séparés, pièces des étudiants hors du dossier public. Avant toute vraie école : sauvegarde quotidienne, stockée ailleurs, et restauration essayée.

## Conséquences

- L'ancien code est remplacé, pas migré. Aucune reprise de données n'est prévue.
- La démo ne convient pas à une vraie école, qui aura besoin d'un hébergement payant avec stockage durable. Il reste à choisir.
- Notes, résultats et paiements ne se suppriment pas en cascade, contrairement au schéma actuel.

Risques à surveiller :
- **Fuite entre écoles** par une requête qui évite la portée. Un test d'accès croisé par écran, dès le premier module.
- **Écart entre SQLite et MySQL** sur les verrous, les types et le tri. Coûteux s'il est découvert en production.
- **Instantanés illisibles** si leur format change : garder le numéro de format et un test par ancien format. Ils contiennent aussi des données personnelles, à inclure dans la durée de conservation.

Si le projet grossit : mesurer d'abord, puis index commençant par `school_id`, PDF en file d'attente, cache des tableaux de bord. Une grande école peut recevoir sa propre installation avec le même code. Pas de microservices sans besoin mesuré.

Sources : [Laravel](https://laravel.com/docs/13.x/releases), [PHP](https://www.php.net/supported-versions.php), [dompdf](https://github.com/dompdf/dompdf), [laravel-dompdf](https://packagist.org/packages/barryvdh/laravel-dompdf), [PHPUnit](https://phpunit.de/supported-versions.html), [Render](https://render.com/docs/free), [MySQL](https://endoflife.date/mysql).
