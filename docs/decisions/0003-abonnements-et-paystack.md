# 0003. Abonnements des écoles et paiement avec Paystack

Statut : acceptée par Dem's le 27 décembre 2026. Le choix de Paystack est remplacé par `0004-jeko.md` ; les règles d'abonnement restent valables.

## Contexte

Chaque école paie son accès à SmartCampus. En Côte d'Ivoire, le paiement passe surtout par Wave, Orange Money et MTN. SmartCampus n'encaisse que l'abonnement des écoles, jamais la scolarité des étudiants : ce serait manipuler l'argent d'autrui.

## Décision

**Paystack en premier, derrière l'interface `PaymentGateway`.** Un autre prestataire se branche en écrivant une seule classe.

| Prestataire | Pourquoi |
|---|---|
| Paystack, retenu | Mode test immédiat, messages signés, Wave, Orange et MTN, 1,95 % hors TVA en mobile money. |
| PayDunya, en réserve | Agréé en Côte d'Ivoire, Moov en plus. Son message contient un code identique à chaque fois, donc moins sûr. |
| CinetPay, écarté | Agréé, mais sort d'une cyberattaque de septembre 2025. |
| FedaPay, écarté | Seul MTN est documenté pour la Côte d'Ivoire. |

Le mobile money ne permet pas de prélèvement automatique chez Paystack. L'école reçoit donc une facture et la paie elle-même.

## Comment un paiement est compté

1. SmartCampus crée une tentative avec une référence au hasard, puis envoie la direction sur la page de Paystack.
2. Le retour de la personne et le message de Paystack ne prouvent rien : SmartCampus interroge Paystack avec la référence.
3. Le statut, le montant, la devise et le mode (test ou réel) doivent correspondre.
4. La ligne de l'école est verrouillée, puis la tranche est comptée une seule fois. La base refuse aussi de compter deux fois la même tranche.
5. Tout autre cas est marqué « À vérifier » et n'ouvre aucun accès.

Une clé de test est refusée en production : une fausse carte ouvrirait une vraie école.

## Mise en route

Dans l'environnement du serveur, jamais dans le dépôt :

- `BILLING_PROVIDER=paystack` : active Paystack à la place de Jèko.
- `PAYSTACK_SECRET_KEY` : clé secrète, `sk_test_...` pour les essais.
- `PAYSTACK_WEBHOOK_SECRET` : secret de signature, `whsec_...`. Sans lui, l'ancien en-tête signé avec la clé secrète est vérifié.

Dans Paystack, l'adresse des messages est `https://<adresse du site>/paiements/messages`. Ne pas activer le report des frais sur le client : le montant reçu ne serait plus celui de la facture.

Données transmises à Paystack : l'e-mail de la direction, le montant et la référence de la tentative.

## À faire avant le premier vrai paiement

- Demander à Paystack sous quel agrément il opère en Côte d'Ivoire. Son nom n'est pas dans la liste BCEAO du 28 février 2026.
- Faire confirmer la TVA et la facture normalisée (FNE) par un comptable, puis remplir `issuer` dans `config/billing.php`. D'ici là, la facture porte la mention « sans valeur comptable ».
- Sans entreprise enregistrée, Paystack limite le total encaissé à 3 000 000 F CFA.
- Installer SmartCampus sur un hébergement avec MySQL et sauvegardes. La démo gratuite oublie tout.

## Limites connues

- Pas encore de rappel par e-mail : un bandeau prévient la direction dans l'application.
- Un paiement « À vérifier » se rembourse dans Paystack, à la main.
