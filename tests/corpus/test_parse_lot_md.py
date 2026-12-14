"""Tests du convertisseur de lots (fixtures FICTIVES uniquement, décision L9)."""
import json
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
SCRIPT = ROOT / "scripts" / "corpus" / "parse_lot_md.py"
SCHEMA = ROOT / "data" / "schemas" / "corpus-lot.v0.3.schema.json"
SCHEMA_V02 = ROOT / "data" / "schemas" / "corpus-lot.v0.2.schema.json"
EXAMPLE = ROOT / "data" / "schemas" / "examples" / "corpus-lot.example.json"
FIX = Path(__file__).resolve().parent / "fixtures"
LOT1, LOT2, LOT3 = FIX / "LOT_FICTIF_01.md", FIX / "LOT_FICTIF_02.md", FIX / "LOT_FICTIF_03.md"
LOT4 = FIX / "LOT_FICTIF_04_V0.4.md"

LEGACY = """# LOT FICTIF
Version V0.0 — fixture de test, données fictives.

## Domaine A — Santé et addictions

### RISS-A001 — Entrée fictive un
- Provenance : HIST,FOND.
- Définition de travail : Texte fictif.
- Investigations : Aucune.
- Relations candidates : A002,AB.
- Statut : inventorié, à documenter et à relire.

### RISS-A002 — Entrée fictive deux
- Provenance : XYZ.
- Définition de travail : Texte fictif.
- Relations candidates : QQQ.
- Statut : fictif.
"""


def run(*args):
    with tempfile.TemporaryDirectory() as d:
        out = Path(d, "out.json")
        p = subprocess.run([sys.executable, "-I", str(SCRIPT), *map(str, args[:-1]), str(out)]
                           if args[-1] == "LEGACY_OUT" else
                           [sys.executable, "-I", str(SCRIPT), "--out", str(out), *map(str, args)],
                           capture_output=True, text=True)
        return p.returncode, out.read_bytes() if out.exists() else b""


def convert(*lots):
    code, raw = run(*lots)
    return code, json.loads(raw)


