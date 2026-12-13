# BILAN_BASCULE_HORS_LIMITE — RISS GLOBAL

Mise à jour : 13/12/2026 (Europe/Paris). Référence : prompt V1.3.

| Rubrique | État |
|---|---|
| Projet | RISS GLOBAL : encyclopédie systémique, RISS NEURAL (graphe 3D), RISS EDITIONS |
| Dépôt | https://github.com/JD-Dimitri/riss-global (public) |
| Branche | `develop/riss-neural-mvp-01` (poussée) ; `main` inchangée (`9fcf773`) |
| Dernier commit | voir `git log -1` sur la branche (ce fichier est mis à jour dans le même commit) |
| Identité Git | `RISS GLOBAL Dev <dev@riss-global.invalid>` depuis D011 ; les 4 premiers commits sont sous `JD-Dimitri` |
| Fonctionnalités réalisées | F0 audit et gouvernance. F1 socle : Docker Compose (PostgreSQL 17, php-fpm 8.4, nginx, Vite), Symfony 7.4 `/api/v1/health` avec contrôle base et en-têtes de sécurité, React 19 avec accueil à deux entrées et état de l'API. Convertisseur de corpus v2.2 (quatre axes, L1–L9, axes explicites contrôlés, propositions en tableau ou en puces identifiées, pistes INV), schéma JSON v0.2, exemple fictif, contrat d'import. |
| Tests | Backend : PHPUnit 4 tests + PHPStan niveau 8 (CI). Frontend : 5 tests Vitest, Oxlint, typecheck, build, Prettier (local et CI). Corpus : 22 tests (local et CI). Docker : démarrage, santé API + base, persistance après redémarrage (CI). |
| Résultats CI | Run 49096723374 sur `6d4da6f` : 4/4 jobs verts (corpus, frontend, backend, Docker). Le résultat du dernier commit est à vérifier dans GitHub Actions. |
| Corpus | Lots 01 à 04 V0.1 (235 entrées) convertis en v0.2 hors dépôt public, dans le dossier projet `riss-global-corpus/` (`lots-01-04.v0.2.json`, rapport `LOTS-01-04-MIGRATION-REPORT.md`) : 0 erreur, 1 avertissement (libellé du domaine I, Q17), 774 relations candidates, 1 suspendue, 18 propositions ou pistes du fondateur. Prochain lot attendu : M à O (88). |
| Travaux restants | F2 modèle de données et migrations ; F3 API ; F4 encyclopédie et éditeur ; F5 graphe 3D ; F6 à F11 (prompt §17) |
| Blocages | aucun pour F2 |
| Décisions attendues | Q12 à Q17 (`docs/14-OPEN-QUESTIONS.md`) |
| Prochaine action concrète | F2 : entités Doctrine (Domain, KnowledgeNode, KnowledgeRelation, alias, provenance à quatre axes, ArticleRevision append-only), migrations PostgreSQL, tests d'intégration |
| JP | F0 100 % ; F1 100 % (CI verte) ; contrat corpus v0.2 100 % |
| JPGLOB | environ 10 % du MVP01 (2 étapes sur 12 et l'outillage du corpus ; aucune fonctionnalité métier encore) |
