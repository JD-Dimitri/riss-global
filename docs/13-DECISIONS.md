# 13 — Décisions

Source de référence : PROMPT GLOBAL V2.0 (13/12/2026), qui remplace V1.1 à V1.9 et reprend Q01–Q08 et L1–L9. Les décisions V2.0 priment sur les mentions antérieures contradictoires.

## Familles de décisions intégrées par V2.0 (validées fonctionnellement le 13/12/2026)

Validation fonctionnelle par le fondateur, non validation scientifique des instruments. Aucune ne modifie le MVP01 : elles relèvent des MVP suivants (voir `30-AUDIT-IMPACT-V2.0.md`).

| Famille | Module | Portée logicielle au MVP01 |
|---|---|---|
| HIST-01–12 | RISS HISTORY dans RISS TIME (PNRE, RPNR, PRIH, DRS) | Contrats temporels documentés ; points d'extension additifs seulement |
| RKC-01–10 | RISS KNOWLEDGE CITY | Aucune ; MVP03 |
| SRC-01–12 | RISS SOURCES, RESR | Aucune ; MVP03/04 |
| CONV-01–14 | RISS CONVERGENCE, MCE, RRS | Aucune ; MVP03/04 |
| PRUC-01–15 | PRUC, RISS CONTRIBUTIONS, RUC, GCS | Aucune |
| INB-DEC-01–16 | RISS INBOX, ACCIDENTOLOGY, PREVENTION | Aucune |
| ONT-DEC-01–14 | RISS ONTOLOGY (référence historique distincte de la connaissance canonique, arbitrages, relations typées) | Aucune sans accord ; aucune fusion d'identifiants |

## Décisions de projet

| ID | Décision | Statut | Source |
|---|---|---|---|
| D001 | Domaine cible `riss-global.org` (réservation, DNS et HTTPS non confirmés) | VALIDÉ | Prompt §1 |
| D002 | Visualisation neuronale 3D = représentation principale (fond noir, filaments cyan, communautés, vraie profondeur WebGL) | VALIDÉ | Prompt §1, §9 ; atlas p.01 |
| D003 | Architecture ENCYCLOPEDIA / NEURAL / EDITIONS, source de vérité unique | VALIDÉ | Prompt §2 |
| D004 | Routes permanentes `/r/{permanentId}`, `/neural/{nodeId}`, `/encyclopedia/{articleId}`, `/edition/...` ; ID jamais réattribué | VALIDÉ | Prompt §10 |
| D005 | Stack : React/TS/Vite + Symfony 7.4 LTS/PHP 8.4 + PostgreSQL, monolithe modulaire, pas de Neo4j sans benchmark | VALIDÉ | Prompt §3 |
| D006 | Branche de travail exclusive `develop/riss-neural-mvp-01` | VALIDÉ | Q01 |
| D007 | Commits et push incrémentaux autorisés sur cette branche uniquement | VALIDÉ | Q01 |
| D008 | Linter frontend : Oxlint + Prettier au lieu d'ESLint, car `typescript-eslint` ne prend pas en charge TypeScript 7 (pairs `<6.1.0`, vérifié le 13/12/2026) | PROPOSÉ, à valider | F1 |
| D009 | Symfony 7.4 LTS conservé alors que Symfony 8.2 existe (Packagist, 13/12/2026) | VALIDÉ (prompt) | F1 |
| D011 | Identité Git des commits : `RISS GLOBAL Dev <dev@riss-global.invalid>` | VALIDÉ | Fondateur, 13/12/2026 |
| D011-BIS | Autorisation permanente de commits et push via le connecteur GitHub avec son identité technique attribuée, exclusivement sur `develop/riss-neural-mvp-01` ; D011 maintenue pour les clones locaux ; toutes les autres règles restent applicables. | VALIDÉ | Fondateur, 13/12/2026 |
| D010 | PHP 8.4 exigé (composer, Docker, CI). L'environnement de l'assistant n'a que PHP 8.3 : tests backend exécutés en CI | TECHNIQUE | F1 |

## Décisions du fondateur Q01–Q08

| ID | Décision |
|---|---|
| Q01 | Commits et push incrémentaux sur `develop/riss-neural-mvp-01` uniquement. |
| Q02 | La numérotation du prompt prévaut sur l'atlas : EARTH/SOLAR/GALAXY/TIME en MVP03, COGNITION en MVP05. L'atlas reste la référence graphique. |
| Q03 | Introduire des macro-domaines de navigation, distincts des domaines historiques et des volumes, avec correspondances multiples ; nomenclature à valider. |
| Q04 | README bilingue français–anglais. |
| Q05 | Importer progressivement les lots ; documenter le schéma JSON (voir `docs/import/CORPUS-IMPORT-CONTRACT.md`). |
| Q06 | Aucune licence pour le moment. |
| Q07 | GitHub = référence du code synchronisé, après vérification des versions locales éventuelles. |
| Q08 | Identité Git autorisée, sans usurper la signature personnelle du fondateur (voir D011). |

## Décisions corpus L1–L9

| ID | Décision | Mise en œuvre |
|---|---|---|
| L1 | B — Logement et conditions d’existence | Libellé validé dans le convertisseur |
| L2 | C — Sécurité et coexistence sociale | Idem |
| L3 | Séparer origine, restitution, validation et statut épistémique | Quatre axes du schéma v0.2 |
| L4 | Conserver les identifiants historiques de travail | `RISS-XNNN` stables + UUID v5 |
| L5 | Unifier les doublons après réconciliation seulement | C008/X008 : `CANDIDATE_NOT_MERGED` + alias |
| L6 | Reconstructions importées en DRAFT uniquement | Contrainte du schéma |
| L7 | B008–W retiré des relations actives, trace conservée | `corpus-reconciliation.v1.json` |
| L8 | Propositions fondatrices = nœuds distincts à auditer | Nœuds `proposition`, PL, DRAFT, 3 revues |
| L9 | Corpus scientifique hors du dépôt public | `.gitignore` + test anti-fuite |
