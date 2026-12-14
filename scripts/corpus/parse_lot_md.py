#!/usr/bin/env python3
"""Convertit un ou plusieurs lots de corpus RISS (Markdown structuré) en JSON versionné.

Contrat : docs/import/CORPUS-IMPORT-CONTRACT.md — schéma : data/schemas/corpus-lot.v0.3.schema.json

Usage :
  python3 -I parse_lot_md.py --out SORTIE.json LOT01.md [LOT02.md ...]
  python3 -I parse_lot_md.py LOT.md SORTIE.json [--lot-id LOT-01]   (forme historique, un seul lot)

Le JSON produit reste NON VALIDÉ : il sert à la prévisualisation et au dry-run. Il est privé
(décision L9) et ne doit jamais être placé dans le dépôt public.
Code retour : 0 sans erreur bloquante, 1 si erreur bloquante, 2 si usage incorrect.
"""
import hashlib
import json
import re
import sys
import uuid
from pathlib import Path

SCHEMA_VERSION = "0.3.0"
CONVERTER_VERSION = "2.4.0"
UUID_NAMESPACE = uuid.UUID("6f1c3a52-6a0b-5d55-9c0e-52495353474c")  # fixe : UUID déterministes
RECONCILIATION_FILE = Path(__file__).resolve().parents[2] / "data" / "schemas" / "corpus-reconciliation.v1.json"

# Libellés validés (prompt V1.3 §5 ; L1 et L2 pour B et C).
VALIDATED_DOMAINS = {
    "A": "Santé et addictions", "B": "Logement et conditions d’existence",
    "C": "Sécurité et coexistence sociale", "D": "Famille et sexualité",
    "E": "Croyances et pratiques spirituelles", "F": "Immigration et déséquilibres internationaux",
    "G": "Environnement, propreté et industrie", "H": "Éducation, économie et travail",
    "I": "Transactions financières", "J": "Corruption", "K": "Critique des lois",
    "L": "Biologie, procréation, sexe et genre", "M": "Transports terrestres et maritimes",
    "N": "Aviation et aéronautique", "O": "Activités spatiales et pollution spatiale",
    "P": "Incendies et dégradation environnementale", "Q": "Guerres, génocides et conflits",
    "R": "Rayonnements, ondes et pollutions invisibles", "S": "Nucléaire et pollution radioactive",
    "T": "Microbiologie, épidémies et zoonoses", "U": "Phénomènes naturels et habitabilité",
    "V": "Exploitation et trafics animaliers", "W": "Traite humaine et trafic d'organes",
    "X": "Disparitions, enlèvements et homicides", "Y": "Consommation et gaspillage",
    "Z": "Crédit, intérêts et surendettement", "AA": "Vieillissement, handicap et fin de vie",
    "AB": "Santé mentale", "AC": "Justice pénale et pénitentiaire", "AD": "Discriminations",
    "AE": "Gouvernance et exercice du pouvoir", "AF": "Intelligence artificielle et informatique",
    "AG": "Sciences, intégrité historique et savoir", "AH": "Activités politiques et réseaux d'influence",
    "AI": "Armées, mercenariat et opérations secrètes", "AJ": "Violences d'État et abus institutionnels",
    "AK": "Production et concentration des richesses", "AL": "Détournement et captation des richesses",
    "AM": "Misère, pauvreté et famines", "AN": "Volonté politique et éradication de la misère",
}
PROPOSED_DOMAINS = set("AO AP AQ AR AS AT AU AV AW AX AY AZ".split())

# Axe 1 — origine intellectuelle. FOND est un alias historique de ORI (V1.3 §23).
ORIGIN_CODES = {"FOND": "ORI", "ORI": "ORI", "IA": "IA", "SOURCE": "SOURCE"}
# Axe 2 — restitution historique.
RESTITUTION_CODES = {"HIST": "HIST", "REC": "REC", "NEW": "NEW"}
# VAL relève du registre de décisions : conservé brut, ne renseigne aucun axe.
DECISION_TRACE_CODES = {"VAL"}

