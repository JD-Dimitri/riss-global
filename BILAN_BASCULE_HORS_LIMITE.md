# BILAN_BASCULE_HORS_LIMITE — RISS GLOBAL

Mise à jour : 13/12/2026 (Europe/Paris). Référence : prompt V1.3.

| Rubrique | État |
|---|---|
| Projet | RISS GLOBAL : encyclopédie systémique, RISS NEURAL (graphe 3D), RISS EDITIONS |
| Dépôt | https://github.com/JD-Dimitri/riss-global (public) |
| Branche | `develop/riss-neural-mvp-01` (poussée) ; `main` inchangée (`9fcf773`) |
| Dernier commit | voir `git log -1` sur la branche (ce fichier est mis à jour dans le même commit) |
| Environnement de l'assistant | PHP 8.6 (conda-forge) et PostgreSQL 16 temporaires pour les tests locaux ; la CI fait foi (PHP 8.4, PostgreSQL 17) |
| Identité Git | `RISS GLOBAL Dev <dev@riss-global.invalid>` depuis D011 ; les 4 premiers commits sont sous `JD-Dimitri` |
| Fonctionnalités réalisées | F0 audit et gouvernance. F1 socle : Docker Compose (PostgreSQL 17, php-fpm 8.4, nginx, Vite), Symfony 7.4 `/api/v1/health` avec contrôle base et en-têtes de sécurité, React 19 avec accueil à deux entrées et état de l'API. F2 modèle de données : 10 entités Doctrine, 2 migrations (schéma avec contraintes et déclencheurs append-only ; domaines A–AZ et méthodologies), voisinage par CTE récursive bornée. F3 API publique en lecture `/api/v1` : domaines, méthodologies, nœuds (filtres, pagination), relations, graphe global, voisinage et statistiques (taille = degré, expliquée), articles et révisions, recherche plein texte française ; erreurs problem+json ; aucune donnée privée exposée (404) ; contrat OpenAPI 3.1 (`docs/openapi.yaml`) vérifié par test ; jeu de démonstration fictif `riss:demo:load` (22 nœuds DEMO, 24 relations, article pilote marqué démonstration). F5 interface RISS NEURAL (`/neural`, `/neural/:id`) : graphe 3D (3d-force-graph chargé à la demande), fond noir, couleur par statut épistémique, taille = degré, filaments clairs pour les relations à prétention causale, panneau gauche (recherche, filtre par domaine, profondeur du voisinage, légende), fiche du nœud à droite (statuts, domaines, résumé, relations directes avec justification et sources), fiche de lien, vue texte équivalente (accessibilité, absence de WebGL), mise en page mobile empilée. Convertisseur de corpus v2.3 (quatre axes, L1–L9, axes explicites contrôlés, propositions en tableau ou en puces identifiées, pistes INV), schéma JSON v0.2, exemple fictif, contrat d'import. |
| Tests | Backend : PHPUnit 30 tests, 175 assertions (14 d'intégration PostgreSQL, 11 API, 1 contrat OpenAPI, 4 santé) + PHPStan niveau 8, migrations montée/descente/remontée et validation du schéma (local et CI). Frontend : 10 tests Vitest (dont 5 NEURAL sur données fictives), Oxlint, typecheck, build, Prettier (local et CI). Corpus : 23 tests (local et CI). Docker : démarrage, santé API + base, persistance après redémarrage (CI). |
| Résultats CI | CI verte sur `2c081e0` (F3) et `4125a81` (F2) ; runs verts aussi sur `b59df30` et `99f2862`. F5 vérifié aussi dans Chromium headless (WebGL SwiftShader) sur l'API locale avec le jeu de démonstration : rendu 3D, fiche, vue texte, mobile, aucune erreur console. Le résultat du dernier commit est à vérifier dans GitHub Actions. |
| Corpus | Lots 01 à 05 V0.1 (323 entrées) convertis en v0.2 hors dépôt public, dans le dossier projet `riss-global-corpus/` (`lots-01-05.v0.2.json`, rapport `LOTS-01-05-MIGRATION-REPORT.md`) : 0 erreur, 3 avertissements (libellés I, N, O, Q17), 1 038 relations candidates, 1 suspendue, 20 propositions ou pistes du fondateur. Prochain lot attendu : P à S (112). |
| Travaux restants | F4 encyclopédie (lecture puis éditeur avec authentification et rôles) ; F6 à F11 (prompt §17) |
| Blocages | aucun |
| Décisions attendues | Q12 à Q17 (`docs/14-OPEN-QUESTIONS.md`) |
| Prochaine action concrète | F4 : lecteur d'encyclopédie (`/encyclopedia/:id`, révisions) relié à la fiche NEURAL (début de F6) ; ensuite authentification, rôles et éditeur |
| JP | F0 100 % ; F1 100 % ; contrat corpus 100 % ; F2 100 % (CI verte) ; F3 100 % (CI verte) ; F5 MVP 85 % (reste : regroupement visuel par domaine, onglets Événements/Sources/Investigations du panneau gauche, tiroirs mobiles repliables, performances au-delà de 2 000 nœuds) |
| JPGLOB | environ 36 % du MVP01 (F0 à F3 et l'essentiel de F5 ; pas encore d'encyclopédie, d'édition, d'import en base ni de QR) |
