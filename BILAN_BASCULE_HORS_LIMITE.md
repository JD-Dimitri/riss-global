# BILAN_BASCULE_HORS_LIMITE — RISS GLOBAL

Mise à jour : 13/12/2026 (Europe/Paris). Référence : prompt V1.3. Ce document permet à un autre assistant de reprendre sans l'historique des conversations.

## Synthèse

| Rubrique | État |
|---|---|
| Projet | RISS GLOBAL : encyclopédie systémique (ENCYCLOPEDIA), graphe 3D (NEURAL), édition imprimée (EDITIONS, hors MVP01) |
| Dépôt | https://github.com/JD-Dimitri/riss-global (public) |
| Branche | `develop/riss-neural-mvp-01` (poussée) ; `main` inchangée (`9fcf773`), aucune fusion sans accord |
| Dernier commit | voir `git log -1` sur la branche (ce fichier est mis à jour dans le même commit) |
| Identité Git | D011 : `RISS GLOBAL Dev <dev@riss-global.invalid>` pour les clones locaux ; D011-BIS validée le 13/12/2026 : identité technique attribuée par le connecteur GitHub autorisée sur la branche de développement exclusive ; les premiers commits sont sous `JD-Dimitri` |
| Environnement de l'assistant | Conteneur cloud : PHP 8.6 (conda-forge) et PostgreSQL 16 temporaires pour les tests locaux ; la CI fait foi (PHP 8.4, PostgreSQL 17, Docker) |
| Déploiement | aucun ; aucune migration de production |
| Blocages | aucun |
| Décisions attendues | Q12 à Q18 (`docs/14-OPEN-QUESTIONS.md`), dont Q18 : circuit de publication |
| Prochaine action concrète | Décisions Q17 (libellés I, N, O) et Q18 (publication) ; puis choix d'un hébergement par le fondateur (HTTPS, sauvegardes, domaine) avant tout déploiement |

## Fonctionnalités réalisées (implémentées, testées, synchronisées ; non déployées)

| Phase | Contenu | Preuves |
|---|---|---|
| F0 | Audit, gouvernance (`AGENTS.md`), architecture, décisions | `docs/F0-AUDIT.md`, `docs/13-DECISIONS.md` |
| F1 | Docker Compose (PostgreSQL 17, php-fpm 8.4, nginx, Vite), Symfony 7.4 `/api/v1/health`, React 19, CI 4 jobs | CI |
| Corpus | Convertisseur v2.3 (quatre axes, L1–L9), schéma JSON v0.2, exemple fictif, contrat d'import | 23 tests Python |
| F2 | 11 entités Doctrine, 3 migrations (schéma avec contraintes et déclencheurs en ajout seul ; domaines A–AZ et méthodologies ; comptes), voisinage par CTE récursive bornée | tests d'intégration |
| F3 | API publique en lecture `/api/v1` (domaines, méthodologies, nœuds, relations, graphe, voisinage, statistiques, articles, révisions, recherche), problem+json, rien de privé exposé, OpenAPI 3.1 vérifié par test, jeu de démonstration fictif `riss:demo:load` | `KnowledgeApiTest`, `OpenApiContractTest` |
| F4 | Encyclopédie : liste, lecture en sections, révisions ; rédaction : comptes (`riss:user:create`), session HttpOnly SameSite=Lax, CSRF, rôles, API `/api/v1/editor`, éditeur par sections avec aperçu, conflits de révision | `EditorApiTest`, tests Vitest |
| F5 | RISS NEURAL : graphe 3D (couleur = statut épistémique, taille = degré), recherche, filtre de domaine, voisinage, fiche du nœud et du lien, vue texte accessible, mobile | tests Vitest, vérification Chromium |
| F6 | Navigation article ↔ graphe dans les deux sens | tests Vitest |
| F7 | Liens permanents `/n/:id` (alias résolus) et `/a/:id`, QR code SVG local, jamais pour une reconstruction (L6, garde dans le modèle) | tests PHPUnit et Vitest |
| F8 | `riss:corpus:import` : à blanc par défaut, `--apply`, tout en DRAFT et PRIVATE, aucune promotion, idempotent, journalisé ; essai local sur les lots 01–05 : 323 nœuds, 20 propositions ou pistes, 1 069 relations, 0 écartée | `CorpusImporterTest` (exemple fictif) |
| F9 | Limitation des tentatives de connexion (5 par 15 minutes), déconnexion en POST, en-têtes de sécurité | `docs/09-SECURITY.md` |
| F10 | Chargement à la demande (bundle initial 98 Ko compressé), 0 violation axe-core sur toutes les pages, mesures | `docs/10-PERFORMANCE-ACCESSIBILITY.md` |
| F11 | Ce bilan, README avec les commandes | — |
| Production préparée | `docker-compose.prod.yml` et `infrastructure/docker/production/` : php-fpm 8.4 sans outils de développement (OPcache, autoloader optimisé, cache préchauffé, utilisateur non root), nginx qui sert le build React avec CSP stricte, en-têtes de sécurité, HSTS sous HTTPS seulement, repli SPA, cache long des assets ; secrets par variables d'environnement ; CORS fermé par défaut (même origine). **Non déployée** | job CI « Configuration de production » : build, migrations, démo, santé, en-têtes, repli SPA, mode prod ; 0 violation CSP sous Chromium (local) |
| Démo autonome | `npm run build:standalone` produit `frontend/dist-standalone/riss-global-demo.html` : un fichier unique, hors ligne, avec une API simulée sur un instantané du jeu FICTIF DEMO-* (`src/standalone/demo-snapshot.json`), une navigation par `#` et la connexion désactivée | build en CI, vérification Chromium hors ligne (0 requête externe) |

