# AGENTS.md — Règles pour tout assistant travaillant sur RISS GLOBAL

Statut : adopté F0 (13/12/2026) ; règles de contenu à confirmer par le fondateur.

## Sources de vérité

1. GitHub `JD-Dimitri/riss-global` pour le code synchronisé.
2. `RISS_GLOBAL_PROMPT_V1.1.md` (13/12/2026) pour les exigences ; l'atlas visuel pour la direction graphique de RISS NEURAL.
3. `BILAN_BASCULE_HORS_LIMITE.md` pour l'état de reprise.
4. `docs/13-DECISIONS.md` pour les décisions validées.

## Avant chaque intervention

Vérifier remote, branche, `git status`, `git fetch`, divergences, ce fichier, le bilan de passation et les derniers GitHub Actions. Ne jamais écraser une version plus avancée.

## Branches

- `main` : protégée ; aucune fusion sans accord explicite du fondateur.
- `develop/riss-neural-mvp-01` : branche de travail MVP01.

## Commits et push

- Autorisation permanente : **ACCORDÉE le 13/12/2026** par le fondateur, pour `develop/riss-neural-mvp-01` uniquement.
- Commits incrémentaux après tests, sur cette branche uniquement ; vérifier ensuite le commit distant et la CI.
- Auteur des commits : `JD-Dimitri <254750674+JD-Dimitri@users.noreply.github.com>` (configuration locale du dépôt) ; aucune mention attribuant le travail à une IA dans les fichiers ou l'historique.

## Interdits sans accord explicite

Fusion dans `main`, déploiement ou migration en production, suppression de données, branches ou dépôts, force push, réécriture d'historique, modification des secrets, achat ou service payant, choix de licence.

## Contenu

- Ne jamais inventer sources, statistiques, citations, résultats de tests.
- Distinguer provenance (ORI, IA, VAL) et statuts épistémiques (FE, FR, HYP, CTR, INV, PL, INC, REF).
- Préserver les formulations originales du fondateur, y compris les propositions controversées, comme propositions à auditer.
- Fixtures clairement étiquetées comme fictives.
- Aucun manuscrit commercial, brouillon privé ni donnée personnelle dans ce dépôt public. Les lots de corpus restent hors dépôt tant que Q11 n'est pas tranchée.

## Restitution

Chaque intervention se termine par F, TF, RF, BIL, JP, JPGLOB, en distinguant implémenté, testé, synchronisé et déployé.
