# 05 — Architecture (préparation F0)

Statut : F1 implémenté (socle) ; le reste est une proposition à vérifier en F2.

## Principe

Monolithe modulaire : un backend Symfony (API REST JSON `/api/v1`, OpenAPI) et un frontend React/TypeScript distinct, une base PostgreSQL, orchestrés par Docker Compose. Une seule source de vérité pour ENCYCLOPEDIA, NEURAL et EDITIONS : le graphe (nœuds + relations) et les articles sont deux vues des mêmes entités.

```
frontend/  React + TS strict + Vite + Tailwind + Router + TanStack Query + Zustand
  src/features/encyclopedia/   lecture, éditeur Tiptap, révisions
  src/features/neural/         3d-force-graph (Three.js/WebGL), panneaux, fiche nœud/lien
  src/features/admin/          import, domaines, sources
backend/   PHP 8.4 + Symfony 7.4 LTS + Doctrine
  src/Domain/{Knowledge,Encyclopedia,Evidence,Methodology,Editorial,Identity}
  src/Api/                     contrôleurs v1, DTO, sérialisation
  src/Import/                  validation JSON versionné, dry-run, idempotence
  migrations/
infrastructure/  docker (php-fpm, nginx, postgres), CI
data/{schemas,fixtures,imports,exports}/
editorial/{templates,schemas,samples}/
docs/  00 à 26
tests/  e2e Playwright
```

## Choix structurants proposés

| Sujet | Proposition | Justification |
|---|---|---|
| Identifiants | UUID technique + `businessId` immuable (ex. `M034`) jamais réattribué | Liens permanents et QR stables (§10) |
| Graphe | Tables `knowledge_node` / `knowledge_relation` dans PostgreSQL ; voisinage par CTE récursive avec profondeur bornée | Pas de Neo4j sans benchmark (§3) |
| Relation | `type`, `direction` (orientée/symétrique), `epistemicStatus`, `validationStatus`, `justification`, `provenance`, sources ; pas de confiance chiffrée arbitraire | Atlas p.03–04, prompt §8 |
| Dates d'événement | `phenomenonDate`, `publicationDate`, `integrationDate` | Atlas p.08 (TIME) préparé dès F2 |
| Géolocalisation | champ facultatif sur le nœud | Atlas p.05 (EARTH) préparé |
| Révisions | `ArticleRevision` append-only, aucune écriture destructive du texte original | §6 |
| Recherche | PostgreSQL full-text (config `french`) + recherche par ID | §3 |
| Auth | sessions serveur (cookie HttpOnly, SameSite), CSRF, rôles READER→ADMIN ; aucun jeton sensible en localStorage | §16 |
| URL publique | `PUBLIC_BASE_URL` en variable d'environnement | §1, domaine non confirmé |

## Ordre F1 proposé

1. Squelette Docker Compose (postgres, php, nginx, node) + `.env.example`.
2. Symfony 7.4 minimal + healthcheck `/api/v1/health` + PHPUnit/PHPStan.
3. Vite React TS minimal + Vitest + ESLint/Prettier.
4. Workflow GitHub Actions : lint + tests backend/frontend + build.
5. En-têtes de sécurité et CORS restrictive dès le départ.

## Navigation (Q03)

Trois classifications distinctes, reliées par des correspondances multiples :
1. domaines historiques A–AN (+ AO–AZ proposés) ;
2. macro-domaines de navigation (nomenclature à valider, Q12) ;
3. volumes éditoriaux (I–XII proposés).

## Planification des vues (Q02)

NEURAL en MVP01 ; EARTH, SOLAR, GALAXY et TIME en MVP03 ; COGNITION en MVP05. L'atlas reste la référence graphique, pas la référence de planification.
