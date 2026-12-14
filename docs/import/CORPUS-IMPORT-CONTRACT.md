# Contrat d'import du corpus — v0.3 (convertisseur 2.4)

Destinataire : chantier scientifique (rédaction des lots) et chantier technique (import F8).
Références : prompt V1.3 §15, §22, §23 ; décisions Q05 et L1–L9.

## 1. Chaîne

```
LOT Markdown privé ──► scripts/corpus/parse_lot_md.py ──► JSON v0.2 privé ──► (F8) import dry-run ──► base
```

- Schéma : `data/schemas/corpus-lot.v0.2.schema.json` (JSON Schema 2020-12).
- Exemple minimal valide, entièrement fictif : `data/schemas/examples/corpus-lot.example.json`.
- Décisions de réconciliation et suspensions : `data/schemas/corpus-reconciliation.v1.json` (identifiants seulement).
- Commande : `python3 -I scripts/corpus/parse_lot_md.py --out SORTIE.json LOT01.md LOT02.md …`
  Charger plusieurs lots ensemble résout les renvois inter-lots. Code retour 1 si erreur bloquante.

## 2. Format Markdown attendu (rétrocompatible LOT 01 / LOT 02)

```
# RISS CORPUS … — LOT NN
Version VX.Y — …
## Domaine B — Logement et conditions d’existence
### RISS-B001 — Intitulé
- Provenance : HIST,FOND.
- Définition de travail : …
- Investigations : …
- Relations candidates : B002,AB,AP.
- Statut : inventorié, à documenter et à relire.
## Propositions fondatrices à préserver séparément
- …
```

Champs obligatoires : Provenance, Définition de travail, Relations candidates, Statut. Un champ inconnu est conservé dans le brut et signalé.

Champs facultatifs à partir du LOT 03 : `- Origine :`, `- Restitution :`, `- Validation :`, `- Statut épistémique :`. Ils sont conservés dans `declaredAxes` et contrôlés : une origine ou une restitution différente de celle déduite de « Provenance » est une erreur ; une validation autre que DRAFT et un statut FE sont refusés (aucune promotion à la conversion).

