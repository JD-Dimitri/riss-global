# BILAN_BASCULE_HORS_LIMITE — RISS GLOBAL

Mise à jour : 13/12/2026 (Europe/Paris)

| Rubrique | État |
|---|---|
| Projet | RISS GLOBAL — encyclopédie systémique + RISS NEURAL (graphe 3D) + RISS EDITIONS |
| Dépôt | https://github.com/JD-Dimitri/riss-global (public) |
| Branche | `develop/riss-neural-mvp-01` (poussée) ; `main` inchangée |
| Dernier commit distant | `b55511f` F0 (branche de travail) ; `9fcf773` sur `main` |
| État Git | propre après commit F0 ; autorisation permanente de commit/push sur la branche de travail (D007) |
| Fonctionnalités réalisées | F0 audit documentaire ; convertisseur de lots de corpus Markdown → JSON (lot 01 converti : 35 entrées, 125 relations candidates, 0 erreur) |
| Tests exécutés | `python3 -I -m unittest discover -s tests/corpus` : 5/5 OK (13/12/2026) |
| Résultats CI | workflow `CI` : run 49094795572 sur `b55511f` = succès |
| Travaux restants | F1 à F11 du MVP01 (prompt §17) |
| Corpus | Lot 01 V0.1 et son audit hors dépôt public (dossier projet riss-global-corpus/) ; écarts L1–L6 à trancher |
| Blocages | documents sources V1.0/D001 absents (Q05) ; écarts corpus L1–L6 |
| Décisions attendues | voir `docs/14-OPEN-QUESTIONS.md` Q01–Q08 |
| Prochaine action concrète | F1 (Docker, PostgreSQL, Symfony, React, CI) selon `docs/05-ARCHITECTURE.md` |
| JP (F0) | 100 % — synchronisé, CI verte |
| JPGLOB | 2 % — spécifications et audit seulement |
