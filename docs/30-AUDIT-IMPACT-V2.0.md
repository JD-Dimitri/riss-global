# Audit d'impact — PROMPT GLOBAL V2.0 face au MVP01

Date : 13/12/2026 (Europe/Paris). Branche : `develop/riss-neural-mvp-01`. HEAD audité : `efc89a7` (après `1a0ebbb`, dernier commit de ChatGPT). CI : verte sur `efc89a7`.

Ce document est public. Il ne contient aucun extrait du corpus, des registres ni du prompt privé (L9) : uniquement des constats techniques, des décomptes et des identifiants de décisions. Les documents sources sont conservés hors du dépôt.

## 1. Périmètre et méthode

- **Référentiel** : PROMPT GLOBAL V2.0. Il remplace V1.3, intègre Q01–Q08 et L1–L9, et ajoute les familles de décisions HIST-01–12, RKC-01–10, SRC-01–12, CONV-01–14, PRUC-01–15, INB-DEC-01–16 et ONT-DEC-01–14.
- **Contrôle d'intégrité** : 46 des 63 fichiers du manifeste SHA256 ont été reçus et sont conformes. Les 17 suivants n'ont pas été reçus et n'ont donc pas été lus :
  - registre maître V0.2 ;
  - registre des décisions ONTOLOGY ;
  - audit global PHASE 02 V0.2 ;
  - préaudit ;
  - plan de validation ;
  - registres B05, B06 et B07 ;
  - dossier RESR ;
  - prompts V1.4 à V1.9 ;
  - lots 08 V0.1 et V0.2, lot 09 V0.1.
- **Corpus actif** : les 11 lots ont été lus structurellement (titres, champs, décomptes) puis passés au convertisseur actuel (v2.3.0) dans un dossier temporaire privé, en mode aperçu. Rien n'a été importé en base et rien n'a été commité.
  - Les registres d'arbitrage ont été lus pour leur structure et leurs bilans (18 groupes, 183 paires).
  - INBOX a été lue pour sa structure (50 identifiants uniques).
  - Le contenu scientifique de chaque entrée n'a pas été audité : ce rôle revient au chantier scientifique.
- **Code** : comparé à l'état réel de la branche (entités, énumérations, routes, commandes, tests, CI, documentation).

## 2. Constats sur le corpus actif (aperçu, sans import)

| Contrôle | Résultat |
|---|---|
| Entrées `### RISS-` | 1 050 (35 + 72 + 80 + 48 + 88 + 112 + 140 + 120 + 130 + 100 + 125), conforme au total annoncé |
| Identifiants uniques | 1 050 sur 1 050, aucun doublon |
| Restitution déclarée | 60 HIST, 990 REC |
| Origine déclarée | 46 ORI, 779 IA, 225 inconnue après conversion |
| Relations candidates extraites | 3 219, dont 1 suspendue (L7) |
| Propositions détectées | 24 |
| Erreurs bloquantes du convertisseur | 642 |
| Avertissements | 7 660, dont 7 425 « champ inconnu » |

Les erreurs ne viennent pas du contenu scientifique. Elles viennent de l'écart entre le format des lots V0.2 à V0.4 et le contrat d'import V0.2 :

