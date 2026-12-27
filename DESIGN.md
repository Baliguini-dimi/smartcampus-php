# Direction visuelle

Le site public reprend la composition d'Eduka, page Home 3 : grandes photos, formes rondes, icônes sur fond ambre, sections claires et sombres en alternance. Son code, ses textes et ses images ne sont pas copiés. Les espaces de travail gardent le même style, en plus sobre. Valeurs : `resources/css/tokens.css`, seul fichier à changer.

## Couleurs, validées le 26 décembre 2026

| Nom | Valeur | Usage |
|---|---|---|
| navy | `#0B2B4F` | Boutons, titres, sections sombres |
| navy-light | `#1A4A7A` | Survol, liens |
| navy-deep | `#061A30` | Menu, pied de page |
| amber | `#FFB347` | Accent et action principale sur fond sombre, texte navy |
| ink | `#1E293B` | Texte courant |
| muted | `#64748B` | Texte secondaire et bordures de champ, sur blanc seulement |
| mist | `#F1F5F9` | Fond de section, avec du texte ink |

- Jamais de texte ambre sur blanc, ni de texte blanc sur ambre.
- Rouge, vert, orange et bleu servent aux pastilles et aux graphiques. L'état est toujours écrit, en ink.
- Aplats seulement. Une école peut remplacer navy et amber, après contrôle du contraste.

## Typographie, validée le 26 décembre 2026

Figtree pour les titres (graisse 800) et le texte. Une seule police variable, hébergée avec le site. Chiffres alignés dans les tableaux.

## Photos

- Composant `x-photo` : il affiche `public/photos/<nom>.webp`, ou le dessin placé dedans si le fichier manque.
- Les photos publiées montrent Dem's et des collègues, avec leur accord, confirmé le 27 décembre 2026. `ceremony`, `life-1` et `life-6` restent hors de Git : l'accord des personnes et du photographe n'est pas confirmé.
- Texte sur photo : toujours un voile (`veil`) ou un aplat marine.
- Ne jamais associer une photo à un étudiant fictif, à une note ou à une dette.

## Page SmartCampus

L'adresse `/` présente le logiciel. Choix de Dem's, le 27 décembre 2026 : de vraies captures en haut, les photos plus bas.

- Captures dans `public/screens/`, prises dans la démo : données fictives seulement, sans bandeau. Les refaire quand un écran change.
- `screen` : cadre fin. `screen-phone` : cadre marine épais, pour un écran de téléphone.
- Sous 768 px, montrer la version téléphone d'un écran, jamais un écran d'ordinateur réduit.
- Prix lus dans `config/billing.php`. Le tarif pilote n'est pas affiché. Ne rien annoncer que le logiciel ne fait pas.

## Formes

- Traits plutôt qu'ombres. Boutons en pilule, champs et cartes arrondis.
- `sheet` : carte blanche arrondie, bordure fine. `tile` : icône marine sur un carré ambre.
- `page-corner` : grande forme arrondie avec un coin droit. Photos, formations, formulaire et bandeau d'accueil.
- Logo : l’arbre et le banc, `components/logo.blade.php`. Version au trait à partir de 48 px, couronne pleine en dessous. Marine sur fond clair, blanc sur fond marine, banc toujours ambre. Fichiers dans `public/brand/`.
- Icônes dessinées pour le projet, trait de 1,75, dans `components/icon.blade.php`.

## Téléphone d'abord

Conçu à 360 px. Zones tactiles d'au moins 44 px, barre de quatre accès en bas. Sous 768 px, un tableau `table-stack` devient une liste.

## Mouvement

Choix de Dem's, le 27 décembre 2026 : le site public reprend les effets d'Eduka Home 3. Ils sont réécrits avec GSAP et CSS, sans son code. Les espaces de travail restent sans animation.

- Accueil : trois photos en fondu avec un zoom lent, 6 secondes chacune, bouton pause. Titre, texte et boutons entrent l'un après l'autre.
- Défilement : entrées de 0,8 s, en cascade. `data-enter="up|down|left|right"` donne la direction.
- Chiffres : `data-count` les fait monter une fois, jusqu'à la vraie valeur. La photo derrière suit plus lentement (`data-drift`).
- Survol : `zoom` agrandit la photo, `zoom-label` montre sa légende, `flip` tourne l'icône, `btn-fill` remplit le bouton.
- Questions : `fold` ouvre la réponse en douceur. Un navigateur ancien l'ouvre d'un coup.
- GSAP et les photos 2 et 3 sont chargés après la page. Le contenu est lisible sans eux.
- Rien ne bouge si l'appareil demande moins d'animations, économise les données ou est en 2G.

## À éviter

Dégradés, halos, ombres douces, carrousels de contenu (seules les photos d'accueil défilent), chapeau de diplômé, faux témoignages, faux chiffres, slogans vagues.
