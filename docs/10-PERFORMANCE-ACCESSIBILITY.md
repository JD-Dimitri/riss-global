# 10 — Performances, responsive et accessibilité (F10, MVP01)

Mesures locales du 13/12/2026 : serveur PHP intégré en mode dev, PostgreSQL 16, 365 nœuds et 1 093 relations en base (jeu de démonstration et corpus privé importé, ce dernier non public), Chromium headless. Ce sont des ordres de grandeur, pas une mesure de production.

## Frontend

| Élément | Taille (compressée gzip) | Chargement |
|---|---|---|
| Application (React, routeur, requêtes, pages de lecture) | 313 Ko (98 Ko) | initial |
| RISS NEURAL (page) | 16 Ko (5 Ko) | à la demande, `/neural` |
| Éditeur d'articles | 8 Ko (3 Ko) | à la demande, `/encyclopedia/:id/edit` |
| QR code | 23 Ko (9 Ko) | à la demande, fiche ou article |
| Moteur 3D (three.js, 3d-force-graph) | 1 520 Ko (409 Ko) | à la demande, vue 3D seulement |

- Aucune nouvelle tentative côté client sur une erreur 4xx (contenu non public, session absente).
- `prefers-reduced-motion` : animations CSS coupées, simulation du graphe figée et caméra sans transition.

## API (temps de réponse locaux)

`/graph` 23 ms, `/graph/neighborhood` profondeur 4 : 22 ms, `/search` 20 ms, `/nodes?limit=100` 21 ms. Le voisinage est borné (profondeur 4 au plus, 1 000 nœuds) ; le graphe global est plafonné à 2 000 nœuds.

## Mesure synthétique du graphe, 100 à 10 000 nœuds (CA40)

Commande : `php bin/console riss:bench:graph [--sizes=100,1000,10000] [--links=3] [--runs=3]`. Elle crée des nœuds fictifs `BENCH-*`, publics, reliés au hasard (graine fixe), dans une transaction **toujours annulée** ; elle est refusée en production et si des nœuds `BENCH-*` existent déjà. Le temps mesuré est celui du service du graphe (requêtes et construction du tableau), sans HTTP.

Mesure locale du 13/12/2026 (conteneur 4 cœurs, PHP 8.6 en mode dev, PostgreSQL 16, médiane de 3 passages, 3 relations sortantes par nœud) :

| Nœuds | Relations | `/graph` complet | `/graph` plafonné à 2 000 | Voisinage profondeur 2 | Voisinage profondeur 4 (borné à 1 000) | Mémoire PHP max |
|---|---|---|---|---|---|---|
| 100 | 297 | 23 ms, 79 Ko | 28 ms, 88 Ko | 7 ms (27 nœuds) | 22 ms (100 nœuds) | 50 Mo |
| 1 000 | 2 997 | 198 ms, 798 Ko | 311 ms, 807 Ko | 13 ms (40 nœuds) | 375 ms (789 nœuds) | 108 Mo |
| 10 000 | 29 997 | 2 423 ms, 7,8 Mo | 534 ms, 1,6 Mo | 8 ms (30 nœuds) | 132 ms (1 000 nœuds) | 646 Mo |

Lecture :

- Le plafond de 2 000 nœuds du graphe global est nécessaire : sans lui, 10 000 nœuds coûtent 2,4 s et 7,8 Mo de JSON.
- Le voisinage reste rapide quand il est petit ; à profondeur 4 sur un graphe dense, il est dominé par l'hydratation de centaines de nœuds (375 ms pour 789 nœuds).
- Mesures en mode dev, sans cache d'opcodes ni réglage de PostgreSQL : ce sont des ordres de grandeur, pas une mesure de production. Le rendu 3D côté navigateur n'est pas mesuré ici.

## Accessibilité

- Audit axe-core (règles WCAG 2.0 et 2.1 A et AA, plus les bonnes pratiques) : **0 violation** sur l'accueil, l'encyclopédie, un article, RISS NEURAL (vue globale et fiche, vue texte), la connexion, l'éditeur (mobile 390 px) et la page introuvable.
- La vue 3D n'est pas utilisable au clavier ni par un lecteur d'écran : elle est masquée aux technologies d'assistance (`aria-hidden`), et la **vue texte** équivalente (nœuds, liens, fiches) est toujours disponible. Elle s'active d'office sans WebGL.
- Le statut épistémique n'est jamais porté par la couleur seule : libellé texte partout.
- Formulaires étiquetés, messages d'erreur en `role="alert"`, confirmations en `role="status"`.

## Responsive

Mise en page vérifiée à 1 440 px et 390 px : pas de défilement horizontal sur l'article et l'éditeur ; sur mobile, RISS NEURAL empile graphe, filtres et fiche.

## Restant

- Test avec un vrai lecteur d'écran (NVDA, VoiceOver) et parcours complet au clavier : non faits.
- Mesure Lighthouse sur un build de production servi par nginx : à faire avec la configuration de production.
- Graphe au-delà de 2 000 nœuds : pagination ou agrégation par domaine à concevoir quand le corpus dépassera ce seuil (le corpus actif compte 1 050 entrées).
- Mesure du rendu 3D (images par seconde) avec 1 000 à 10 000 nœuds synthétiques dans le navigateur : à faire.
- Optimisations possibles repérées par la mesure : hydratation partielle (DTO en DQL) pour le graphe global et le voisinage profond.