1. **Titres de section sans libellé.** Les lots 10 et 11 titrent leurs sections `## Domaine AH`, sans « — libellé ». Les 225 entrées AH à AN sont alors signalées « hors de sa section de domaine ».
2. **Quatre axes regroupés sur une ligne.** À partir du lot 07, la ligne Provenance contient aussi validation et statut épistémique (`REC,IA ; validation DRAFT ; épistémique INV`). Ces 355 codes sont lus comme inconnus.
3. **Axes explicites en double.** Les lots 01 à 06 déclarent les quatre axes en champs séparés, avec des annotations (« attribution de travail issue de V0.1 »). Le convertisseur les compare à l'axe déduit de la provenance et signale 192 désaccords, qui sont en réalité des écarts de forme.
4. **Nouveaux champs V1.4–V2.0 non normalisés.** HISTORY, PRIH, PNRE/RPNR, DRS, PUAL, RESR/FUIE, RKC, CONVERGENCE, PRUC/RUC/GCS, MCE, RRS, ACV, PRM/AVE/ISBHF : plus de 30 variantes d'intitulé pour une dizaine de notions (par exemple `PNRE / RPNR`, `PNRE/RPNR/DRS`, `PNRE / DRS`). Le texte est conservé dans le brut, mais il n'est pas structuré.
5. **Statuts bruts sans correspondance** : 225 cas. Le convertisseur applique alors INC/DRAFT par prudence.
6. **Libellés de domaine qui diffèrent des libellés validés** pour I, N, O, Q, S, W, AD, AE et AF. C'est une extension de Q17.
7. **Numéro de version** : l'en-tête interne de plusieurs fichiers ne correspond pas au nom du fichier (par exemple LOT 01 V0.4 porte « Version V0.2 »). C'est à clarifier pour la traçabilité.

## 3. Écarts entre V2.0 et l'existant

### A. Fonctionnalités déjà opérationnelles (implémentées, testées en CI, non déployées)

- **Socle** : Docker Compose, Symfony 7.4, PHP 8.4, PostgreSQL 17, React 19, TypeScript strict, Vite, Tailwind, CI à 5 jobs. La configuration de production est préparée mais non déployée.
- **Modèle** : quatre axes L3 indépendants, alias FOND vers ORI, REC en DRAFT et privé (L6), identifiants métier immuables avec table d'alias, révisions en ajout seul, relations typées avec direction, justification, sources et `targetKind`.
- **Types** : 20 types de nœuds et 20 types de relations du §8.
- **API publique** : `/api/v1` en lecture (domaines, méthodologies, nœuds, relations, graphe, voisinage, statistiques, recherche, articles, révisions), OpenAPI, problem+json. Les brouillons privés n'y apparaissent pas.
- **Encyclopédie** : lecture par sections, révisions, éditeur réservé aux comptes (session HttpOnly, CSRF, limitation des tentatives).
- **NEURAL** : graphe 3D WebGL, couleur par statut ou par domaine, taille selon le degré (expliquée), recherche, filtres, voisinage à profondeur réglable, sélection de nœud et de lien, étiquettes sans chevauchement, alternative texte accessible, version mobile.
- **Liens et QR** : liens permanents `/n/:id` et `/a/:id` (alias résolus), QR SVG local, jamais de QR pour REC.
- **Import** : `riss:corpus:import` à blanc par défaut, transactionnel, idempotent, tout en DRAFT et PRIVATE, journal d'audit.
- **Accessibilité** : 0 violation axe-core sur les pages principales.

### B. Partiellement réalisées

| Exigence V2.0 | État | Écart |
|---|---|---|
| §8 dates d'événement | 3 dates `DateTimeImmutable` sur le nœud | Ne peut pas représenter des dates anciennes, avant notre ère, approximatives ou des intervalles (§24.5) |
| §16 rôles | EDITOR, REVIEWER, ADMIN | V2.0 : READER, CONTRIBUTOR, EDITOR, SCIENTIFIC_REVIEWER, PUBLISHER, ADMIN ; lié à Q18 |
| §6 éditeur | Sections typées, aperçu, conflits de révision | Pas d'autosave, de comparaison, de restauration, de publication/dépublication, de validation scientifique distincte ; éditeur non Tiptap |
| §10 liens permanents | `/n/` et `/a/` | V2.0 cite `/r/{permanentId}` et `/edition/...` ; QR éditoriaux interdits avant domaine, DNS et HTTPS |
| §15 import | Contrat V0.2, convertisseur 2.3 | Formats V0.2–V0.4 non couverts (voir §2) ; pas d'aperçu des différences entre versions d'un lot |
| §15 sources | Entité Source rattachée aux relations | Claim, Evidence et Citation absents |
| §9 NEURAL | Fonctions principales | Sélection multiple, comparaison, réglages de forces et d'opacité exposés, communautés |
| §14 performance | Mesures sur la démo | Benchmarks synthétiques 100/1 000/5 000/10 000 nœuds non réalisés |

