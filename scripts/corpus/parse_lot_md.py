#!/usr/bin/env python3
"""Convertit un lot de corpus RISS (Markdown structuré) en JSON versionné.

Usage : python3 -I parse_lot_md.py LOT.md SORTIE.json [--lot-id LOT-01]
Le JSON produit reste NON VALIDÉ : il sert à la prévisualisation et au dry-run.
"""
import json
import re
import sys
from pathlib import Path

VALIDATED_DOMAINS = {
    "A": "Santé et addictions", "B": "Logement et sans-abrisme", "C": "Sécurité et violence",
    "D": "Famille et sexualité", "E": "Croyances et pratiques spirituelles",
    "F": "Immigration et déséquilibres internationaux", "G": "Environnement, propreté et industrie",
    "H": "Éducation, économie et travail", "I": "Transactions financières", "J": "Corruption",
    "K": "Critique des lois", "L": "Biologie, procréation, sexe et genre",
    "M": "Transports terrestres et maritimes", "N": "Aviation et aéronautique",
    "O": "Activités spatiales et pollution spatiale", "P": "Incendies et dégradation environnementale",
    "Q": "Guerres, génocides et conflits", "R": "Rayonnements, ondes et pollutions invisibles",
    "S": "Nucléaire et pollution radioactive", "T": "Microbiologie, épidémies et zoonoses",
    "U": "Phénomènes naturels et habitabilité", "V": "Exploitation et trafics animaliers",
    "W": "Traite humaine et trafic d'organes", "X": "Disparitions, enlèvements et homicides",
    "Y": "Consommation et gaspillage", "Z": "Crédit, intérêts et surendettement",
    "AA": "Vieillissement, handicap et fin de vie", "AB": "Santé mentale",
    "AC": "Justice pénale et pénitentiaire", "AD": "Discriminations",
    "AE": "Gouvernance et exercice du pouvoir", "AF": "Intelligence artificielle et informatique",
    "AG": "Sciences, intégrité historique et savoir", "AH": "Activités politiques et réseaux d'influence",
    "AI": "Armées, mercenariat et opérations secrètes", "AJ": "Violences d'État et abus institutionnels",
    "AK": "Production et concentration des richesses", "AL": "Détournement et captation des richesses",
    "AM": "Misère, pauvreté et famines", "AN": "Volonté politique et éradication de la misère",
}
PROPOSED_DOMAINS = {c: None for c in "AO AP AQ AR AS AT AU AV AW AX AY AZ".split()}
PROVENANCE = {"HIST", "REC", "FOND", "IA", "VAL", "ORI"}

RE_DOMAIN = re.compile(r"^## Domaine ([A-Z]{1,2}) — (.+)$")
RE_ENTRY = re.compile(r"^### RISS-([A-Z]{1,2})(\d{3}) — (.+)$")
RE_FIELD = re.compile(r"^- ([^:]+) : (.*)$")
FIELDS = {
    "Provenance": "provenance", "Définition de travail": "workingDefinition",
    "Investigations": "investigations", "Relations candidates": "candidateRelations",
    "Statut": "status",
}


def parse(text):
    domains, entries, issues = [], [], []
    cur_dom = cur = None
    for n, raw in enumerate(text.splitlines(), 1):
        line = raw.strip()
        if m := RE_DOMAIN.match(line):
            cur_dom = m.group(1)
            domains.append({"code": cur_dom, "labelInLot": m.group(2)})
            cur = None
        elif line.startswith("## "):
            cur_dom = cur = None
        elif m := RE_ENTRY.match(line):
            code, num, title = m.groups()
            if code != cur_dom:
                issues.append({"level": "error", "line": n, "msg": f"RISS-{code}{num} hors de sa section de domaine"})
            cur = {"id": f"RISS-{code}{num}", "domain": code, "title": title.strip(), "line": n}
            entries.append(cur)
        elif cur and (m := RE_FIELD.match(line)):
            key = FIELDS.get(m.group(1).strip())
            if key is None:
                issues.append({"level": "warning", "line": n, "msg": f"champ inconnu « {m.group(1)} »"})
                continue
            val = m.group(2).strip().rstrip(".")
            if key in ("provenance", "candidateRelations"):
                val = [v.strip() for v in val.split(",") if v.strip()]
            cur[key] = val
    return domains, entries, issues


