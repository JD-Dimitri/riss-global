# 12 — Feuille de route et registre d'avancement

Référentiel : PROMPT GLOBAL V2.0 (privé). Écarts : `30-AUDIT-IMPACT-V2.0.md`. Mise à jour : 13/12/2026.

**Règles de calcul.**
- L'avancement d'un MVP est la part de ses critères d'acceptation vérifiés : un test qui passe en CI, ou une vérification documentée avec sa preuve.
- Un critère partiellement satisfait compte pour 0.
- Seul le périmètre du MVP01 est autorisé. Chaque MVP suivant sera soumis au fondateur pour validation de son périmètre avant toute implémentation.

## 1. Vue d'ensemble

| MVP | Contenu | Modules V2.0 rattachés | Dépend de | État |
|---|---|---|---|---|
| MVP01 | ENCYCLOPEDIA + NEURAL CORE | ENCYCLOPEDIA, NEURAL ; points d'extension ONTOLOGY, HISTORY, SOURCES | — | En cours, autorisé |
| MVP02 | EDITORIAL CORE | EDITIONS (collections, volumes, chapitres, snapshots, exports PDF/DOCX/EPUB), collection historique (HIST-10) | MVP01 (articles, révisions, liens, QR) | Non commencé |
| MVP03 | GLOBAL EXPLORER | EARTH, SOLAR, GALAXY, TIME/HISTORY (G(t)), KNOWLEDGE CITY, projections CONVERGENCE, référentiels, MUCS | MVP01 graphe ; modèle temporel (M1-14) | Non commencé |
| MVP04 | RESEARCH | RIRC, SRP, PRIH, TCC, RPNR, SOURCES (collecte, vérification), CONVERGENCE (MCE, RRS, comparaisons), ONTOLOGY (arbitrage outillé), CONTRIBUTIONS (RUC, GCS) | MVP01, MVP03 | Non commencé |
| MVP05 | COGNITION | PACA, IAC, GCP, exercices, restitution sans IA | MVP01 | Non commencé |
| MVP06 | LEGIS | PUAL (y compris historique), lois, propositions, comparaisons | MVP04 | Non commencé |
| MVP07 | SIMULATION | Scénarios, DRS exploratoire, incertitudes, rétroactions | MVP03, MVP06 | Non commencé |
| MVP08 | OBSERVATORY | RESR, FUIE, INBOX, ACCIDENTOLOGY, PREVENTION (P0–P5), TCS, classification et enrichissement contrôlés | MVP04 | Non commencé |
| MVP09 | PUBLICATION | Dossier éditeur, volume pilote, relecture, commercialisation après accord | MVP02 | Non commencé |

Principes transversaux, valables pour tous les MVP :
- une seule base de connaissances et des identifiants canoniques partagés par toutes les vues ;
- les quatre axes L3 ;
- aucune fusion sans réconciliation (L5) ;
- REC privé (L6) ;
- corpus hors dépôt (L9) ;
- distinction REFERENCE / CONCEPT / ASSERTION / EVIDENCE / ARBITRATION (ONTOLOGY) ;
- aucune connaissance codée en dur dans l'interface.

## 2. MVP01 — critères d'acceptation (§18 V2.0)