### C. Manquantes pour le MVP01 (critères §18)

- **CA29 export** : aucun export (JSON ou Markdown) n'est implémenté.
- **CA34 document éditorial pilote** : non réalisé.
- **Tests de bout en bout Playwright en CI** : les vérifications Chromium sont faites localement, pas en CI.
- **Documentation** : V2.0 liste 27 documents `docs/00` à `docs/26`. Dix existent sous d'autres numéros (05, 06, 09, 10, 13, 14, import, openapi, F0, et le présent audit). Manquent entre autres 00-GENESIS, 04-ONTOLOGY, 07-API, 08-RISS-NEURAL, 11-TESTING, 12-ROADMAP, 15-HANDOVER, 16-CORPUS-PROVENANCE et 26-CORPUS-COVERAGE. SECURITY.md et CHANGELOG.md manquent à la racine.
- **Captures desktop/mobile et guide utilisateur** : partiels.

### D. Adaptations nécessaires au MVP01, sans refonte et sans migration destructive

1. **Convertisseur v2.4 rétrocompatible** pour les lots V0.2–V0.4 :
   - accepter les titres de section sans libellé ;
   - décomposer la ligne Provenance composite ;
   - lire les axes explicites et leurs annotations ;
   - normaliser les nouveaux champs dans un bloc `extensions` versionné (HISTORY, PRIH, PNRE, DRS, PUAL, RESR, RKC, CONVERGENCE, PRUC), en conservant toujours le brut ;
   - lire la version depuis le nom du fichier et la comparer à l'en-tête.

   Il faut des tests sur des fixtures fictives qui reproduisent chaque variante. C'est la seule adaptation nécessaire pour importer les 1 050 entrées.
2. **Schéma JSON V0.3** : `extensions` facultatif, `lotVersion`, et une règle « une seule version active par lot » pour éviter l'import cumulatif des archives.
3. **Import par version de lot** : refuser un lot dont une autre version est déjà appliquée, ou proposer un remplacement transactionnel avec aperçu des différences (§25.3). Sans cela, importer V0.4 par-dessus V0.1 ignorerait les entrées existantes sans les mettre à jour.
4. **Points d'extension temporels** : ajouter des champs de date bruts et de précision à côté des dates actuelles. C'est une migration additive, à décider (voir F4).
5. **Export JSON** (CA29) aligné sur le schéma d'import.
6. **Documentation** : 04-ONTOLOGY, 12-ROADMAP, 15-HANDOVER, 16-CORPUS-PROVENANCE et 26-CORPUS-COVERAGE en version publique, sans contenu de corpus.

### E. Relevant des MVP suivants (aucune implémentation maintenant)

| Module ou instrument | MVP visé par V2.0 | Préparation possible en MVP01 |
|---|---|---|
| EDITIONS (collections, volumes, snapshots, PDF/EPUB) | MVP02 | Aucune |
| HISTORY / TIME, G(t), RPNR, PNRE, DRS, PRIH | MVP03 (TIME), MVP04 (PRIH, RPNR), MVP07 (DRS) | Champs temporels additifs (D4) |
| KNOWLEDGE CITY (RKC) | MVP03 | Identifiants canoniques partagés : déjà le cas |
| EARTH, SOLAR, GALAXY | MVP03 | Aucune |
| SOURCES (SRC, collecte) et RESR, FUIE | MVP03/04/08 | Entité Source existante |
| CONVERGENCE (MCE, RRS, indices) | MVP03/04 | Aucune |
| CONTRIBUTIONS (PRUC, RUC, GCS) | Après audit des contrats | Aucune |
| INBOX, ACCIDENTOLOGY, PREVENTION (P0–P5) | Après audit des contrats | Aucune |
| ONTOLOGY : relations EQUIVALENT_TO, IS_A, CONTRIBUTES_TO, PROJECTED_IN, SUPERSEDES ; distinction référence historique / connaissance canonique (KN) ; contrôle des cycles IS_A | Après PHASE 02.2 et accord | La table d'alias et `CANDIDATE_NOT_MERGED` empêchent déjà toute fusion implicite |
| COGNITION (PACA, IAC, GCP) | MVP05 | Aucune |
| LEGIS (PUAL) / SIMULATION / OBSERVATORY | MVP06 / 07 / 08 | Aucune |

