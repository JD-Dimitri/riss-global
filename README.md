# RISS GLOBAL

**Français** · [English](#english)

Refonte intégrale du système sociétal : encyclopédie systémique, scientifique et critique de la société humaine (RISS ENCYCLOPEDIA), reliée à une visualisation interactive en 3D de ses interdépendances (RISS NEURAL), et préparant une édition imprimée (RISS EDITIONS).

Statut : MVP01 en développement sur la branche `develop/riss-neural-mvp-01`. Seul un jeu de démonstration fictif est publiable ; aucun déploiement.

## Démarrage local

Prérequis : Docker et Docker Compose.

```bash
cp .env.example .env   # puis remplacer APP_SECRET et POSTGRES_PASSWORD
docker compose up -d --build
```

- API : http://localhost:8000/api/v1/health (contrat : `docs/openapi.yaml`)
- Interface : http://localhost:5173 (encyclopédie `/encyclopedia`, graphe `/neural`)

Commandes utiles (dans le conteneur `php`) :

```bash
php bin/console doctrine:migrations:migrate          # schéma, domaines A–AZ, méthodologies
php bin/console riss:demo:load                       # jeu de démonstration FICTIF (DEMO-*)
php bin/console riss:user:create adresse@exemple "Nom" -r ROLE_EDITOR   # mot de passe demandé en saisie masquée
php bin/console riss:corpus:import /chemin/hors-depot/lots.json         # à blanc ; ajouter --apply pour écrire
```

Les contenus importés restent privés (DRAFT, PRIVATE). Sécurité : `docs/09-SECURITY.md`. Performances et accessibilité : `docs/10-PERFORMANCE-ACCESSIBILITY.md`.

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

## Production (préparée, non déployée)

`docker-compose.prod.yml` construit une image php-fpm sans outils de développement et une image nginx qui sert le frontend compilé avec une CSP stricte. Aucun hébergement n'est choisi et rien n'est déployé. Pour l'essayer en local, avec des secrets générés et jamais commités :

```bash
printf 'APP_SECRET=%s\nPOSTGRES_PASSWORD=%s\nPUBLIC_BASE_URL=http://127.0.0.1:8080\n' "$(openssl rand -hex 32)" "$(openssl rand -hex 16)" > /tmp/riss-prod.env
docker compose -f docker-compose.prod.yml --env-file /tmp/riss-prod.env up -d --build --wait
docker compose -f docker-compose.prod.yml --env-file /tmp/riss-prod.env exec php php bin/console doctrine:migrations:migrate -n
```

## English

Complete redesign of the societal system: a systemic, scientific and critical encyclopedia of human society (RISS ENCYCLOPEDIA), linked to an interactive 3D visualization of its interdependencies (RISS NEURAL), and preparing a printed edition (RISS EDITIONS).

Status: MVP01 under development on branch `develop/riss-neural-mvp-01`. No published content, no deployment.

### Local setup

Requirements: Docker and Docker Compose.

```bash
cp .env.example .env   # then replace APP_SECRET and POSTGRES_PASSWORD
docker compose up -d --build
```

- API: http://localhost:8000/api/v1/health (contract: `docs/openapi.yaml`)
- Interface: http://localhost:5173 (encyclopedia `/encyclopedia`, graph `/neural`)

Console commands (in the `php` container): `doctrine:migrations:migrate`, `riss:demo:load` (FICTIONAL demo data), `riss:user:create` (password asked interactively), `riss:corpus:import <file>` (dry run; `--apply` to write; imported content stays private).

### Layout

`backend/` (PHP 8.4, Symfony 7.4 LTS, Doctrine, REST API), `frontend/` (React, strict TypeScript, Vite, Tailwind), `infrastructure/` (Docker, nginx), `docs/` (architecture, decisions, import contract, in French), `scripts/corpus/` and `tests/corpus/` (corpus converter, fictional test data), `data/schemas/` (import JSON Schema and fictional example).

The scientific corpus is not published in this repository. Contribution rules: `AGENTS.md`. No license yet: all rights reserved.