| CA | Critère | État | Preuve |
|---|---|---|---|
| CA01–03 | Démarrage, backend, persistance | Vérifié | Job CI Docker |
| CA04 | Domaines | Vérifié | KnowledgeApiTest |
| CA05–07 | Créer, modifier, lire un article | Vérifié | EditorApiTest, Editor.test |
| CA08 | Associer un article à un nœud | Vérifié | EditorApiTest |
| CA09 | Créer une relation | Vérifié : API éditeur `POST /api/v1/editor/relations` (DRAFT, COLLABORATIVE, jamais FE, justification des relations causales, pas de doublon) et formulaire dans la fiche du nœud | EditorApiTest, NeuralPage.test |
| CA10 | Refus des orphelins | Vérifié | KnowledgeModelTest, CorpusImporterTest |
| CA11–16 | Vraie 3D, rotation, zoom, sélection de nœud et de lien, compréhension de la relation | Vérifié | Captures Chromium (WebGL logiciel), NeuralPage.test |
| CA17–22 | Graphe → article, article → graphe, recentrage, recherche, filtres, relations indirectes | Vérifié | NeuralPage.test, Encyclopedia.test |
| CA23–25 | Sources, faits et hypothèses distingués, statuts scientifiques | Vérifié | KnowledgeApiTest, NodePanel |
| CA26–28 | Import, refus d'un import invalide, idempotence | Vérifié | CorpusImporterTest |
| CA29 | Export | Vérifié : export JSON `riss.corpus.export` 0.1.0, public par l'API éditeur, privé par la commande hors dépôt | CorpusExporterTest, EditorApiTest |
| CA30–33 | Lien permanent, QR, accès au graphe, stabilité après renommage | Vérifié | KnowledgeApiTest (alias), App.test, QR |
| CA34 | Document éditorial pilote | Vérifié : chapitre Markdown `riss:edition:chapter` (exemple fictif `docs/editions/`) ; formats PDF/DOCX/EPUB au MVP02 | ChapterRendererTest |
| CA35–37 | Historique, autorisations côté serveur, confidentialité | Vérifié | EditorApiTest, test anti-fuite L9 |
| CA38 | Mobile | Vérifié (simulation Pixel 7, pas de vrai téléphone) | Captures |
| CA39 | Tests exécutés | Vérifié | CI 5 jobs |
| CA40 | Performances documentées | Vérifié côté API : mesure synthétique 100 à 10 000 nœuds (rendu 3D non mesuré) | `10-PERFORMANCE-ACCESSIBILITY.md`, BenchGraphCommandTest |
| CA41–45 | Limites, passation, formulations originales, fixtures identifiées, aucun secret | Vérifié | Bilan, convertisseur (texte brut conservé), DEMO-* |

**Avancement MVP01 sur critères** : 45 critères vérifiés sur 45. Ce taux ne couvre pas les travaux hors critères (M1-09 à M1-14), ni les décisions en attente, ni le déploiement.

## 3. MVP01 — registre des fonctionnalités