Les instruments (RBH, OIP, ISBHF, PRM, AVE, TCC, TCS, PUAL, FUIE…) sont déjà décrits comme des méthodologies. L'entité Methodology peut les enregistrer avec leur statut, sans les présenter comme validés.

### F. Décisions qui demandent l'arbitrage du fondateur

| ID | Question | Recommandation technique |
|---|---|---|
| Q17 (étendue) | Libellés de domaine des lots qui diffèrent des libellés validés : I, N, O, Q, S, W, AD, AE, AF | Garder les libellés validés du §5 et conserver ceux des lots comme alias de libellé |
| Q18 | Circuit de publication et rôles (§16 cite six rôles) | Adopter les six rôles de V2.0 ; publication par PUBLISHER après relecture SCIENTIFIC_REVIEWER |
| Q19 | Lancer le convertisseur v2.4 et le schéma V0.3 (D1 à D3) ? | Oui : ajout seul, rétrocompatible, sans import réel tant que vous ne le décidez pas |
| Q20 | Ajouter des champs de date bruts, de précision et d'intervalle (migration additive) dès le MVP01 ? | Oui, en ajout seul, pour éviter une migration lourde au MVP03 |
| Q21 | Importer les 1 050 entrées en base locale privée (DRAFT, PRIVATE), pour mesurer la performance du graphe réel ? | Oui en local seulement, jamais publié ni déployé |
| Q22 | Les catalogues de relations V2.0 §8 et ONTOLOGY §30.2 se recoupent (PART_OF, RELATED_TO, PREVENTS, CAUSES, DERIVED_FROM, CONTRADICTS, DOCUMENTED_BY). Faut-il un seul catalogue ou un espace de noms ontologique distinct ? | Un seul catalogue, avec les 5 types nouveaux ajoutés plus tard, au statut candidat |
| Q23 | Recevoir les 18 fichiers manquants, 9 actifs et 9 archives, recompte du 13/12 (registre maître, décisions ONTOLOGY, audits, B05–B07, RESR, V1.4–V1.9) | Nécessaire avant tout travail ONTOLOGY |
| Q24 | Harmoniser les en-têtes de version des lots avec le nom des fichiers | À faire par le chantier scientifique |

## 4. Incompatibilités signalées avant toute modification structurelle

- Importer les lots actuels avec le convertisseur 2.3 produit 642 erreurs bloquantes. Aucune modification n'est faite tant que Q19 n'est pas tranchée.
- Le modèle de dates actuel ne permet pas TIME/HISTORY. L'adaptation proposée (Q20) est additive.
- Les rôles actuels ne correspondent pas à V2.0 §16 (Q18).
- L'import actuel ne remplace pas une version de lot par une autre : il saute les entrées existantes, il n'y a donc ni écrasement ni mise à jour. Le remplacement par version (D3) est à construire avant tout import des versions V0.4.

## 5. Ce qui n'a pas été fait

Aucun import réel, aucune modification du modèle, aucune migration, aucun déploiement, aucune fusion dans `main`. Le contenu scientifique des 1 050 entrées et des 201 dossiers d'arbitrage n'a été ni validé ni corrigé.