def audit(domains, entries, issues):
    ids = [e["id"] for e in entries]
    known = set(ids)
    for dup in sorted({i for i in ids if ids.count(i) > 1}):
        issues.append({"level": "error", "msg": f"identifiant dupliqué {dup}"})
    for d in domains:
        ref = VALIDATED_DOMAINS.get(d["code"])
        d["labelValidated"] = ref
        if ref and ref != d["labelInLot"]:
            issues.append({"level": "warning", "msg": f"domaine {d['code']} : libellé du lot « {d['labelInLot']} » ≠ libellé validé « {ref} »"})
    relations = []
    for e in entries:
        for f in ("provenance", "workingDefinition", "candidateRelations", "status"):
            if f not in e:
                issues.append({"level": "error", "msg": f"{e['id']} : champ « {f} » manquant"})
        for p in e.get("provenance", []):
            if p not in PROVENANCE:
                issues.append({"level": "error", "msg": f"{e['id']} : provenance inconnue {p}"})
        for t in e.get("candidateRelations", []):
            rel = {"source": e["id"], "type": "RELATED_TO", "epistemicStatus": "HYP",
                   "validationStatus": "CANDIDATE", "note": "relation thématique candidate, sans assertion causale"}
            if re.fullmatch(r"[A-Z]{1,2}\d{3}", t):
                rel["target"], rel["targetKind"] = f"RISS-{t}", "entry"
                if rel["target"] not in known:
                    rel["unresolved"] = True
                    issues.append({"level": "warning", "msg": f"{e['id']} → {t} : entrée absente de ce lot"})
            elif t in VALIDATED_DOMAINS:
                rel["target"], rel["targetKind"] = t, "domain"
            elif t in PROPOSED_DOMAINS:
                rel["target"], rel["targetKind"], rel["targetDomainStatus"] = t, "domain", "PROPOSED_NOT_VALIDATED"
                issues.append({"level": "info", "msg": f"{e['id']} → {t} : domaine complémentaire non validé"})
            else:
                rel["target"], rel["targetKind"], rel["unresolved"] = t, "unknown", True
                issues.append({"level": "error", "msg": f"{e['id']} → {t} : cible non reconnue"})
            relations.append(rel)
        e["recovered"] = "HIST" in e.get("provenance", [])
        e["publishableId"] = False  # identifiants provisoires jusqu'à réconciliation
    return relations


def main(argv):
    if len(argv) < 3:
        print(__doc__)
        return 2
    src, out = Path(argv[1]), Path(argv[2])
    lot_id = argv[argv.index("--lot-id") + 1] if "--lot-id" in argv else src.stem
    text = src.read_text(encoding="utf-8")
    domains, entries, issues = parse(text)
    relations = audit(domains, entries, issues)
    head = re.search(r"^Version (\S+)", text, re.M)
    doc = {
        "schemaVersion": "0.1.0",
        "kind": "riss.corpus.lot",
        "lotId": lot_id,
        "lotVersion": head.group(1) if head else None,
        "scientificValidation": "NONE",
        "sourceFile": src.name,
        "domains": domains,
        "entries": entries,
        "relations": relations,
        "stats": {
            "entries": len(entries),
            "byDomain": {d["code"]: sum(e["domain"] == d["code"] for e in entries) for d in domains},
            "recoveredHistorical": sum(e["recovered"] for e in entries),
            "reconstructed": sum("REC" in e.get("provenance", []) for e in entries),
            "relations": len(relations),
        },
        "issues": issues,
    }
    out.parent.mkdir(parents=True, exist_ok=True)
    out.write_text(json.dumps(doc, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    errors = [i for i in issues if i["level"] == "error"]
    print(json.dumps(doc["stats"], ensure_ascii=False))
    print(f"{len(errors)} erreur(s), {len(issues) - len(errors)} avertissement(s)/info")
    return 1 if errors else 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))