| ID | Fonctionnalité | Dépend de | Statut | Critères | Tests | Commit | Blocage / prochaine action |
|---|---|---|---|---|---|---|---|
| F0 | Audit, gouvernance | — | Fait | — | — | 0eb300a | — |
| F1 | Socle Docker, Symfony, React, CI | F0 | Fait | CA01–03 | CI | acf1125 | — |
| F2 | Modèle, migrations (4 axes, alias, révisions append-only) | F1 | Fait | CA04, CA10 | KnowledgeModelTest | 4125a81 | — |
| F3 | API publique en lecture, OpenAPI | F2 | Fait | CA17–25 | KnowledgeApiTest, OpenApiContractTest | 2c081e0 | — |
| F4 | Encyclopédie, éditeur, révisions, comptes | F3 | Fait | CA05–08, CA35–36 | EditorApiTest | 8e38b21, 675565f | Q18 : circuit de publication |
| F5 | RISS NEURAL 3D | F3 | Fait | CA11–22 | NeuralPage.test (13) | bb51890 … efc89a7 | Onglets Événements, Sources, Investigations (sans données) |
| F6 | Navigation bidirectionnelle | F4, F5 | Fait | CA17–18 | Encyclopedia.test | 72c80e4 | — |
| F7 | Liens permanents, QR | F3 | Fait | CA30–33 | App.test | 2b595b5 | Route `/r/` à aligner avec V2.0 §10 |
| F8 | Import du corpus | F2 | Fait (format V0.1) | CA26–28 | CorpusImporterTest | 0a02e97 | M1-01 à M1-03 |
| F9 | Sécurité | F4 | Fait (hors revue externe) | CA36–37 | EditorApiTest | 1460f67 | Q18 : rôles |
| F10 | Performance, accessibilité | F5 | Partiel | CA38, CA40 | axe-core local | 411021f | M1-06 |
| F11 | Passation, documentation | — | Fait, maintenu | CA41–42 | — | 9a59a90 | — |
| PROD | Configuration de production préparée | F1 | Fait, non déployée | — | Job CI « Production » | 4d7678f | Hébergement à choisir |
| M1-01 | Convertisseur v2.4 : formats des lots V0.2–V0.4 | F8 | Fait | Lots actifs convertis sans erreur de format | test_parse_lot_md | 6e36f2c | — |
| M1-02 | Schéma JSON V0.3 : `extensions`, `lotVersion` | M1-01 | Fait | Validation du schéma | test_parse_lot_md | 6e36f2c | — |
| M1-03 | Import par version de lot : une version active, remplacement transactionnel avec aperçu | M1-02 | Fait | Pas d'import cumulatif | CorpusImporterTest | 6e36f2c | — |
| M1-04 | Export JSON du corpus et du graphe | F8 | Fait | CA29 | Test d'intégration | 16845e9 | — |
| M1-05 | Création de relation (API éditeur et interface) | F4 | Fait | CA09 | EditorApiTest, NeuralPage.test | 0f7d0d5 | — |
| M1-06 | Benchmarks synthétiques 100 à 10 000 nœuds | F5 | Fait (API ; rendu 3D à mesurer) | CA40 | BenchGraphCommandTest | 9d2194b | — |
| M1-07 | Document éditorial pilote (chapitre « pollution maritime », démo) | F4, F7 | Fait (Markdown) | CA34 | ChapterRendererTest | — | Format retenu au MVP01 : Markdown, réversible ; formats d'édition au MVP02 |
| M1-08 | Tests de bout en bout Playwright en CI | F5 | Fait (version autonome, PC 1440 et Pixel 7, hors ligne) | CA39 renforcé | e2e/standalone.spec.ts, job Frontend | 9b19e4b | — |
| M1-09 | Documentation V2.0 : 04, 07, 08, 11, 15, 16, 26, SECURITY.md, CHANGELOG.md | — | À faire | — | — | — | — |
| M1-10 | Route `/r/{permanentId}` (V2.0 §10) | F7 | À faire | CA30 | App.test | — | — |
| M1-11 | Méthodologies V2.0 au registre (instruments, statut non validé) | F2 | À faire | — | KnowledgeApiTest | — | Libellés publics seulement, sans corpus |
| M1-12 | Rôles V2.0 (READER à ADMIN) | F9 | Décision attendue | — | — | — | Q18 |
| M1-13 | Libellés de domaines divergents | F8 | Décision attendue | — | — | — | Q17, Q17-bis |
| M1-14 | Points d'extension temporels (date brute, précision, intervalle) | F2 | Décision attendue | — | — | — | Q20, migration additive |
| M1-15 | Bouton « Étaler » : vue 3D rangée en boîtes, une par domaine principal (demande du 13/12) | F5 | Fait | Aucune superposition de sphères ni de titres de boîtes | graphFocus.test, NeuralPage.test, capture WebGL PC et mobile | 2e186e9 | — |
| M1-15b | Mode « Étaler » revu (retours du 14/12) : sans cadres en arrière-plan, filaments plus clairs, titres des thèmes seuls avec bouton « i » ouvrant une boîte informative (sphères rattachées, cliquables), grille adaptée au format de l'écran | M1-15 | Fait | Aucun chevauchement de titres ; titres masqués réaffichés en zoomant | graphFocus.test, e2e/standalone.spec.ts (WebGL logiciel, PC et mobile) | ce commit | — |
| M1-16 | Recherche par thème (code ou libellé de domaine, sans accents) | F5 | Fait | Le thème trouvé filtre le graphe | graphFocus.test, NeuralPage.test | 2e186e9 | — |
| M1-17 | Formulaire « Ajouter un item » vers INBOX, un domaine ou un nœud (brouillon privé, rédaction seulement) | F4 | Fait | Verbatim inchangé, origine (jamais IA), date, cible et statut tracés ; jamais public ni exporté | EditorApiTest, NeuralPage.test | ce commit | Accord de Dimitri du 13/12 (INBOX minimale privée) ; tri et identifiant définitif : Q25 |