Propositions : en puces (`- …`), en puces identifiées (`- PL-LOT04-01 : texte. Liens L005,L026.` ou `- PL-LOT05-01 — texte…`, restitution propre à la puce si indiquée ; dans une section qui contient des puces identifiées, une puce sans identifiant est conservée dans `sectionNotes` sans devenir un nœud ; un identifiant `INV-…` crée une piste d'investigation, statut INV) ou en tableau `| PL-… | proposition | rattachements | audit |`. Dans le tableau, l'identifiant de travail est conservé, les rattachements sont répartis entre `relatedEntries` et `relatedDomains`, et la restitution indiquée dans la phrase d'introduction de la section (« restitution REC ») est appliquée.

## 3. Les quatre axes (indépendants)

| Axe | Champ | Valeurs | Règle de conversion |
|---|---|---|---|
| Origine intellectuelle | `provenance.origin` | ORI, IA, COLLABORATIVE, SOURCE, UNKNOWN | FOND → ORI (alias, consigné dans `originAliasesApplied`). FOND + IA → COLLABORATIVE. Aucun code → UNKNOWN. |
| Restitution historique | `provenance.restitution` | HIST, REC, NEW, UNKNOWN | HIST = intitulé retrouvé, pas vérité scientifique. REC = reconstruction, pas erreur démontrée. |
| Validation | `validationStatus` | DRAFT, PROPOSED, UNDER_REVIEW, VALIDATED, REJECTED, ARCHIVED | Toujours DRAFT à la conversion. REC → DRAFT obligatoire (L6, contrôlé par le schéma). Jamais VALIDATED déduit de HIST ou ORI. |
| Statut épistémique | `epistemicStatus` | FE, FR, HYP, CTR, INV, PL, INC, REF | Statut brut « inventorié, à documenter et à relire » → INV. Statut inconnu → INC + avertissement. Jamais FE déduit. |

`VAL` est une trace de décision : conservé dans `provenance.decisionTrace`, il ne renseigne aucun axe. La valeur brute (`provenance.raw`, `rawCodes`) est toujours conservée.

## 4. Identifiants

- Identifiant de travail stable : `RISS-<domaine><numéro>` (L4). Jamais réattribué.
- UUID technique déterministe (UUID v5 sur l'identifiant de travail) : la même entrée donne toujours le même UUID, ce qui rend l'import idempotent.
- Les entrées REC ne reçoivent ni lien public ni QR (`publicLinkAllowed=false`, `qrAllowed=false`). En v0.2, aucune entrée n'en reçoit.
- Collisions (ex. C008/X008, L5) : signalées dans `reconciliation` avec `CANDIDATE_NOT_MERGED` et des `aliases` ; aucune fusion automatique, aucune suppression de trace. Distinguer ensuite doublon, spécialisation et simple relation thématique.
- Identifiant dupliqué dans les lots chargés : erreur bloquante.

## 5. Relations

- Toutes les relations candidates sont `RELATED_TO`, direction `UNSPECIFIED`, `epistemicStatus=HYP`, sans causalité.
- Correspondance explicite : `converterStatus=CANDIDATE` → `validationStatus=DRAFT` (aucune promotion automatique).
- `targetKind` : `entry` (ex. `RISS-A002`) ou `domain` (ex. `AB`). Domaines AO–AZ : `targetDomainStatus=PROPOSED_NOT_VALIDATED`.
- `resolution` : RESOLVED, PENDING_OTHER_LOT (renvoi vers un lot non chargé, conservé en attente), UNRESOLVED (erreur).
- Suspension (L7, B008 → W) : `active=false` + `suspension.decision` et `suspension.reason`. La relation reste dans le fichier.

## 6. Propositions fondatrices (L8)

Chaque puce de la section « Propositions fondatrices » devient un nœud `proposition` distinct : origine ORI, `epistemicStatus=PL`, `validationStatus=DRAFT`, `formulation=PARAPHRASE` (les lots ne sont pas des citations verbatim), revues obligatoires SCIENTIFIC, ETHICAL, LEGAL. Pour les propositions en puces, les liens sont établis manuellement (`relatedEntriesStatus=TO_LINK_MANUALLY`) : le convertisseur ne les devine pas. Pour les tableaux, les rattachements fournis sont repris tels quels (`CANDIDATE`).

## 7. Confidentialité (L9)

- Les lots Markdown, les JSON réels, les exports et sauvegardes restent hors du dépôt public : `data/imports/` et `data/exports/` sont ignorés par Git, et un test vérifie qu'aucun fichier de corpus n'est suivi.
- Seuls le code, le schéma, cette documentation et des fixtures fictives sont synchronisés.
- Le JSON porte `confidentiality=PRIVATE_NOT_FOR_PUBLIC_REPOSITORY`.

## 8. Rapport de validation

`stats` (comptes par domaine, restitution, origine, relations suspendues ou en attente, propositions) et `issues` (error, warning, info). `contentHash` change si et seulement si le contenu converti change.

## 9. Import en base (F8)

Commande : `php bin/console riss:corpus:import <fichier.json>` (à blanc par défaut), puis `--apply` pour écrire. `-v` liste les avertissements et les relations écartées.

- Le fichier reste hors du dépôt : on passe son chemin, il n'est jamais copié dans le projet.
- Refus du fichier si le schéma n'est pas `riss.corpus.lot` 0.2.0 ou 0.3.0, si le marqueur de confidentialité manque, si `contentHash` est invalide, ou si un élément est en statut non DRAFT ou en FE (aucune promotion à l'import).
- Tous les nœuds importés sont `DRAFT` et `PRIVATE` : l'API publique ne les montre pas. La publication est un acte éditorial séparé.
- Les quatre axes sont repris tels quels ; la provenance brute, le statut brut et le texte source sont conservés dans `provenance_raw` (non exposé par l'API).
- Les propositions (PL) et les pistes (INV) deviennent des nœuds `proposition` ou `investigation` ; leurs rattachements deviennent des relations `RELATED_TO` en hypothèse, jamais causales.
- Les alias de collision (L5) sont créés sans fusion ; les relations suspendues (L7) gardent leur décision et leur raison.
- Les relations vers un domaine sont stockées dirigées (contrainte du modèle) ; leur direction d'origine reste UNSPECIFIED dans le fichier source.
- Idempotence : un fichier déjà appliqué (même `contentHash`) n'est pas rejoué ; un nœud existant n'est pas modifié ; une relation identique (source, cible, type) n'est pas dupliquée.
- Une seule version active par lot (référentiel V2.0) : la version active d'un lot est celle du dernier import appliqué. Un fichier qui porte une autre version d'un lot déjà appliqué est refusé, sauf option explicite `--replace-version`. Aucune archive n'est importée cumulativement.
- Avec `--replace-version` : les nœuds encore `DRAFT` du lot sont mis à jour (titre, définition, pistes, provenance brute, l'ancienne provenance étant gardée sous `previous`) ; les nœuds relus ou validés (non DRAFT) sont protégés et listés ; les identifiants absents de la nouvelle version sont signalés, jamais supprimés. Le rapport donne `versionReplacements`, `nodesUpdated`, `nodesProtected` et `nodesAbsentFromNewVersion`. À lancer d'abord à blanc.
- Le mode à blanc exécute l'import dans une transaction annulée ; seul le rapport est conservé (`import_batch`, mode DRY_RUN). Chaque import appliqué est journalisé (`audit_log`).

Vérification locale (13/12/2026) sur les lots 01 à 05 (fichier privé) : 323 nœuds, 20 propositions ou pistes, 1 alias, 1 069 relations (dont 1 suspendue), 0 relation écartée ; second passage refusé comme déjà appliqué ; l'API publique est restée limitée au jeu de démonstration.

## 10. Schéma 0.3.0 (convertisseur 2.4, lots V0.2 à V0.4)

Fichier : `data/schemas/corpus-lot.v0.3.schema.json`. Rétrocompatible avec les fichiers 0.2.0, que l'import accepte toujours.

- `lots[].lotVersion` : la version du nom de fichier prime sur celle de l'en-tête ; les deux sont gardées (`fileVersion`, `headerVersion`) et un écart produit un avertissement.
- `lots[].labelInLot` peut être nul (en-tête de domaine sans libellé).
- `nodes[].extensions` : champs d'extension des lots V0.2+ (`label`, `keys` canoniques, `text`, `line`), conservés tels quels dans `provenance_raw`.
- `nodes[].fieldNotes` : notes jointes aux axes composites (« épistémique INV. note », axes annotés `X (note)`, notes de statut après `;`).
- Un même `lotId` présent deux fois dans un même lot de fichiers est une erreur : une seule version active par lot.
- Fixture fictive : `tests/corpus/fixtures/LOT_FICTIF_04_V0.4.md` (LOT 94).

## 11. Export (CA29)

Schéma `riss.corpus.export` 0.1.0 : `domains`, `nodes` (axes séparés, alias), `relations`, `stats`.

- Portée publique (par défaut) : `GET /api/v1/editor/export` (ROLE_EDITOR) ou `php bin/console riss:corpus:export <fichier>`. Seuls les nœuds `PUBLIC` et les relations actives entre éléments publics ; ni provenance brute, ni lot source, ni pistes.
- Portée privée : uniquement en console, `--include-private`. Ajoute les DRAFT, `lotId`, `investigations`, `provenanceRaw`, les relations suspendues avec leur décision, et le marqueur `confidentiality`. La commande refuse d'écrire dans le dépôt Git (L9), n'écrase rien sans `--force` et crée le fichier en mode 0600. Le corpus privé ne passe jamais par le réseau.

## 12. Évolutions prévues

Le format v0.2 couvre `nodes`, `proposals` et `relations`. En F2 et F8, il sera étendu aux autres clés du prompt §15 (articles, claims, sources, evidence, principles, methodologies) sans casser la compatibilité.
