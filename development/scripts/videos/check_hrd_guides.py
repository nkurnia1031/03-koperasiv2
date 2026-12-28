#!/usr/bin/env python3
"""Run the pinned HyperFrames structural/runtime checks for HRD guide projects."""

from __future__ import annotations

import argparse
import json
import subprocess
from pathlib import Path


ROOT = Path(__file__).resolve().parents[3]
MANIFEST = ROOT / "development/Rencana/HRD-GUIDE-VIDEOS-V5-MANIFEST.json"
SUMMARY = ROOT / "development/test-results/hrd-guide-v5/hyperframes-checks-summary.json"


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--ids", nargs="+", help="Check only these manifest guide IDs")
    parser.add_argument("--snapshots", action="store_true", help="Persist screenshots from checked scenes")
    args = parser.parse_args()

    manifest = json.loads(MANIFEST.read_text(encoding="utf-8"))
    guides = manifest["guides"]
    if args.ids:
        requested = set(args.ids)
        guides = [guide for guide in guides if guide["id"] in requested]
        missing = requested - {guide["id"] for guide in guides}
        if missing:
            parser.error("Unknown guide IDs: " + ", ".join(sorted(missing)))

    previous = {}
    if args.ids and SUMMARY.is_file():
        previous = {
            row.get("id"): row
            for row in json.loads(SUMMARY.read_text(encoding="utf-8"))
            if row.get("id")
        }
    results = dict(previous)
    for guide in guides:
        project = ROOT / guide["project"]
        command = ["npx", "--yes", "--package=hyperframes@0.10.26", "--", "hyperframes", "check", "--json"]
        if args.snapshots:
            command.append("--snapshots")
        command.append(str(project))
        print(f"CHECK {guide['id']}", flush=True)
        result = subprocess.run(command, cwd=project, check=False, capture_output=True, text=True)
        try:
            report = json.loads(result.stdout)
        except json.JSONDecodeError:
            report = {"unparsed_stdout": result.stdout[-4000:]}
        row = {
            "id": guide["id"],
            "project": guide["project"],
            "exit_code": result.returncode,
            "report": report,
            "stderr_tail": result.stderr[-2000:],
        }
        results[guide["id"]] = row
        SUMMARY.parent.mkdir(parents=True, exist_ok=True)
        ordered = [results[item["id"]] for item in manifest["guides"] if item["id"] in results]
        SUMMARY.write_text(json.dumps(ordered, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
        print(
            f"RESULT {guide['id']} exit={result.returncode} ok={report.get('ok')} "
            f"errors={report.get('errors', report.get('error_count', 'see report'))}",
            flush=True,
        )
        if result.returncode:
            raise SystemExit(result.returncode)

    print(f"PASS {len(results)} projects recorded; summary={SUMMARY.relative_to(ROOT)}", flush=True)


if __name__ == "__main__":
    main()
