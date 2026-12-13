# 13 — Décisions

| ID | Décision | Statut | Source |
|---|---|---|---|
| D001 | Domaine cible `riss-global.org` (réservation/DNS/HTTPS non confirmés) | VALIDÉ | Prompt V1.1 §1 |
| D002 | Visualisation neuronale 3D = représentation principale (fond noir, filaments cyan, communautés, vraie profondeur WebGL) | VALIDÉ | Prompt §1, §9 ; atlas p.01 |
| D003 | Architecture ENCYCLOPEDIA / NEURAL / EDITIONS, source de vérité unique | VALIDÉ | Prompt §2 |
| D004 | Routes permanentes `/r/{permanentId}`, `/neural/{nodeId}`, `/encyclopedia/{articleId}`, `/edition/...` ; ID jamais réattribué | VALIDÉ | Prompt §10 |
| D005 | Stack : React/TS/Vite + Symfony 7.4 LTS/PHP 8.4 + PostgreSQL, monolithe modulaire, pas de Neo4j sans benchmark | VALIDÉ (versions à vérifier en F1) | Prompt §3 |
| D006 | Branche de travail `develop/riss-neural-mvp-01` | VALIDÉ | Fondateur, 13/12/2026 |
| D007 | Autorisation permanente de commit/push sur `develop/riss-neural-mvp-01` (jamais `main`) | VALIDÉ | Fondateur, 13/12/2026 |
| D008 | Linter frontend : Oxlint (modèle Vite actuel) + Prettier, au lieu d'ESLint, car `typescript-eslint` ne prend pas en charge TypeScript 7 (pairs requis `<6.1.0`, vérifié le 13/12/2026) | PROPOSÉ, à valider | F1 |
| D009 | Symfony 7.4 LTS conservé alors que Symfony 8.2 existe (vérifié sur Packagist le 13/12/2026) : conforme au prompt §3 | VALIDÉ (prompt) | F1 |
| D010 | PHP 8.4 exigé (`composer.json`, image Docker, CI). L'environnement de l'assistant n'a que PHP 8.3 : les tests backend sont exécutés en CI | TECHNIQUE | F1 |
