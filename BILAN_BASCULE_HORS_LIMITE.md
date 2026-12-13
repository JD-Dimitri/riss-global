# BILAN_BASCULE_HORS_LIMITE — RISS GLOBAL

Mise à jour : 13/12/2026 (Europe/Paris)

| Rubrique | État |
|---|---|
| Projet | RISS GLOBAL — encyclopédie systémique + RISS NEURAL (graphe 3D) + RISS EDITIONS |
| Dépôt | https://github.com/JD-Dimitri/riss-global (public) |
| Branche | `develop/riss-neural-mvp-01` (locale, non poussée) ; distant : `main` seule |
| Dernier commit distant | `9fcf773` Initial commit |
| État Git | fichiers F0 non commités (AGENTS.md, BILAN, docs/F0-AUDIT.md, docs/05-ARCHITECTURE.md, docs/14-OPEN-QUESTIONS.md), scripts/corpus/parse_lot_md.py, tests/corpus/ |
| Fonctionnalités réalisées | F0 audit documentaire ; convertisseur de lots de corpus Markdown → JSON (lot 01 converti : 35 entrées, 125 relations candidates, 0 erreur) |
| Tests exécutés | `python3 -I -m unittest discover -s tests/corpus` : 5/5 OK (13/12/2026) |
| Résultats CI | aucun workflow |
| Travaux restants | F1 à F11 du MVP01 (prompt §17) |
| Corpus | Lot 01 V0.1 et son audit hors dépôt public (dossier projet riss-global-corpus/) ; écarts L1–L6 à trancher |
| Blocages | autorisation commit/push (Q01) ; documents sources V1.0/D001/corpus absents (Q05) |
| Décisions attendues | voir `docs/14-OPEN-QUESTIONS.md` Q01–Q08 |
| Prochaine action concrète | après Q01 : committer F0, puis F1 (Docker, PostgreSQL, Symfony, React, CI) selon `docs/05-ARCHITECTURE.md` |
| JP (F0) | 85 % — reste validation fondateur et synchronisation |
| JPGLOB | 2 % — spécifications et audit seulement |
