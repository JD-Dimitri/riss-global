# BILAN_BASCULE_HORS_LIMITE — RISS GLOBAL

Mise à jour : 13/12/2026 (Europe/Paris). Référence : prompt V1.3.

| Rubrique | État |
|---|---|
| Projet | RISS GLOBAL : encyclopédie systémique, RISS NEURAL (graphe 3D), RISS EDITIONS |
| Dépôt | https://github.com/JD-Dimitri/riss-global (public) |
| Branche | `develop/riss-neural-mvp-01` (poussée) ; `main` inchangée (`9fcf773`) |
| Dernier commit | voir `git log -1` sur la branche (ce fichier est mis à jour dans le même commit) |
| Environnement de l'assistant | PHP 8.6 (conda-forge) et PostgreSQL 16 temporaires pour les tests locaux ; la CI fait foi (PHP 8.4, PostgreSQL 17) |
| Identité Git | `RISS GLOBAL Dev <dev@riss-global.invalid>` depuis D011 ; les 4 premiers commits sont sous `JD-Dimitri` |
| Fonctionnalités réalisées | F0 audit et gouvernance. F1 socle : Docker Compose (PostgreSQL 17, php-fpm 8.4, nginx, Vite), Symfony 7.4 `/api/v1/health` avec contrôle base et en-têtes de sécurité, React 19 avec accueil à deux entrées et état de l'API. F2 modèle de données : 10 entités Doctrine, 2 migrations (schéma avec contraintes et déclencheurs append-only ; domaines A–AZ et méthodologies), voisinage par CTE récursive bornée. Convertisseur de corpus v2.3 (quatre axes, L1–L9, axes explicites contrôlés, propositions en tableau ou en puces identifiées, pistes INV), schéma JSON v0.2, exemple fictif, contrat d'import. |
| Tests | Backend : PHPUnit 18 tests (dont 14 d'intégration PostgreSQL) + PHPStan niveau 8, migrations montée/descente/remontée et validation du schéma (local et CI). Frontend : 5 tests Vitest, Oxlint, typecheck, build, Prettier (local et CI). Corpus : 23 tests (local et CI). Docker : démarrage, santé API + base, persistance après redémarrage (CI). |
| Résultats CI | Run 49096723374 sur `6d4da6f` : 4/4 jobs verts (corpus, frontend, backend, Docker). Le résultat du dernier commit est à vérifier dans GitHub Actions. |
| Corpus | Lots 01 à 05 V0.1 (323 entrées) convertis en v0.2 hors dépôt public, dans le dossier projet `riss-global-corpus/` (`lots-01-05.v0.2.json`, rapport `LOTS-01-05-MIGRATION-REPORT.md`) : 0 erreur, 3 avertissements (libellés I, N, O, Q17), 1 038 relations candidates, 1 suspendue, 20 propositions ou pistes du fondateur. Prochain lot attendu : P à S (112). |
| Travaux restants | F3 API ; F4 encyclopédie et éditeur ; F5 graphe 3D ; F6 à F11 (prompt §17) |
| Blocages | aucun pour F2 |
| Décisions attendues | Q12 à Q17 (`docs/14-OPEN-QUESTIONS.md`) |
| Prochaine action concrète | F3 : API REST /api/v1 (domaines, nœuds, relations, graphe et voisinage, articles et révisions, recherche), OpenAPI, pagination, filtres, aucune donnée privée dans l'API publique |
| JP | F0 100 % ; F1 100 % ; contrat corpus 100 % ; F2 100 % (à confirmer par la CI) |
| JPGLOB | environ 20 % du MVP01 (F0 à F2 sur F0 à F11, outillage du corpus ; pas encore d'interface métier) |
