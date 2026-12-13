# RISS GLOBAL

Refonte intégrale du système sociétal : encyclopédie systémique, scientifique et critique de la société humaine (RISS ENCYCLOPEDIA), reliée à une visualisation interactive en 3D de ses interdépendances (RISS NEURAL) et préparant une édition imprimée (RISS EDITIONS).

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
| `docs/` | Architecture, décisions, questions ouvertes, audits |
| `scripts/`, `tests/` | Outils de corpus et leurs tests |

## Tests

```bash
cd backend && vendor/bin/phpunit && vendor/bin/phpstan analyse
cd frontend && npm test && npm run lint && npm run typecheck
python3 -I -m unittest discover -s tests/corpus
```

Règles de contribution : voir `AGENTS.md`. Passation : `BILAN_BASCULE_HORS_LIMITE.md`.

Aucune licence n'est encore choisie : tous droits réservés jusqu'à décision du fondateur.
