# Direction visuelle

Le tableau, la craie, le cahier. L'interface a le sérieux d'un registre bien tenu et la clarté d'un cahier propre. Valeurs : `resources/css/tokens.css`, seul fichier à changer.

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

## Typographie, à confirmer

Young Serif pour les titres, Andika pour le texte. Les deux sont hébergées avec le site. Chiffres alignés dans les tableaux.

## Formes

- Traits plutôt qu'ombres. Angles presque droits dans les espaces de travail.
- `sheet` : une feuille, un trait marine en haut. Ne pas en faire une grille de cartes identiques.
- `page-corner` : grande photo arrondie avec un coin droit. Site public seulement.
- Icônes dessinées pour le projet, trait de 1,75, dans `components/icon.blade.php`.

## Téléphone d'abord

Conçu à 360 px. Zones tactiles d'au moins 44 px, barre de quatre accès en bas. Sous 768 px, un tableau `table-stack` devient une liste.

## Mouvement

GSAP sur les pages publiques seulement, chargé après le contenu, entrées de 0,45 s. Rien ne bouge si l'appareil demande moins d'animations ou économise les données.

## À éviter

Dégradés, halos, ombres douces, carrousels, chapeau de diplômé, faux témoignages, faux chiffres, slogans vagues.
