# AGENTS.md — Règles pour tout assistant travaillant sur RISS GLOBAL

Statut : adopté (13/12/2026), aligné sur le PROMPT GLOBAL V2.0 (Q01–Q08, L1–L9 et familles HIST, RKC, SRC, CONV, PRUC, INB-DEC, ONT-DEC).

## Sources de vérité

1. GitHub `JD-Dimitri/riss-global` pour le code synchronisé.
2. `RISS_GLOBAL_PROMPT_V2.0.md` (13/12/2026, document privé hors dépôt) pour les exigences et la planification ; il remplace V1.1 à V1.9. L'atlas visuel sert pour la direction graphique uniquement (Q02).
3. `BILAN_BASCULE_HORS_LIMITE.md` pour l'état de reprise.
4. `docs/13-DECISIONS.md` pour les décisions validées.
5. `docs/30-AUDIT-IMPACT-V2.0.md` pour les écarts entre V2.0 et l'existant.
6. `docs/12-ROADMAP.md` pour la feuille de route et le registre d'avancement.

## Avant chaque intervention

Vérifier remote, branche, `git status`, `git fetch`, divergences, ce fichier, le bilan de passation et les derniers GitHub Actions. Ne jamais écraser une version plus avancée.

## Branches

- `main` : protégée ; aucune fusion sans accord explicite du fondateur.
- `develop/riss-neural-mvp-01` : branche de travail MVP01.

## Commits et push

- Autorisation permanente : **ACCORDÉE le 13/12/2026** par le fondateur, pour `develop/riss-neural-mvp-01` uniquement.
- Commits incrémentaux après tests, sur cette branche uniquement ; vérifier ensuite le commit distant et la CI.
- Auteur des commits locaux : `RISS GLOBAL Dev <dev@riss-global.invalid>` (D011, configuration locale du dépôt).
- D011-BIS (validé le 13/12/2026) : autorisation permanente de commits et push via le connecteur GitHub avec son identité technique attribuée, exclusivement sur `develop/riss-neural-mvp-01`. Toutes les autres règles restent applicables.
- Ne jamais usurper l'identité personnelle du fondateur ; aucune mention attribuant le travail à une IA dans les fichiers ou l'historique.

## Interdits sans accord explicite

Fusion dans `main`, déploiement ou migration en production, suppression de données, branches ou dépôts, force push, réécriture d'historique, modification des secrets, achat ou service payant, choix de licence.

## Coordination multi-agents

- ChatGPT : recherche scientifique, corpus, ontologie, investigation, bibliographie (commits via D011-BIS).
- Claude : architecture logicielle, développement, intégration, tests, documentation technique (commits D011).
- Fondateur : directions scientifique, fonctionnelle et éditoriale ; arbitrages et validations.
- Toujours `git fetch` et rebase sur la branche distante avant de pousser ; ne jamais écraser le travail d'un autre agent.
- Les modules HISTORY, TIME, KNOWLEDGE CITY, SOURCES, CONVERGENCE, CONTRIBUTIONS, INBOX, ACCIDENTOLOGY, PREVENTION et ONTOLOGY ne sont pas implémentés au MVP01 sans accord ; seuls des points d'extension additifs sont admis.
- Une seule version active par lot : les archives ne sont jamais importées cumulativement.

## Contenu

- Ne jamais inventer sources, statistiques, citations, résultats de tests.
- Quatre axes indépendants (L3) : origine (ORI, IA, COLLABORATIVE, SOURCE, UNKNOWN ; FOND = alias de ORI), restitution (HIST, REC, NEW, UNKNOWN), validation (DRAFT…ARCHIVED), statut épistémique (FE, FR, HYP, CTR, INV, PL, INC, REF). VAL est une trace de décision, pas un axe. Ne jamais déduire FE ou VALIDATED de HIST ou ORI.
- Reconstructions (REC) en DRAFT, privées, sans lien public ni QR (L6). Aucune fusion de doublons sans réconciliation (L5).
- Contrat d'import : `docs/import/CORPUS-IMPORT-CONTRACT.md`.
- Préserver les formulations originales du fondateur, y compris les propositions controversées, comme propositions à auditer.
- Fixtures clairement étiquetées comme fictives.
- Aucun manuscrit commercial, brouillon privé ni donnée personnelle dans ce dépôt public. Lots de corpus, JSON réels, exports et sauvegardes restent hors du dépôt, des logs CI et des artefacts (L9). Contrôler les fichiers suivis et le diff avant chaque commit.

## Restitution

Chaque intervention se termine par F, TF, RF, BIL, JP, JPGLOB, en distinguant implémenté, testé, synchronisé et déployé.