# Correspondances explicites des statuts bruts (aucune promotion automatique).
ENTRY_STATUS_MAP = {"inventorié, à documenter et à relire": ("INV", "DRAFT")}
RELATION_CANDIDATE_MAPPING = {"converterStatus": "CANDIDATE", "validationStatus": "DRAFT", "epistemicStatus": "HYP"}

RE_DOMAIN = re.compile(r"^## Domaine ([A-Z]{1,2})(?: — (.+))?$")  # libellé facultatif (lots 10–11)
RE_ENTRY = re.compile(r"^### RISS-([A-Z]{1,2})(\d{3}) — (.+)$")
RE_FIELD = re.compile(r"^- ([^:]+) : (.*)$")
RE_LOT_TITLE = re.compile(r"^# .*LOT (\d+)", re.M)
RE_VERSION = re.compile(r"^Version (?:active )?(V\d+(?:\.\d+)*)", re.M)
RE_FILE_VERSION = re.compile(r"_V(\d+(?:\.\d+)*)(?:_\d+)?\.md$")
PROPOSALS_HEADING = "## Propositions fondatrices à préserver séparément"
FIELDS = {
    "Provenance": "provenance", "Définition de travail": "workingDefinition",
    "Investigations": "investigations", "Relations candidates": "candidateRelations",
    "Statut": "status",
    # Axes explicites (lots à partir du LOT 03) : contrôlés contre la provenance, jamais promus.
    "Origine": "declaredOrigin", "Restitution": "declaredRestitution",
    "Validation": "declaredValidation", "Statut épistémique": "declaredEpistemic",
}
VALIDATION_VALUES = {"DRAFT", "PROPOSED", "UNDER_REVIEW", "VALIDATED", "REJECTED", "ARCHIVED"}
EPISTEMIC_VALUES = {"FE", "FR", "HYP", "CTR", "INV", "PL", "INC", "REF"}
RE_PROPOSAL_ROW = re.compile(r"^\|\s*(PL-[A-Z0-9-]+)\s*\|(.+)\|$")
RE_SECTION_RESTITUTION = re.compile(r"restitution (HIST|REC|NEW)")
# Puce avec identifiant (format LOT 04) : « - PL-LOT04-01 : texte. Liens L005,L026. … »
RE_PROPOSAL_BULLET = re.compile(r"^- ((?:PL|INV)-[A-Z0-9-]+) (?::|—) (.+)$")
RE_BULLET_LINKS = re.compile(r"[Ll]iens ([A-Z]{1,2}\d{3}(?:\s*,\s*[A-Z]{1,2}\d{3})*)")
REQUIRED_FIELDS = ("provenance", "workingDefinition", "candidateRelations", "status")

# Champs d'extension introduits par les lots V0.2–V0.4 (PROMPT V2.0 : HISTORY, RKC, SOURCES, CONVERGENCE, PRUC…).
# Le texte est conservé tel quel ; seules des clés canoniques sont ajoutées pour l'indexation. Aucune valeur
# scientifique n'est déduite de ces champs.
EXTENSION_TOKENS = {
    "HISTORY": "HISTORY", "TIME": "TIME", "PRIH": "PRIH", "PNRE": "PNRE", "RPNR": "RPNR", "DRS": "DRS",
    "PUAL": "PUAL", "TEP": "TEP", "RESR": "RESR", "FUIE": "FUIE", "RKC": "RKC", "KNOWLEDGE CITY": "RKC",
    "NEURAL": "NEURAL", "SOURCES": "SOURCES", "TCC": "TCC", "SOURCES À CONSULTER": "SOURCES",
    "CONVERGENCE": "CONVERGENCE", "MCE": "MCE", "RRS": "RRS", "PRUC": "PRUC", "RUC": "RUC", "GCS": "GCS",
    "PRM": "PRM", "AVE": "AVE", "ISBHF": "ISBHF", "ACV": "ACV",
}
EXTENSION_LABELS = {
    "Contexte mondial": ["WORLD_CONTEXT"], "Provenance de l’extension": ["EXTENSION_PROVENANCE"],
    "Interdépendances temporelles": ["TEMPORAL_INTERDEPENDENCIES"], "Provenance HISTORY": ["HISTORY", "EXTENSION_PROVENANCE"],
    "CONVERGENCE / divergence": ["CONVERGENCE_DIVERGENT"], "CONVERGENCE / convergence": ["CONVERGENCE_CONVERGENT"],
}