## 4. MVP02 à MVP09 — esquisse des fonctionnalités (périmètres à valider)

| MVP | Fonctionnalités prévues (IDs provisoires) |
|---|---|
| MVP02 | M2-01 Collections, volumes, chapitres ; M2-02 composition et sommaire ; M2-03 bibliographies CSL ; M2-04 index et glossaire ; M2-05 QR imprimables vectoriels ; M2-06 EditionSnapshot immuable et errata ; M2-07 exports PDF/DOCX/EPUB ; M2-08 chapitre puis volume pilote ; M2-09 états éditoriaux (DRAFT … PUBLISHED) ; M2-10 collection historique |
| MVP03 | M3-01 modèle temporel G(t) ; M3-02 vue TIME (curseur, comparaison, marqueurs RPNR) ; M3-03 EARTH (PostGIS ou équivalent après benchmark) ; M3-04 SOLAR ; M3-05 GALAXY (communautés) ; M3-06 KNOWLEDGE CITY (immeubles, étages, tiroirs, récursion bornée) ; M3-07 référentiels internationaux et MUCS ; M3-08 passerelles CONVERGENCE dans RKC |
| MVP04 | M4-01 Claim, Evidence, Citation ; M4-02 SOURCES (collecte, statuts, droits, TCC) ; M4-03 PRIH et RPNR ; M4-04 CONVERGENCE (MCE, Jaccard expérimental, RRS) ; M4-05 ONTOLOGY : référence ou concept canonique, arbitrages (4 catégories), relations EQUIVALENT_TO, IS_A, etc., contrôle des cycles ; M4-06 RUC et GCS ; M4-07 RIRC et SRP outillés |
| MVP05 | M5-01 graphe cognitif personnel ; M5-02 états d'acquisition ; M5-03 exercices et restitution sans IA ; M5-04 consolidation espacée |
| MVP06 | M6-01 PUAL ; M6-02 registre des lois et propositions ; M6-03 comparaisons juridictionnelles |
| MVP07 | M7-01 scénarios ; M7-02 DRS exploratoire (intervalles, censure) ; M7-03 incertitudes et rétroactions |
| MVP08 | M8-01 RESR et FUIE ; M8-02 INBOX (verbatim immuable, TCS) ; M8-03 ACCIDENTOLOGY ; M8-04 PREVENTION P0–P5 ; M8-05 classification et enrichissement contrôlés |
| MVP09 | M9-01 dossier éditeur ; M9-02 relecture spécialisée ; M9-03 publication après accord |

## 5. Risques

| Risque | Nature | Mesure |
|---|---|---|
| Lecture de scores de similarité lexicale comme des équivalences | Scientifique | Arbitrages toujours candidats ; aucune fusion automatique (L5, ONT-DEC-05) |
| Import cumulatif de plusieurs versions d'un lot | Données | M1-03 |
| Dates historiques incompatibles avec `DateTimeImmutable` | Architecture | M1-14, Q20 |
| Fuite du corpus par les exports, la CI ou les artefacts | Confidentialité | Exports privés par défaut ; test anti-fuite ; aucun artefact CI de données réelles |
| Performance avec plus de 1 000 nœuds sur mobile | Technique | M1-06 ; étiquettes limitées aux voisins au-delà de 60 nœuds |
| Divergence entre agents sur la branche | Coordination | Fetch et rebase avant chaque push ; aucun force push |
