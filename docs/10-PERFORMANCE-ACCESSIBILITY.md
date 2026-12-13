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
- Graphe au-delà de 2 000 nœuds : pagination ou agrégation par domaine à concevoir quand le corpus dépassera ce seuil.