def extension_keys(label):
    """Clés canoniques d'un intitulé d'extension, ou None si l'intitulé n'est pas catalogué."""
    if label in EXTENSION_LABELS:
        return EXTENSION_LABELS[label]
    keys = []
    for token in (t.strip().upper() for t in label.split("/")):
        if token not in EXTENSION_TOKENS:
            return None
        if EXTENSION_TOKENS[token] not in keys:
            keys.append(EXTENSION_TOKENS[token])
    return keys or None


RE_AXIS_SEGMENT = re.compile(r"^(validation|épistémique)\s+([A-Z_]+)$", re.I)
RE_LABELLED_AXIS = re.compile(r"^(Origine|Restitution|Validation|Statut épistémique)\s*:\s*(.+)$")
AXIS_LABEL_KEYS = {"Origine": "declaredOrigin", "Restitution": "declaredRestitution",
                   "Validation": "declaredValidation", "Statut épistémique": "declaredEpistemic"}
RE_ANNOTATED = re.compile(r"^([A-Z_]+)\s*\((.+)\)$")


def split_composite(fields, notes):
    """Lots V0.2–V0.4 : une ligne peut porter plusieurs axes (« REC,IA ; validation DRAFT ; épistémique INV »
    ou « IA ; Restitution : REC ; … »). Les segments reconnus deviennent des axes déclarés ; le reste est une note."""
    if "provenance" in fields and ";" in fields["provenance"]:
        head, *rest = [x.strip() for x in fields["provenance"].rstrip(".").split(";")]
        fields["provenance"] = head
        # « épistémique INV. Orientation fondatrice … » : l'axe puis une note libre après le point.
        rest = [part for seg in rest for part in re.split(r"\.\s+", seg, maxsplit=1)]
        for seg in rest:
            if m := RE_AXIS_SEGMENT.match(seg.rstrip(".")):
                key = "declaredValidation" if m.group(1).lower() == "validation" else "declaredEpistemic"
                fields.setdefault(key, m.group(2))
            elif seg:
                notes.setdefault("provenance", []).append(seg.rstrip("."))
    if "declaredOrigin" in fields and ";" in fields["declaredOrigin"]:
        head, *rest = [x.strip() for x in fields["declaredOrigin"].rstrip(".").split(";")]
        fields["declaredOrigin"] = head
        for seg in rest:
            if m := RE_LABELLED_AXIS.match(seg):
                fields.setdefault(AXIS_LABEL_KEYS[m.group(1)], m.group(2).rstrip("."))
            elif seg:
                notes.setdefault("origin", []).append(seg)
    for key in ("declaredOrigin", "declaredRestitution", "declaredValidation", "declaredEpistemic"):
        if key in fields and (m := RE_ANNOTATED.match(fields[key].rstrip(".").strip())):
            fields[key] = m.group(1)
            notes.setdefault(key, []).append(m.group(2))
    if "status" in fields and ";" in fields["status"]:
        head, *rest = [x.strip() for x in fields["status"].rstrip(".").split(";")]
        fields["status"] = head
        notes.setdefault("status", []).extend(x for x in rest if x)


def stable_uuid(key):
    return str(uuid.uuid5(UUID_NAMESPACE, key))


def digest(obj):
    return hashlib.sha256(json.dumps(obj, ensure_ascii=False, sort_keys=True).encode()).hexdigest()[:16]


def load_reconciliation(path=RECONCILIATION_FILE):
    if not path.exists():
        return {"suspendedRelations": [], "collisionCandidates": []}
    return json.loads(path.read_text(encoding="utf-8"))


