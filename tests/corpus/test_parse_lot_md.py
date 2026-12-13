"""Tests du convertisseur de lots (fixture synthétique, données fictives)."""
import json
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

SCRIPT = Path(__file__).resolve().parents[2] / "scripts" / "corpus" / "parse_lot_md.py"

FIXTURE = """# LOT FICTIF
Version V0.0 — fixture de test, données fictives.

## Domaine A — Santé et addictions

### RISS-A001 — Entrée fictive un
- Provenance : HIST,FOND.
- Définition de travail : Texte fictif.
- Investigations : Aucune.
- Relations candidates : A002,AB,AP.
- Statut : fictif.

### RISS-A002 — Entrée fictive deux
- Provenance : REC,IA.
- Définition de travail : Texte fictif.
- Investigations : Aucune.
- Relations candidates : A001,B009.
- Statut : fictif.

## Domaine B — Libellé divergent

### RISS-B001 — Entrée fictive trois
- Provenance : XYZ.
- Définition de travail : Texte fictif.
- Relations candidates : QQQ.
- Statut : fictif.
"""


def run(md):
    with tempfile.TemporaryDirectory() as d:
        src, out = Path(d, "lot.md"), Path(d, "lot.json")
        src.write_text(md, encoding="utf-8")
        p = subprocess.run([sys.executable, "-I", str(SCRIPT), str(src), str(out), "--lot-id", "T"],
                           capture_output=True, text=True)
        return p.returncode, json.loads(out.read_text(encoding="utf-8"))


class ParseLotTest(unittest.TestCase):
    def setUp(self):
        self.code, self.doc = run(FIXTURE)
        self.msgs = [i["msg"] for i in self.doc["issues"]]

    def test_counts(self):
        self.assertEqual(self.doc["stats"]["entries"], 3)
        self.assertEqual(self.doc["stats"]["byDomain"], {"A": 2, "B": 1})
        self.assertEqual(self.doc["stats"]["recoveredHistorical"], 1)
        self.assertEqual(self.doc["stats"]["reconstructed"], 1)

    def test_errors_fail_exit_code(self):
        self.assertEqual(self.code, 1)
        self.assertTrue(any("provenance inconnue XYZ" in m for m in self.msgs))
        self.assertTrue(any("QQQ : cible non reconnue" in m for m in self.msgs))

    def test_relation_kinds(self):
        rels = {(r["source"], r["target"]): r for r in self.doc["relations"]}
        self.assertEqual(rels[("RISS-A001", "RISS-A002")]["targetKind"], "entry")
        self.assertEqual(rels[("RISS-A001", "AB")]["targetKind"], "domain")
        self.assertEqual(rels[("RISS-A001", "AP")]["targetDomainStatus"], "PROPOSED_NOT_VALIDATED")
        self.assertTrue(rels[("RISS-A002", "RISS-B009")]["unresolved"])
        for r in rels.values():
            self.assertEqual(r["type"], "RELATED_TO")
            self.assertEqual(r["epistemicStatus"], "HYP")

    def test_label_mismatch_and_ids_not_publishable(self):
        self.assertTrue(any("domaine B : libellé du lot" in m for m in self.msgs))
        self.assertTrue(all(e["publishableId"] is False for e in self.doc["entries"]))
        self.assertEqual(self.doc["scientificValidation"], "NONE")

    def test_clean_lot_exits_zero(self):
        ok = FIXTURE.split("## Domaine B")[0].replace("B009", "A001")
        code, doc = run(ok)
        self.assertEqual(code, 0)


if __name__ == "__main__":
    unittest.main()
