# F0 — Audit initial RISS GLOBAL

Date : 13/12/2026 (Europe/Paris)
Référence : `RISS_GLOBAL_PROMPT_V1.1.md` + `RISS_GLOBAL_Atlas_visuel_MVP.pdf` (9 planches), transmis par le fondateur.

## 1. État Git constaté (vérifié)

| Élément | Constat |
|---|---|
| Dépôt | https://github.com/JD-Dimitri/riss-global — public |
| Branche par défaut | `main` (seule branche distante) |
| Dernier commit | `9fcf773` « Initial commit » — 13/12/2026 09:32 (Paris), auteur JD-Dimitri |
| Contenu | 1 fichier : `README.md` (2 lignes, en anglais) |
| `git status` | propre, à jour avec `origin/main` |
| AGENTS.md | absent |
| Document de passation | absent |
| GitHub Actions | aucun workflow, 0 exécution |
| Pull requests | aucune |
| Licence | aucune (conforme au prompt : pas de licence sans validation) |

Conclusion : dépôt vierge. Aucune version plus avancée à préserver sur GitHub. Aucun dossier local n'est connecté depuis l'ordinateur du fondateur : une éventuelle version locale (PC, Termux) ou produite avec une autre IA n'a pas pu être comparée.

Branche de travail créée localement : `develop/riss-neural-mvp-01` (non poussée, aucun commit).

## 2. Analyse de l'atlas visuel

| Planche | Vue | Phase annoncée | Exigences extraites |
|---|---|---|---|
| 01 | Direction validée | — | Fond noir, filaments cyan, communautés, profondeur. Image d'origine = référence absolue NEURAL. Planches 02–09 = maquettes, pas des captures. |
| 02 | NEURAL vue globale | MVP 01 | Rotation, zoom, recherche, filtrage, regroupement par domaine. Liens illustratifs, sans causalité. |
| 03 | NEURAL espace de travail | MVP 01 | Panneau gauche (Vue globale, Domaines, Connaissances, Événements, Relations, Sources, Investigations, Principes, Importation), graphe central + recherche, fiche nœud à droite (domaine, statut, relations directes, sources et preuves, historique/investigations). Panneaux repliables, tiroirs mobile, alternative textuelle. Clic sur lien → justification, statut, sources. |
| 04 | Exploration locale | MVP 01 | Voisinage d'un nœud (Pollution maritime → microplastiques, pollution industrielle, déchets ménagers, législation, santé humaine, biodiversité). Direction, type et statut épistémique visibles par relation. |
| 05 | EARTH | MVP 02 | Nœuds géolocalisés sur globe ; concepts abstraits restent dans le graphe. |
| 06 | SOLAR | MVP 02 | Orbites = hiérarchie de navigation, pas distance scientifique. |
| 07 | GALAXY | MVP 02 | Amas = communautés ; taille selon métrique explicite. |
| 08 | TIME | MVP 02 | Distinguer date du phénomène, de publication et d'intégration. |
| 09 | COGNITION | MVP 04 | Graphe global vs graphe cognitif personnel ; couleurs illustratives. |

Implications MVP01 : l'entité `KnowledgeRelation` doit porter `direction`, `type`, `epistemicStatus`, `justification`, sources ; le nœud doit exposer `status` (ex. « à documenter ») ; le modèle `Event` doit prévoir dès F2 trois dates distinctes (phénomène, publication, intégration) pour ne pas bloquer TIME ; `KnowledgeNode` doit accepter une géolocalisation facultative (EARTH).

## 3. Conflits et incohérences relevés

| # | Conflit | Sources | Proposition |
|---|---|---|---|
| C1 | Numérotation des phases : l'atlas indique EARTH/SOLAR/GALAXY/TIME = « MVP 02 » et COGNITION = « MVP 04 » ; le prompt §17 place EDITORIAL CORE en phase 2, GLOBAL EXPLORER en phase 3, COGNITION en phase 5. | Atlas p.05–09 / Prompt §17 | Le prompt V1.1 (plus récent, consolidé) fait foi ; corriger l'atlas lors d'une prochaine version. Décision fondateur. |
| C2 | Planche 06 SOLAR et 07 GALAXY utilisent des regroupements (Santé, Environnement, Économie, Gouvernance, Justice, Sciences) qui ne sont ni les 40 domaines A–AN ni les 12 volumes. | Atlas / Prompt §5 et §11 | Prévoir une table de « macro-domaines » de navigation distincte, mappée aux domaines. À valider. |
| C3 | Fiche nœud « Pollution maritime — Domaine : environnement » : aucun domaine porte ce nom exact ; candidats G (Environnement, propreté et industrie), M (Transports maritimes), AP (Eau/océans, non validé). | Atlas p.03 / Prompt §5 | Rattachement principal G, liens M et AP (si validé). Classification multidimensionnelle déjà prévue. |
| C4 | README (anglais) : « human cognitive augmentation through artificial intelligence ». Le prompt insiste sur l'augmentation cognitive *versus* la décharge cognitive liée à l'IA, et l'autonomie intellectuelle. | README / Prompt §1, §13 | Reformuler le README en français, sans présenter l'IA comme moyen principal de l'augmentation. Décision fondateur. |
| C5 | Le prompt V1.1 « remplace V1.0 et l'addendum D001 », mais ces documents et le corpus ChatGPT (1095 références, 120 principes) ne sont ni dans le dépôt ni transmis. | Prompt §1, §5, §20 | Impossible de vérifier ce qui a été perdu dans la consolidation. Demander les originaux ; ne rien inventer. |
| C6 | Domaine `riss-global.org` « validé D001 » mais réservation/DNS/HTTPS non confirmés. QR éditoriaux définitifs bloqués. | Prompt §1, §10 | `PUBLIC_BASE_URL` configurable ; QR de démonstration seulement. |
| C7 | Dépôt public sans licence : par défaut tous droits réservés, ce qui bloque les contributions externes. | Dépôt / Prompt §4 | Décision de licence à prendre (code et contenus séparément). |
| C8 | Langue : README en anglais, projet et documentation en français. | Dépôt / Prompt | Documentation en français ; identifiants de code en anglais. À confirmer. |

Aucun conflit bloquant pour démarrer F1.

## 4. Versions de stack à vérifier en F1

PHP 8.4, Symfony 7.4 LTS, PostgreSQL, Node LTS, React, Vite, Tailwind, Three.js et `3d-force-graph` / `react-force-graph-3d` : compatibilité et versions supportées à vérifier sur les sources officielles au moment de l'initialisation (F1), pas supposées ici.

## 5. Autorisations constatées

- Aucune autorisation permanente de commit/push n'est attestée (ni AGENTS.md, ni message du fondateur).
- Aucun achat, déploiement, fusion dans `main` autorisé.
- Accès GitHub de la session : lecture et écriture techniquement disponibles, non utilisées pour écrire.