class ConverterV2Test(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.code, cls.doc = convert(LOT1, LOT2)
        cls.nodes = {n["id"]: n for n in cls.doc["nodes"]}
        cls.rels = {(r["source"], r["rawTarget"]): r for r in cls.doc["relations"]}

    def test_exit_code_and_counts(self):
        self.assertEqual(self.code, 0)
        self.assertEqual(self.doc["stats"]["entries"], 4)
        self.assertEqual(self.doc["stats"]["proposals"], 5)
        self.assertEqual(self.doc["stats"]["relations"], 11)

    def test_schema_validation(self):
        try:
            import jsonschema
        except ImportError:  # pragma: no cover
            self.skipTest("jsonschema non installé")
        schema = json.loads(SCHEMA.read_text(encoding="utf-8"))
        jsonschema.Draft202012Validator.check_schema(schema)
        jsonschema.validate(self.doc, schema, cls=jsonschema.Draft202012Validator)
        # L'exemple minimal reste au contrat v0.2, toujours accepté par l'import (rétrocompatibilité).
        jsonschema.validate(json.loads(EXAMPLE.read_text(encoding="utf-8")),
                            json.loads(SCHEMA_V02.read_text(encoding="utf-8")), cls=jsonschema.Draft202012Validator)

    def test_four_independent_axes(self):
        for n in self.doc["nodes"]:
            self.assertIn(n["provenance"]["origin"], {"ORI", "IA", "COLLABORATIVE", "SOURCE", "UNKNOWN"})
            self.assertIn(n["provenance"]["restitution"], {"HIST", "REC", "NEW", "UNKNOWN"})
            self.assertIn("validationStatus", n)
            self.assertIn("epistemicStatus", n)

    def test_fond_is_alias_of_ori_and_raw_kept(self):
        b1 = self.nodes["RISS-B001"]["provenance"]
        self.assertEqual(b1["origin"], "ORI")
        self.assertEqual(b1["originAliasesApplied"], ["FOND"])
        self.assertEqual(b1["raw"], "HIST,FOND.")
        self.assertEqual(b1["rawCodes"], ["HIST", "FOND"])

    def test_mixed_origin_and_val_trace(self):
        c8 = self.nodes["RISS-C008"]["provenance"]
        self.assertEqual(c8["origin"], "COLLABORATIVE")
        self.assertEqual(c8["decisionTrace"], ["VAL"])

    def test_no_inference_of_fe_or_validated(self):
        for n in self.doc["nodes"]:
            self.assertNotEqual(n["validationStatus"], "VALIDATED")
            self.assertNotEqual(n["epistemicStatus"], "FE")
        self.assertEqual(self.nodes["RISS-B001"]["validationStatus"], "DRAFT")  # HIST + ORI ≠ validé

    def test_rec_entries_are_private_drafts(self):
        for n in self.doc["nodes"]:
            if n["provenance"]["restitution"] == "REC":
                self.assertEqual(n["validationStatus"], "DRAFT")
            self.assertEqual(n["visibility"], "PRIVATE")
            self.assertFalse(n["publicLinkAllowed"])
            self.assertFalse(n["qrAllowed"])

    def test_raw_text_preserved(self):
        raw = self.nodes["RISS-B008"]["raw"]
        self.assertIn("### RISS-B008 — Entrée fictive B huit", raw["text"])
        self.assertIn("- Relations candidates : B001,W,AA.", raw["text"])
        self.assertEqual(raw["source"]["file"], "LOT_FICTIF_01.md")

    def test_b008_w_suspended_with_trace(self):
        r = self.rels[("RISS-B008", "W")]
        self.assertFalse(r["active"])
        self.assertEqual(r["suspension"]["decision"], "L7")
        self.assertTrue(self.rels[("RISS-B008", "AA")]["active"])
        self.assertEqual(self.doc["stats"]["relationsSuspended"], 1)

    def test_c008_x008_reconciliation_not_destructive(self):
        self.assertIn("RISS-C008", self.nodes)
        self.assertEqual(self.nodes["RISS-C008"]["aliases"],
                         [{"id": "RISS-X008", "kind": "COLLISION_CANDIDATE", "decision": "L5"}])
        rec = self.doc["reconciliation"][0]
        self.assertEqual(rec["status"], "CANDIDATE_NOT_MERGED")

    def test_proposals_are_distinct_nodes(self):
        for p in self.doc["proposals"]:
            if p["id"].startswith("INV-"):
                continue  # pistes d'investigation : test dédié
            self.assertEqual(p["nodeType"], "proposition")
            self.assertEqual(p["provenance"]["origin"], "ORI")
            self.assertEqual(p["epistemicStatus"], "PL")
            self.assertEqual(p["validationStatus"], "DRAFT")
            self.assertEqual(p["formulation"], "PARAPHRASE")
            self.assertEqual(sorted(p["requiredReviews"]), ["ETHICAL", "LEGAL", "SCIENTIFIC"])
        self.assertNotIn("RISS-PROP-LOT-91-001", self.nodes)

    def test_target_kinds_and_candidate_mapping(self):
        self.assertEqual(self.rels[("RISS-B001", "B008")]["targetKind"], "entry")
        self.assertEqual(self.rels[("RISS-B001", "AB")]["targetKind"], "domain")
        self.assertEqual(self.rels[("RISS-B001", "AP")]["targetDomainStatus"], "PROPOSED_NOT_VALIDATED")
        for r in self.doc["relations"]:
            self.assertEqual((r["converterStatus"], r["validationStatus"], r["epistemicStatus"]),
                             ("CANDIDATE", "DRAFT", "HYP"))

    def test_cross_lot_references(self):
        self.assertEqual(self.rels[("RISS-B001", "E001")]["resolution"], "RESOLVED")
        _, alone = convert(LOT1)
        rel = next(r for r in alone["relations"] if r["rawTarget"] == "E001")
        self.assertEqual(rel["resolution"], "PENDING_OTHER_LOT")  # conservé, jamais supprimé

    def test_idempotent_output(self):
        _, a = run(LOT1, LOT2)
        _, b = run(LOT1, LOT2)
        self.assertEqual(a, b)
        self.assertEqual(json.loads(a)["contentHash"], self.doc["contentHash"])

    def test_legacy_cli_and_errors(self):
        with tempfile.TemporaryDirectory() as d:
            src = Path(d, "lot.md")
            src.write_text(LEGACY, encoding="utf-8")
            code, raw = run(src, "LEGACY_OUT")
        doc = json.loads(raw)
        self.assertEqual(code, 1)
        msgs = [i["msg"] for i in doc["issues"]]
        self.assertTrue(any("code de provenance inconnu XYZ" in m for m in msgs))
        self.assertTrue(any("QQQ : cible non reconnue" in m for m in msgs))
        self.assertTrue(any("statut brut « fictif »" in m for m in msgs))


DECLARED_BAD = """# LOT FICTIF 94
## Domaine I — Transactions financières

### RISS-I010 — Entrée fictive
- Provenance : REC,IA.
- Définition de travail : Texte fictif.
- Relations candidates : I.
- Statut : inventorié, à documenter et à relire.
- Origine : ORI.
- Validation : VALIDATED.
- Statut épistémique : FE.
"""


class ExplicitAxesAndTableProposalsTest(unittest.TestCase):
    """Format LOT 03 : axes explicites et propositions en tableau (rétrocompatible)."""

    @classmethod
    def setUpClass(cls):
        cls.code, cls.doc = convert(LOT1, LOT2, LOT3)
        cls.nodes = {n["id"]: n for n in cls.doc["nodes"]}
        cls.props = {p["id"]: p for p in cls.doc["proposals"]}

    def test_consistent_declared_axes_accepted(self):
        self.assertEqual(self.code, 0)
        i1, i2 = self.nodes["RISS-I001"], self.nodes["RISS-I002"]
        self.assertEqual(i1["declaredAxes"], {"origin": "IA", "restitution": "REC",
                                              "validationStatus": "DRAFT", "epistemicStatus": "INV"})
        self.assertEqual(i2["provenance"]["origin"], "ORI")
        self.assertEqual(i2["validationStatus"], "DRAFT")

    def test_schema_validation_with_new_format(self):
        try:
            import jsonschema
        except ImportError:  # pragma: no cover
            self.skipTest("jsonschema non installé")
        schema = json.loads(SCHEMA.read_text(encoding="utf-8"))
        jsonschema.validate(self.doc, schema, cls=jsonschema.Draft202012Validator)

    def test_table_proposals_keep_working_ids_and_links(self):
        p = self.props["PL-LOT93-01"]
        self.assertEqual(p["relatedEntries"], ["RISS-I001", "RISS-B001"])
        self.assertEqual(p["relatedDomains"], ["AE"])
        self.assertEqual(p["relatedEntriesStatus"], "CANDIDATE")
        self.assertEqual(p["provenance"]["restitution"], "REC")
        self.assertEqual((p["epistemicStatus"], p["validationStatus"]), ("PL", "DRAFT"))
        self.assertIn("| PL-LOT93-01 |", p["raw"]["text"])
        msgs = [i["msg"] for i in self.doc["issues"]]
        self.assertTrue(any("PL-LOT93-02 → I999" in m for m in msgs))

    def test_bullets_with_working_ids_and_links(self):
        pl = self.props["PL-LOT92-01"]
        self.assertEqual(pl["nodeType"], "proposition")
        self.assertEqual(pl["epistemicStatus"], "PL")
        self.assertEqual(pl["relatedEntries"], ["RISS-E001", "RISS-B001"])
        self.assertEqual(pl["provenance"]["restitution"], "REC")
        inv = self.props["INV-LOT92-01"]
        self.assertEqual((inv["nodeType"], inv["epistemicStatus"], inv["validationStatus"]),
                         ("investigation", "INV", "DRAFT"))
        self.assertEqual(inv["relatedEntries"], ["RISS-E001"])

    def test_em_dash_bullets_and_notes(self):
        p = self.props["PL-LOT92-02"]
        self.assertEqual(p["relatedEntries"], ["RISS-E001"])
        self.assertEqual(p["provenance"]["restitution"], "HIST")  # restitution propre à la puce
        self.assertEqual(self.props["PL-LOT92-01"]["provenance"]["restitution"], "REC")
        self.assertFalse(any("Note fictive" in x["text"] for x in self.doc["proposals"]))
        self.assertTrue(any("Note fictive" in n["text"] for n in self.doc["sectionNotes"]))

    def test_bullet_proposals_unchanged(self):
        self.assertIn("RISS-PROP-LOT-91-001", self.props)
        self.assertEqual(self.props["RISS-PROP-LOT-91-001"]["relatedEntriesStatus"], "TO_LINK_MANUALLY")

    def test_inconsistent_or_promoting_declarations_are_errors(self):
        with tempfile.TemporaryDirectory() as d:
            src = Path(d, "lot.md")
            src.write_text(DECLARED_BAD, encoding="utf-8")
            code, raw = run(src)
        doc = json.loads(raw)
        msgs = [i["msg"] for i in doc["issues"] if i["level"] == "error"]
        self.assertEqual(code, 1)
        self.assertTrue(any("origin déclaré ORI ≠ IA" in m for m in msgs))
        self.assertTrue(any("validation déclarée VALIDATED refusée" in m for m in msgs))
        self.assertTrue(any("FE ne peut pas être déclaré" in m for m in msgs))
        node = doc["nodes"][0]
        self.assertEqual(node["validationStatus"], "DRAFT")
        self.assertNotEqual(node["epistemicStatus"], "FE")


class LotV04FormatsTest(unittest.TestCase):
    """Convertisseur 2.4 : formats des lots V0.2–V0.4 (sections sans libellé, axes composites, extensions)."""

    @classmethod
    def setUpClass(cls):
        cls.code, cls.doc = convert(LOT4)
        cls.nodes = {n["id"]: n for n in cls.doc["nodes"]}
        cls.msgs = [i["msg"] for i in cls.doc["issues"]]

    def test_no_blocking_error_and_schema_v03(self):
        self.assertEqual(self.code, 0, self.msgs)
        self.assertEqual(self.doc["schemaVersion"], "0.3.0")
        self.assertEqual(self.doc["converterVersion"], "2.4.0")
        try:
            import jsonschema
        except ImportError:
            self.skipTest("jsonschema absent")
        jsonschema.validate(self.doc, json.loads(SCHEMA.read_text(encoding="utf-8")))

    def test_section_without_label(self):
        self.assertEqual(self.nodes["RISS-AH901"]["domain"], "AH")
        dom = next(d for d in self.doc["domains"] if d["code"] == "AH")
        self.assertIsNone(dom["labelInLot"])
        self.assertFalse(any("hors de sa section" in m for m in self.msgs))
        self.assertFalse(any("domaine AH" in m and "libellé" in m for m in self.msgs))

    def test_annotated_axis_keeps_annotation(self):
        n = self.nodes["RISS-A901"]
        self.assertEqual(n["declaredAxes"]["origin"], "ORI")
        self.assertEqual(n["provenance"]["origin"], "ORI")
        self.assertIn("attribution de travail issue de V0.1", n["fieldNotes"]["declaredOrigin"])

    def test_composite_origin_line(self):
        n = self.nodes["RISS-A902"]
        self.assertEqual(n["declaredAxes"], {"origin": "IA", "restitution": "REC",
                                             "validationStatus": "DRAFT", "epistemicStatus": "INV"})

    def test_composite_provenance_with_note(self):
        n = self.nodes["RISS-AH901"]
        self.assertEqual(n["provenance"]["origin"], "IA")
        self.assertEqual(n["provenance"]["restitution"], "REC")
        self.assertEqual(n["declaredAxes"]["epistemicStatus"], "INV")
        self.assertIn("Orientation fondatrice ORI distincte de cet intitulé fictif", n["fieldNotes"]["provenance"])
        # La note ne change pas l'origine : aucune inférence ORI.
        self.assertNotEqual(n["provenance"]["origin"], "ORI")
        self.assertEqual(n["validationStatus"], "DRAFT")
        self.assertEqual(n["visibility"], "PRIVATE")

    def test_composite_status_kept_as_note(self):
        n = self.nodes["RISS-AH902"]
        self.assertEqual(n["statusRaw"], "inventorié, à documenter et à relire")
        self.assertEqual(n["fieldNotes"]["status"], ["RELATED_TO/HYP/CANDIDATE, non causal"])
        self.assertEqual(n["epistemicStatus"], "INV")

    def test_free_status_uses_declared_axes_without_promotion(self):
        n = self.nodes["RISS-AH901"]
        self.assertEqual(n["epistemicStatus"], "INV")
        self.assertFalse(any("RISS-AH901 : statut brut" in m and "INC/DRAFT" in m for m in self.msgs))

    def test_extensions_kept_verbatim_with_keys(self):
        ext = {e["label"]: e for e in self.nodes["RISS-A901"]["extensions"]}
        self.assertEqual(ext["HISTORY"]["keys"], ["HISTORY"])
        self.assertEqual(ext["PNRE / RPNR"]["keys"], ["PNRE", "RPNR"])
        self.assertEqual(ext["TCC / sources à consulter"]["keys"], ["TCC", "SOURCES"])
        self.assertEqual(ext["PNRE / RPNR"]["text"], "candidat fictif, aucun seuil.")
        a902 = {e["label"]: e for e in self.nodes["RISS-A902"]["extensions"]}
        self.assertEqual(a902["CONVERGENCE / divergence"]["keys"], ["CONVERGENCE_DIVERGENT"])
        self.assertEqual(a902["Champ fictif non catalogué"]["keys"], [])
        self.assertTrue(any("champ inconnu « Champ fictif non catalogué »" in m for m in self.msgs))
        self.assertEqual(self.doc["stats"]["extensions"]["PRUC"], 1)
        self.assertIn("HISTORY : Texte d’extension fictif.", self.nodes["RISS-A901"]["raw"]["text"])

    def test_file_version_prevails_over_header(self):
        lot = self.doc["lots"][0]
        self.assertEqual((lot["lotVersion"], lot["fileVersion"], lot["headerVersion"]), ("V0.4", "V0.4", "V0.2"))
        self.assertTrue(any("version du fichier V0.4 ≠ version de l’en-tête V0.2" in m for m in self.msgs))

    def test_same_lot_twice_is_refused(self):
        with tempfile.TemporaryDirectory() as d:
            copy = Path(d, "LOT_FICTIF_04_V0.3.md")
            copy.write_text(LOT4.read_text(encoding="utf-8"), encoding="utf-8")
            code, doc = convert(LOT4, copy)
        self.assertEqual(code, 1)
        self.assertTrue(any("une seule version active par lot" in i["msg"] for i in doc["issues"]))

    def test_older_formats_still_valid_against_v02_contract_fields(self):
        code, doc = convert(LOT1, LOT2, LOT3)
        self.assertEqual(code, 0)
        self.assertTrue(all("extensions" not in n for n in doc["nodes"]))


class NoPrivateCorpusLeakTest(unittest.TestCase):
    """L9 : aucun lot réel, JSON réel ni export dans les fichiers suivis par Git."""

    def test_tracked_files_contain_no_private_corpus(self):
        p = subprocess.run(["git", "-C", str(ROOT), "ls-files"], capture_output=True, text=True)
        if p.returncode != 0:
            self.skipTest("dépôt Git indisponible")
        tracked = p.stdout.splitlines()
        for f in tracked:
            name = Path(f).name
            self.assertFalse(name.startswith("RISS_CORPUS_LOT"), f)
            self.assertFalse(f.startswith("data/imports/") and name != ".gitkeep", f)
            self.assertFalse(f.startswith("data/exports/") and name != ".gitkeep", f)
            if f.endswith(".md") and f.startswith("tests/corpus/fixtures/"):
                self.assertIn("FICTIVES", (ROOT / f).read_text(encoding="utf-8"), f)


if __name__ == "__main__":
    unittest.main()