def parse_lot(text, lot_id, source_name, issues):
    domains, entries, proposals = [], [], []
    proposals_restitution = ["UNKNOWN"]
    cur_dom = cur = None
    in_proposals = False
    for n, raw in enumerate(text.splitlines(), 1):
        line = raw.strip()
        if m := RE_DOMAIN.match(line):
            cur_dom, cur, in_proposals = m.group(1), None, False
            domains.append({"code": cur_dom, "labelInLot": m.group(2), "lotId": lot_id})
        elif line == PROPOSALS_HEADING:
            cur_dom, cur, in_proposals = None, None, True
        elif line.startswith("## ") or line.startswith("# "):
            cur_dom, cur, in_proposals = None, None, False
        elif in_proposals and (m := RE_PROPOSAL_BULLET.match(line)):
            links = RE_BULLET_LINKS.search(m.group(2))
            proposals.append({"workingId": m.group(1), "text": m.group(2).strip(), "line": n, "raw": raw.rstrip(),
                              "candidates": [c.strip() for c in links.group(1).split(",")] if links else []})
        elif in_proposals and line.startswith("- "):
            proposals.append({"text": line[2:].strip(), "line": n, "raw": raw.rstrip()})
        elif in_proposals and (m := RE_PROPOSAL_ROW.match(line)):
            cells = [c.strip() for c in m.group(2).split("|")]
            proposals.append({"workingId": m.group(1), "text": cells[0], "line": n, "raw": raw.rstrip(),
                              "candidates": [c.strip() for c in (cells[1] if len(cells) > 1 else "").split(",") if c.strip()],
                              "audit": cells[2] if len(cells) > 2 else ""})
        elif in_proposals and (m := RE_SECTION_RESTITUTION.search(line)):
            proposals_restitution[0] = m.group(1)
        elif m := RE_ENTRY.match(line):
            code, num, title = m.groups()
            if code != cur_dom:
                issues.append({"level": "error", "lotId": lot_id, "line": n,
                               "msg": f"RISS-{code}{num} hors de sa section de domaine"})
            cur = {"id": f"RISS-{code}{num}", "domain": code, "title": title.strip(), "lotId": lot_id,
                   "rawSource": {"file": source_name, "line": n}, "rawLines": [raw.rstrip()], "fields": {},
                   "extensions": []}
            entries.append(cur)
        elif cur is not None:
            if line:
                cur["rawLines"].append(raw.rstrip())
            if m := RE_FIELD.match(line):
                label = m.group(1).strip()
                key = FIELDS.get(label)
                if key is None:
                    keys = extension_keys(label)
                    cur["extensions"].append({"label": label, "keys": keys or [], "text": m.group(2).strip(), "line": n})
                    if keys is None:
                        issues.append({"level": "warning", "lotId": lot_id, "line": n,
                                       "msg": f"{cur['id']} : champ inconnu « {label} » (conservé dans le brut et les extensions)"})
                    continue
                cur["fields"][key] = m.group(2).strip()
    # Si la section contient des puces identifiées, une puce sans identifiant est une note, pas un nœud.
    notes = []
    if any(p.get("workingId") for p in proposals):
        notes = [p for p in proposals if not p.get("workingId")]
        proposals = [p for p in proposals if p.get("workingId")]
        for nt in notes:
            issues.append({"level": "info", "lotId": lot_id, "line": nt["line"],
                           "msg": "puce sans identifiant dans la section des propositions : conservée comme note, pas comme nœud"})
    for p in proposals:
        own = RE_SECTION_RESTITUTION.search(p["text"])
        p["restitution"] = own.group(1) if own else proposals_restitution[0]
    return domains, entries, proposals, notes


