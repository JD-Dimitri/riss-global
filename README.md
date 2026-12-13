# RISS GLOBAL

**Français** · [English](#english)

Refonte intégrale du système sociétal : encyclopédie systémique, scientifique et critique de la société humaine (RISS ENCYCLOPEDIA), reliée à une visualisation interactive en 3D de ses interdépendances (RISS NEURAL), et préparant une édition imprimée (RISS EDITIONS).

Statut : MVP01 en développement sur la branche `develop/riss-neural-mvp-01`. Aucun contenu publié, aucun déploiement.

## Démarrage local

Prérequis : Docker et Docker Compose.

```bash
cp .env.example .env   # puis remplacer APP_SECRET et POSTGRES_PASSWORD
docker compose up -d --build
```

- API : http://localhost:8000/api/v1/health
- Interface : http://localhost:5173

## Structure

| Dossier | Contenu |
|---|---|
| `backend/` | PHP 8.4, Symfony 7.4 LTS, Doctrine, API REST `/api/v1` |
| `frontend/` | React, TypeScript strict, Vite, Tailwind, TanStack Query, Zustand |
| `infrastructure/` | Images Docker et configuration nginx |
| `docs/` | Architecture, décisions, questions ouvertes, contrat d'import |
| `scripts/corpus/`, `tests/corpus/` | Convertisseur des lots de corpus et ses tests (données fictives) |
| `data/schemas/` | Schéma JSON d'import et exemple fictif |

## Tests

```bash
cd backend && vendor/bin/phpunit && vendor/bin/phpstan analyse
cd frontend && npm test && npm run lint && npm run typecheck
pip install -r tests/corpus/requirements.txt && python3 -I -m unittest discover -s tests/corpus
```

Le corpus scientifique n'est pas publié dans ce dépôt. Règles de contribution : `AGENTS.md`. Passation : `BILAN_BASCULE_HORS_LIMITE.md`. Aucune licence pour le moment : tous droits réservés.

---

## English

Complete redesign of the societal system: a systemic, scientific and critical encyclopedia of human society (RISS ENCYCLOPEDIA), linked to an interactive 3D visualization of its interdependencies (RISS NEURAL), and preparing a printed edition (RISS EDITIONS).

Status: MVP01 under development on branch `develop/riss-neural-mvp-01`. No published content, no deployment.

### Local setup

Requirements: Docker and Docker Compose.

```bash
cp .env.example .env   # then replace APP_SECRET and POSTGRES_PASSWORD
docker compose up -d --build
```

- API: http://localhost:8000/api/v1/health
- Interface: http://localhost:5173

### Layout

`backend/` (PHP 8.4, Symfony 7.4 LTS, Doctrine, REST API), `frontend/` (React, strict TypeScript, Vite, Tailwind), `infrastructure/` (Docker, nginx), `docs/` (architecture, decisions, import contract, in French), `scripts/corpus/` and `tests/corpus/` (corpus converter, fictional test data), `data/schemas/` (import JSON Schema and fictional example).

The scientific corpus is not published in this repository. Contribution rules: `AGENTS.md`. No license yet: all rights reserved.
