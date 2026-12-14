# BILAN_BASCULE_HORS_LIMITE — RISS GLOBAL

Mise à jour : 13/12/2026 (Europe/Paris). Référence : PROMPT GLOBAL V2.0 (privé, hors dépôt) ; écarts dans `docs/30-AUDIT-IMPACT-V2.0.md`. Ce document permet à un autre assistant de reprendre sans l'historique des conversations.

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
| Décisions attendues | Q12 à Q25 (`docs/14-OPEN-QUESTIONS.md`), dont Q17/Q17-bis (libellés), Q18 (publication et rôles, y compris relations créées par la rédaction), Q20 (dates), Q23 (18 fichiers non reçus), Q25 (tri et identifiant définitif des entrées INBOX saisies) ; Q19 traitée par le convertisseur 2.4 rétrocompatible (à confirmer) |
| Prochaine action concrète | Documentation V2.0 manquante (M1-09), route `/r/` (M1-10), registre des méthodologies (M1-11) ; mesure du rendu 3D ; décisions Q17, Q18, Q20, Q23 du fondateur. Hébergement à choisir avant tout déploiement |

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
| Corpus V2.0 | Convertisseur 2.4 et schéma 0.3.0 (extensions, axes composites, version du fichier prioritaire) ; import à une seule version active par lot, `--replace-version` qui ne met à jour que les nœuds DRAFT, protège les autres et ne supprime rien. Essai privé sur les 11 lots actifs : 0 erreur, 143 avertissements, 1 050 entrées | 34 tests Python, `CorpusImporterTest` |
| Export (CA29) | `riss.corpus.export` 0.1.0 : public par `GET /api/v1/editor/export`, privé seulement en console (`riss:corpus:export --include-private`), refusé dans le dépôt Git (L9) | `CorpusExporterTest`, `EditorApiTest` |
| Relations (CA09) | `POST /api/v1/editor/relations` et formulaire « Ajouter une relation » dans la fiche : DRAFT, COLLABORATIVE, jamais FE, justification des relations causales | `EditorApiTest`, Vitest |
| NEURAL du 13/12 et du 14/12 | Bouton « Étaler » : sphères rangées par domaine, sans cadres, titres des thèmes seuls avec bouton « i » et boîte informative, filaments plus clairs ; recherche par thème (code ou libellé de domaine) | `graphFocus.test`, `NeuralPage.test`, `e2e/standalone.spec.ts` (WebGL logiciel SwiftShader, PC et Pixel 7) |
| INBOX minimale (accord du 13/12) | Table `inbox_item` (migration additive, contrainte `visibility = 'PRIVATE'`) ; `POST`/`GET /api/v1/editor/inbox` ; formulaire « Ajouter un item » (rédaction seulement) : cible INBOX, domaine ou nœud, nature, origine (jamais IA), verbatim conservé tel quel, référence provisoire `INB-P-…`, statut RECEIVED ; journal d'audit sans le verbatim ; absent de l'API publique et des exports | `EditorApiTest`, `NeuralPage.test` |
| Bout en bout | Playwright 1.63 sur la version autonome, PC 1440 et Pixel 7, hors ligne, en CI | `frontend/e2e/standalone.spec.ts` |
| Performance (CA40) | `riss:bench:graph` : 100 à 10 000 nœuds synthétiques, transaction annulée ; résultats dans `docs/10-PERFORMANCE-ACCESSIBILITY.md` | `BenchGraphCommandTest` |
| Document pilote (CA34) | `riss:edition:chapter` : article public en chapitre Markdown (axes, relations et statuts, lien permanent, jamais pour REC) ; exemple `docs/editions/chapitre-pilote-DEMO-G001.md` (données fictives) | `ChapterRendererTest` |
| Démo autonome | `npm run build:standalone` produit `frontend/dist-standalone/riss-global-demo.html` : un fichier unique, hors ligne, avec une API simulée sur un instantané du jeu FICTIF DEMO-* (`src/standalone/demo-snapshot.json`), une navigation par `#` et la connexion désactivée | build en CI, vérification Chromium hors ligne (0 requête externe) |

## Tests exécutés

- Backend : PHPUnit 61 tests, 515 assertions ; PHPStan niveau 8 ; migrations montée, descente et remontée ; validation du schéma (local et CI).
- Frontend : 29 tests Vitest sur données fictives, 8 tests Playwright (4 scénarios × PC et mobile), Oxlint, typecheck, build, Prettier (local et CI).
- Corpus : 34 tests Python (local et CI).
- Docker : démarrage, santé de l'API et de la base, persistance après redémarrage (CI).
- Production préparée : images construites, migrations, démo, santé de l'API derrière nginx, CSP et en-têtes, repli SPA, Symfony en mode prod sans débogage (CI) ; pages principales sans violation CSP sous Chromium (local).
- Vérifications automatisées en Chromium headless sur l'API locale : rendu 3D, fiche, vue texte, mobile, parcours de rédaction de bout en bout (compte jetable local), liens permanents et QR, audit axe-core.