def check_declared_axes(node, fields, issues):
    """Compare les axes déclarés aux axes dérivés ; aucune promotion n'est acceptée."""
    eid, prov = node["id"], node["provenance"]
    declared = {}
    for key, axis, derived in (("declaredOrigin", "origin", prov["origin"]),
                               ("declaredRestitution", "restitution", prov["restitution"])):
        if key in fields:
            value = fields[key].rstrip(".").strip()
            declared[axis] = value
            normalized = ORIGIN_CODES.get(value, value) if axis == "origin" else value
            if normalized != derived:
                issues.append({"level": "error", "msg": f"{eid} : {axis} déclaré {value} ≠ {derived} déduit de la provenance"})
    if "declaredValidation" in fields:
        value = fields["declaredValidation"].rstrip(".").strip()
        declared["validationStatus"] = value
        if value not in VALIDATION_VALUES:
            issues.append({"level": "error", "msg": f"{eid} : validation déclarée inconnue {value}"})
        elif value != "DRAFT":
            issues.append({"level": "error", "msg": f"{eid} : validation déclarée {value} refusée, la conversion produit DRAFT uniquement"})
    if "declaredEpistemic" in fields:
        value = fields["declaredEpistemic"].rstrip(".").strip()
        declared["epistemicStatus"] = value
        if value not in EPISTEMIC_VALUES:
            issues.append({"level": "error", "msg": f"{eid} : statut épistémique déclaré inconnu {value}"})
        elif value == "FE":
            issues.append({"level": "error", "msg": f"{eid} : FE ne peut pas être déclaré dans un lot de travail"})
        elif value != node["epistemicStatus"]:
            issues.append({"level": "warning", "msg": f"{eid} : statut épistémique déclaré {value} ≠ {node['epistemicStatus']} déduit, valeur déclarée retenue"})
            node["epistemicStatus"] = value
    if declared:
        node["declaredAxes"] = declared


def normalize_provenance(entry_id, raw, issues):
    codes = [c.strip() for c in raw.rstrip(".").split(",") if c.strip()]
    origins = sorted({ORIGIN_CODES[c] for c in codes if c in ORIGIN_CODES})
    restitutions = sorted({RESTITUTION_CODES[c] for c in codes if c in RESTITUTION_CODES})
    unknown = [c for c in codes if c not in ORIGIN_CODES and c not in RESTITUTION_CODES
               and c not in DECISION_TRACE_CODES]
    for c in unknown:
        issues.append({"level": "error", "msg": f"{entry_id} : code de provenance inconnu {c}"})
    if len(restitutions) > 1:
        issues.append({"level": "error", "msg": f"{entry_id} : restitutions contradictoires {restitutions}"})
    origin = "UNKNOWN" if not origins else origins[0] if len(origins) == 1 else "COLLABORATIVE"
    restitution = restitutions[0] if len(restitutions) == 1 else "UNKNOWN"
    return {
        "raw": raw,
        "rawCodes": codes,
        "origin": origin,
        "originAliasesApplied": [c for c in codes if c in ORIGIN_CODES and ORIGIN_CODES[c] != c],
        "restitution": restitution,
        "decisionTrace": [c for c in codes if c in DECISION_TRACE_CODES],
    }