## Tests exécutés

- Backend : PHPUnit 47 tests, 296 assertions ; PHPStan niveau 8 ; migrations montée, descente et remontée ; validation du schéma (local et CI).
- Frontend : 25 tests Vitest sur données fictives, Oxlint, typecheck, build, Prettier (local et CI).
- Corpus : 23 tests Python (local et CI).
- Docker : démarrage, santé de l'API et de la base, persistance après redémarrage (CI).
- Production préparée : images construites, migrations, démo, santé de l'API derrière nginx, CSP et en-têtes, repli SPA, Symfony en mode prod sans débogage (CI) ; pages principales sans violation CSP sous Chromium (local).
- Vérifications automatisées en Chromium headless sur l'API locale : rendu 3D, fiche, vue texte, mobile, parcours de rédaction de bout en bout (compte jetable local), liens permanents et QR, audit axe-core.

## Résultats CI

Tous les commits de F2 à F11 ont une CI verte, sauf `675565f` (échec de mise en forme Prettier, corrigé par `875882e`, vert). `4d7678f` (production préparée) : 5/5 jobs verts. Le résultat du dernier commit est à vérifier dans GitHub Actions.

## Corpus

Lots 01 à 05 V0.1 (323 entrées) convertis hors dépôt public, dans le dossier projet `riss-global-corpus/` (`lots-01-05.v0.2.json`, rapport `LOTS-01-05-MIGRATION-REPORT.md`) : 0 erreur, 3 avertissements (libellés I, N, O : Q17). Prochain lot attendu : P à S. Le corpus n'entre jamais dans le dépôt, les logs CI ni les artefacts (L9).

## Reprise en local

1. Cloner, se placer sur `develop/riss-neural-mvp-01`, configurer l'identité D011 localement.
2. `cp .env.example .env`, puis `docker compose up -d --build`.
3. Dans le conteneur `php` : `doctrine:migrations:migrate`, `riss:demo:load`, `riss:user:create … -r ROLE_EDITOR`.
4. Interface sur http://localhost:5173.

Sans Docker (conteneur d'assistant) : PHP 8.4 ou plus et PostgreSQL ; Composer peut exiger `--prefer-source` si le proxy bloque les archives GitHub.

## Travaux restants

- Circuit de publication (Q18) : relecture obligatoire avant mise en ligne d'une révision, et droit de publier.
- Production : choix d'un hébergement, HTTPS, sauvegardes de la base, création du premier compte administrateur (relève d'un déploiement, non autorisé à ce stade). La configuration est prête et testée en CI.
- F5 : onglets Événements, Sources, Investigations (aucune donnée de ce type dans le modèle pour l'instant). Fait : onglets Filtres, Domaines, Types ; couleur et regroupement par domaine ; panneaux repliables sur mobile.
- F8 : import des articles, sources et preuves quand le format du corpus les portera.
- F10 : test avec un vrai lecteur d'écran, Lighthouse sur un build de production.

## JP (jauge de progression)

| Chantier | Avancement | État |
|---|---|---|
| F0 audit | ██████████ 100 % | CI verte |
| F1 socle | ██████████ 100 % | CI verte |
| F2 modèle | ██████████ 100 % | CI verte |
| F3 API publique | ██████████ 100 % | CI verte |
| F4 encyclopédie et rédaction | █████████░ 90 % | reste Q18 |
| F5 RISS NEURAL | █████████░ 92 % | reste onglets Événements, Sources, Investigations |
| F6 navigation | █████████░ 90 % | — |
| F7 liens et QR | ██████████ 100 % | CI verte |
| F8 import | █████████░ 90 % | reste articles et sources |
| F9 sécurité | █████████░ 88 % | CSP de production testée ; reste revue externe, HTTPS réel |
| F10 performance et accessibilité | ████████░░ 80 % | reste lecteur d'écran, Lighthouse |
| F11 passation | ██████████ 100 % | ce document |

## JPGLOB (jauge globale)

Environ 84 % du MVP01 : tout le périmètre fonctionnel est implémenté et testé, la configuration de production est prête et contrôlée en CI (non déployée) ; restent les décisions Q12 à Q18, l'hébergement et les finitions listées ci-dessus. Le projet global (MVP02 et suivants : EARTH, SOLAR, GALAXY, TIME, EDITIONS, COGNITION) n'est pas commencé.