## Résultats CI

Tous les commits de F2 à F11 ont une CI verte, sauf `675565f` (échec de mise en forme Prettier, corrigé par `875882e`, vert). `4d7678f` (production préparée) : 5/5 jobs verts. Commits du 13/12 après-midi (f230c60, 6f3e4dd, 6e36f2c, 16845e9, 0f7d0d5, 9b19e4b) : CI verte, Playwright compris. Le résultat du dernier commit est à vérifier dans GitHub Actions.

## Corpus

Passation du 13/12/2026 (PROMPT V2.0) : 11 lots actifs (01–06 V0.4, 07–08 V0.3, 09 V0.2, 10–11 V0.1), 1 050 entrées et 1 050 identifiants uniques, INBOX (50 entrées), registres d'arbitrage (18 groupes, 183 paires). Copie privée vérifiée par SHA256 dans le dossier projet `riss-global-corpus/passation-20261213/` (46 fichiers sur 63 reçus). Aperçu du convertisseur 2.3 : 642 erreurs de format, aucune liée au contenu (voir l'audit §2). Rien n'est importé en base. Les archives ne sont jamais importées cumulativement.

Historique : Lots 01 à 05 V0.1 (323 entrées) convertis hors dépôt public, dans le dossier projet `riss-global-corpus/` (`lots-01-05.v0.2.json`, rapport `LOTS-01-05-MIGRATION-REPORT.md`) : 0 erreur, 3 avertissements (libellés I, N, O : Q17). Prochain lot attendu : P à S. Le corpus n'entre jamais dans le dépôt, les logs CI ni les artefacts (L9).

## Reprise en local

1. Cloner, se placer sur `develop/riss-neural-mvp-01`, configurer l'identité D011 localement.
2. `cp .env.example .env`, puis `docker compose up -d --build`.
3. Dans le conteneur `php` : `doctrine:migrations:migrate`, `riss:demo:load`, `riss:user:create … -r ROLE_EDITOR`.
4. Interface sur http://localhost:5173.

Sans Docker (conteneur d'assistant) : PHP 8.4 ou plus et PostgreSQL ; Composer peut exiger `--prefer-source` si le proxy bloque les archives GitHub.

## Travaux restants

- Documentation V2.0 manquante (04-ONTOLOGY, 15-HANDOVER, 16-CORPUS-PROVENANCE, 26-CORPUS-COVERAGE, SECURITY.md, CHANGELOG.md).
- Circuit de publication (Q18) : relecture obligatoire avant mise en ligne d'une révision, et droit de publier.
- Production : choix d'un hébergement, HTTPS, sauvegardes de la base, création du premier compte administrateur (relève d'un déploiement, non autorisé à ce stade). La configuration est prête et testée en CI.
- F5 : onglets Événements, Sources, Investigations (aucune donnée de ce type dans le modèle pour l'instant). Fait : onglets Filtres, Domaines, Types ; couleur et regroupement par domaine ; panneaux repliables sur mobile.
- F8 : import des articles, sources et preuves quand le format du corpus les portera.
- F10 : test avec un vrai lecteur d'écran, Lighthouse sur un build de production, mesure du rendu 3D au-delà de 1 000 nœuds.
- Import réel des 11 lots actifs en base : non fait (corpus privé, base locale temporaire uniquement).

## JP (jauge de progression)

| Chantier | Avancement | État |
|---|---|---|
| F0 audit | ██████████ 100 % | CI verte |
| F1 socle | ██████████ 100 % | CI verte |
| F2 modèle | ██████████ 100 % | CI verte |
| F3 API publique | ██████████ 100 % | CI verte |
| F4 encyclopédie et rédaction | █████████░ 94 % | relations et chapitre pilote faits ; reste Q18 |
| F5 RISS NEURAL | █████████░ 92 % | reste onglets Événements, Sources, Investigations |
| F6 navigation | █████████░ 90 % | — |
| F7 liens et QR | ██████████ 100 % | CI verte |
| F8 import et export | █████████░ 94 % | V2.0, versions et export faits ; reste articles et sources |
| F9 sécurité | █████████░ 88 % | CSP de production testée ; reste revue externe, HTTPS réel |
| F10 performance et accessibilité | █████████░ 86 % | mesure API faite ; reste rendu 3D, lecteur d'écran, Lighthouse |
| F11 passation | ██████████ 100 % | ce document |

## JPGLOB (jauge globale)

Critères d'acceptation MVP01 : 45 sur 45 vérifiés en local (CA34 tient au chapitre Markdown pilote ; le format d'édition définitif relève du MVP02). Jauge MVP01 estimée à environ 90 % : il reste la documentation V2.0, `/r/`, les méthodologies, les décisions Q17, Q18, Q20 et Q23, puis l'hébergement. Le reste du périmètre fonctionnel est implémenté et testé ; la production est préparée et contrôlée en CI, non déployée. Le projet global (MVP02 et suivants : EARTH, SOLAR, GALAXY, TIME, EDITIONS, COGNITION) n'est pas commencé.
