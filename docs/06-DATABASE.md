# 06 — Base de données (F2)

PostgreSQL 17 (CI et Docker). Schéma géré uniquement par les migrations Doctrine (`backend/migrations/`).

## Tables

| Table | Rôle | Règles garanties par la base |
|---|---|---|
| `domain` | Domaines A–AN (VALIDATED) et AO–AZ (PROPOSED), insérés par migration | code unique |
| `knowledge_node` | Nœud du graphe : identifiant métier immuable, type, titre, slug, résumé, quatre axes (origine, restitution, validation, statut épistémique), visibilité, provenance brute JSON, coordonnées facultatives (EARTH), dates de phénomène et de publication + date d'intégration (TIME) | identifiant métier et slug uniques ; colonne `business_id` non modifiable par l'ORM |
| `knowledge_node_domain` | Rattachements multiples nœud ↔ domaine | |
| `node_alias` | Ancien slug, identifiant historique, collision candidate (L5), fusion | (alias, type) unique ; suppression du nœud refusée tant qu'un alias existe |
| `knowledge_relation` | Relation typée (20 types), direction, justification, statut épistémique, validation, origine, suspension (L7) | exactement une cible (nœud **ou** domaine) ; pas de boucle sur soi ; une relation suspendue garde son motif ; un nœud relié ne peut pas être supprimé (refus des orphelins, CA10) |
| `source`, `knowledge_relation_source` | Sources documentaires liées aux relations | |
| `encyclopedia_article` | Article rattaché à un nœud, statuts éditorial et scientifique distincts, visibilité | identifiant métier unique, (slug, langue) unique |
| `article_revision` | Révisions numérotées du contenu structuré | **ajout seul** (déclencheur SQL : UPDATE et DELETE refusés) |
| `methodology` | PUAL, RIRC, SRP, PSR, ACV, OIP, FUIE, TCS (DRAFT, non validés scientifiquement) | code unique |
| `import_batch` | Trace des imports (dry-run ou appliqué), empreinte du contenu pour l'idempotence | |
| `audit_log` | Journal des opérations sensibles | **ajout seul** (déclencheur SQL) |

Identifiants techniques : UUID v7. Aucune confiance chiffrée sur les relations (prompt §8).

## Voisinage

`KnowledgeNodeRepository::neighbourhoodDepths()` : CTE récursive sur les relations actives entre nœuds, dans les deux sens, profondeur plafonnée à 4, gestion des cycles, filtre de visibilité publique, nombre de nœuds limité.

## Tests

`backend/tests/Integration/KnowledgeModelTest.php` (données fictives, chaque test dans une transaction annulée). La CI applique les migrations, les annule entièrement, les réapplique, puis vérifie que le schéma correspond au mapping.

## Prévu ensuite

Index plein texte (français) avec la recherche en F3 ; utilisateurs et rôles en F3/F9 ; Claim, Evidence, Event détaillé, PermanentLink (F7) et entités éditoriales (MVP02).