def build(lots):
    """lots : liste de (lot_id, source_name, text). Retourne le document JSON (dict)."""
    issues, domains, entries, proposals_raw, lot_meta, section_notes = [], [], [], [], [], []
    for lot_id, source_name, text in lots:
        d, e, p, notes = parse_lot(text, lot_id, source_name, issues)
        section_notes += [{"lotId": lot_id, "source": {"file": source_name, "line": x["line"]}, "text": x["raw"]}
                          for x in notes]
        version = RE_VERSION.search(text)
        header_version = version.group(1) if version else None
        fv = RE_FILE_VERSION.search(source_name)
        file_version = f"V{fv.group(1)}" if fv else None
        if file_version and header_version and file_version != header_version:
            issues.append({"level": "warning", "lotId": lot_id, "msg": f"{lot_id} : version du fichier {file_version} "
                                                                     f"≠ version de l’en-tête {header_version} ; la version du fichier fait foi"})
        lot_meta.append({"lotId": lot_id, "sourceFile": source_name,
                         "lotVersion": file_version or header_version,
                         "headerVersion": header_version, "fileVersion": file_version,
                         "sourceSha256": hashlib.sha256(text.encode()).hexdigest()})
        domains += d
        entries += e
        proposals_raw += [(lot_id, source_name, x) for x in p]

    recon = load_reconciliation()
    suspended = {(s["source"], s["target"]): s for s in recon.get("suspendedRelations", [])}
    collisions = recon.get("collisionCandidates", [])

    lot_ids_seen = [m["lotId"] for m in lot_meta]
    for dup in sorted({i for i in lot_ids_seen if lot_ids_seen.count(i) > 1}):
        issues.append({"level": "error", "msg": f"{dup} chargé plusieurs fois : une seule version active par lot, "
                                                "aucun import cumulatif des archives"})

    ids = [e["id"] for e in entries]
    known = set(ids)
    for dup in sorted({i for i in ids if ids.count(i) > 1}):
        issues.append({"level": "error", "msg": f"identifiant dupliqué {dup} (aucune fusion automatique)"})

    for d in domains:
        ref = VALIDATED_DOMAINS.get(d["code"])
        d["labelValidated"] = ref
        if ref and d["labelInLot"] is None:
            d["labelInLot"] = None
        elif ref and ref != d["labelInLot"]:
            issues.append({"level": "warning", "msg": f"domaine {d['code']} ({d['lotId']}) : libellé du lot "
                                                      f"« {d['labelInLot']} » ≠ libellé validé « {ref} »"})

    nodes, relations = [], []
    for e in entries:
        f = e["fields"]
        notes = {}
        split_composite(f, notes)
        for name in REQUIRED_FIELDS:
            if name not in f:
                issues.append({"level": "error", "msg": f"{e['id']} : champ « {name} » manquant"})
        prov = normalize_provenance(e["id"], f.get("provenance", ""), issues)
        status_raw = f.get("status", "").rstrip(".")
        epistemic, validation = ENTRY_STATUS_MAP.get(status_raw, ("INC", "DRAFT"))
        if status_raw not in ENTRY_STATUS_MAP and "declaredEpistemic" in f:
            # Statut libre mais axes déclarés explicitement : les axes déclarés sont contrôlés plus bas.
            issues.append({"level": "info", "msg": f"{e['id']} : statut brut sans correspondance, axes déclarés utilisés"})
        elif status_raw not in ENTRY_STATUS_MAP:
            issues.append({"level": "warning", "msg": f"{e['id']} : statut brut « {status_raw} » sans "
                                                      "correspondance documentée, INC/DRAFT appliqués"})
        node = {
            "id": e["id"],
            "uuid": stable_uuid(e["id"]),
            "nodeType": "knowledge",
            "lotId": e["lotId"],
            "domain": e["domain"],
            "title": e["title"],
            "workingDefinition": f.get("workingDefinition", "").rstrip("."),
            "investigations": f.get("investigations", "").rstrip("."),
            "provenance": prov,
            "validationStatus": validation,
            "epistemicStatus": epistemic,
            "statusRaw": status_raw,
            "visibility": "PRIVATE",
            "publicLinkAllowed": False,
            "qrAllowed": False,
            "aliases": [],
            "raw": {"source": e["rawSource"], "text": "\n".join(e["rawLines"])},
        }
        if e["extensions"]:
            node["extensions"] = e["extensions"]
        if notes:
            node["fieldNotes"] = notes
        check_declared_axes(node, f, issues)
        if prov["restitution"] == "REC":
            node["validationStatus"] = "DRAFT"  # L6, jamais promu
        nodes.append(node)

        for t in [x.strip() for x in f.get("candidateRelations", "").rstrip(".").split(",") if x.strip()]:
            rel = {"source": e["id"], "type": "RELATED_TO", "direction": "UNSPECIFIED",
                   **{k: v for k, v in RELATION_CANDIDATE_MAPPING.items() if k != "converterStatus"},
                   "converterStatus": RELATION_CANDIDATE_MAPPING["converterStatus"],
                   "active": True, "rawTarget": t,
                   "note": "relation thématique candidate, sans assertion causale"}
            if re.fullmatch(r"[A-Z]{1,2}\d{3}", t):
                rel["target"], rel["targetKind"] = f"RISS-{t}", "entry"
                if rel["target"] not in known:
                    rel["resolution"] = "PENDING_OTHER_LOT"
                    issues.append({"level": "warning", "msg": f"{e['id']} → {t} : entrée absente des lots "
                                                              "chargés, renvoi conservé en attente"})
                else:
                    rel["resolution"] = "RESOLVED"
            elif t in VALIDATED_DOMAINS:
                rel["target"], rel["targetKind"], rel["resolution"] = t, "domain", "RESOLVED"
            elif t in PROPOSED_DOMAINS:
                rel["target"], rel["targetKind"], rel["resolution"] = t, "domain", "RESOLVED"
                rel["targetDomainStatus"] = "PROPOSED_NOT_VALIDATED"
                issues.append({"level": "info", "msg": f"{e['id']} → {t} : domaine complémentaire non validé"})
            else:
                rel["target"], rel["targetKind"], rel["resolution"] = t, "unknown", "UNRESOLVED"
                issues.append({"level": "error", "msg": f"{e['id']} → {t} : cible non reconnue"})
            s = suspended.get((rel["source"], rel["target"]))
            if s:
                rel["active"] = False
                rel["suspension"] = {"decision": s["decision"], "reason": s["reason"]}
                issues.append({"level": "info", "msg": f"{e['id']} → {rel['target']} : relation suspendue ({s['decision']})"})
            rel["id"] = stable_uuid(f"rel:{rel['source']}->{rel['rawTarget']}")
            relations.append(rel)

    reconciliation = []
    by_id = {n["id"]: n for n in nodes}
    for c in collisions:
        present = [i for i in c["ids"] if i in by_id]
        if not present:
            continue
        for i in present:
            others = [x for x in c["ids"] if x != i]
            by_id[i]["aliases"] += [{"id": x, "kind": "COLLISION_CANDIDATE", "decision": c["decision"]}
                                    for x in others]
        reconciliation.append({**c, "presentInLoadedLots": present, "status": "CANDIDATE_NOT_MERGED"})
        issues.append({"level": "info", "msg": f"collision candidate {' / '.join(c['ids'])} : aucune fusion ({c['decision']})"})

    proposals = []
    counters = {}
    for lot_id, source_name, p in proposals_raw:
        counters[lot_id] = counters.get(lot_id, 0) + 1
        pid = p.get("workingId") or f"RISS-PROP-{lot_id}-{counters[lot_id]:03d}"
        related, related_domains = [], []
        for c in p.get("candidates", []):
            if re.fullmatch(r"[A-Z]{1,2}\d{3}", c):
                related.append(f"RISS-{c}")
                if f"RISS-{c}" not in known:
                    issues.append({"level": "warning", "msg": f"{pid} → {c} : entrée absente des lots chargés, rattachement en attente"})
            elif c in VALIDATED_DOMAINS or c in PROPOSED_DOMAINS:
                related_domains.append(c)
            else:
                issues.append({"level": "error", "msg": f"{pid} → {c} : rattachement non reconnu"})
        # INV-… : piste d'investigation du fondateur (statut INV), PL-… ou sans identifiant : proposition (PL).
        is_investigation = pid.startswith("INV-")
        prop = {
            "id": pid, "uuid": stable_uuid(f"proposal:{lot_id}:{pid}"),
            "nodeType": "investigation" if is_investigation else "proposition", "lotId": lot_id,
            "text": p["text"], "formulation": "PARAPHRASE",
            "provenance": {"raw": "section « Propositions fondatrices »", "rawCodes": [], "origin": "ORI",
                           "originAliasesApplied": [], "restitution": p["restitution"], "decisionTrace": []},
            "epistemicStatus": "INV" if is_investigation else "PL", "validationStatus": "DRAFT", "visibility": "PRIVATE",
            "publicLinkAllowed": False, "qrAllowed": False,
            "requiredReviews": ["SCIENTIFIC", "ETHICAL", "LEGAL"],
            "relatedEntries": related, "relatedDomains": related_domains,
            "relatedEntriesStatus": "CANDIDATE" if related or related_domains else "TO_LINK_MANUALLY",
            "raw": {"source": {"file": source_name, "line": p["line"]}, "text": p["raw"]},
        }
        if p.get("audit"):
            prop["auditFocus"] = p["audit"]
        proposals.append(prop)
    pids = [p["id"] for p in proposals]
    for dup in sorted({i for i in pids if pids.count(i) > 1}):
        issues.append({"level": "error", "msg": f"identifiant de proposition dupliqué {dup}"})
    if proposals:
        manual = sum(p["relatedEntriesStatus"] == "TO_LINK_MANUALLY" for p in proposals)
        issues.append({"level": "info", "msg": f"{len(proposals)} proposition(s) fondatrice(s), dont {manual} "
                                               "sans rattachement : liens à établir manuellement"})

    stats = {
        "lots": len(lot_meta),
        "entries": len(nodes),
        "byDomain": {c: sum(n["domain"] == c for n in nodes) for c in dict.fromkeys(d["code"] for d in domains)},
        "byRestitution": {r: sum(n["provenance"]["restitution"] == r for n in nodes) for r in ("HIST", "REC", "NEW", "UNKNOWN")},
        "byOrigin": {o: sum(n["provenance"]["origin"] == o for n in nodes) for o in ("ORI", "IA", "COLLABORATIVE", "SOURCE", "UNKNOWN")},
        "relations": len(relations),
        "relationsSuspended": sum(not r["active"] for r in relations),
        "relationsPending": sum(r["resolution"] == "PENDING_OTHER_LOT" for r in relations),
        "proposals": len(proposals),
        "errors": sum(i["level"] == "error" for i in issues),
        "warnings": sum(i["level"] == "warning" for i in issues),
        "extensions": dict(sorted(__import__("collections").Counter(
            k for n in nodes for x in n.get("extensions", []) for k in x["keys"]).items())),
    }
    doc = {
        "schemaVersion": SCHEMA_VERSION,
        "kind": "riss.corpus.lot",
        "converterVersion": CONVERTER_VERSION,
        "confidentiality": "PRIVATE_NOT_FOR_PUBLIC_REPOSITORY",
        "scientificValidation": "NONE",
        "lots": lot_meta,
        "domains": domains,
        "nodes": nodes,
        "proposals": proposals,
        "relations": relations,
        "reconciliation": reconciliation,
        "sectionNotes": section_notes,
        "stats": stats,
        "issues": issues,
    }
    doc["contentHash"] = digest({k: v for k, v in doc.items() if k != "issues"})
    return doc


def lot_id_from(text, path):
    m = RE_LOT_TITLE.search(text)
    return f"LOT-{int(m.group(1)):02d}" if m else path.stem


def main(argv):
    args = argv[1:]
    if "--out" in args:
        i = args.index("--out")
        out = Path(args[i + 1])
        inputs = [Path(a) for a in args[:i] + args[i + 2:]]
        lot_ids = [None] * len(inputs)
    elif len(args) >= 2:
        inputs, out = [Path(args[0])], Path(args[1])
        lot_ids = [args[args.index("--lot-id") + 1] if "--lot-id" in args else None]
    else:
        print(__doc__)
        return 2
    if not inputs:
        print(__doc__)
        return 2
    lots = []
    for p, lid in zip(inputs, lot_ids):
        text = p.read_text(encoding="utf-8")
        lots.append((lid or lot_id_from(text, p), p.name, text))
    doc = build(lots)
    out.parent.mkdir(parents=True, exist_ok=True)
    out.write_text(json.dumps(doc, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(json.dumps(doc["stats"], ensure_ascii=False))
    return 1 if doc["stats"]["errors"] else 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))
