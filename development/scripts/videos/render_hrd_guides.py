#!/usr/bin/env python3
"""Render the V5 HRD guide catalog with the pinned HyperFrames CLI."""

from __future__ import annotations

import argparse
import hashlib
import json
import subprocess
from datetime import datetime, timezone
from pathlib import Path


ROOT = Path(__file__).resolve().parents[3]
MANIFEST = ROOT / "development/Rencana/HRD-GUIDE-VIDEOS-V5-MANIFEST.json"
STATUS = ROOT / "development/Rencana/HRD-GUIDE-VIDEOS-V5-RENDER-STATUS.json"


def output_is_valid(path: Path) -> bool:
    if not path.is_file() or path.stat().st_size < 100_000:
        return False
    probe = subprocess.run(
        [
            "ffprobe", "-v", "error", "-show_entries",
            "stream=codec_type,codec_name,width,height,r_frame_rate,sample_rate,channels",
            "-of", "json", str(path),
        ],
        check=False,
        capture_output=True,
        text=True,
    )
    if probe.returncode:
        return False
    streams = json.loads(probe.stdout).get("streams", [])
    video = next((row for row in streams if row.get("codec_type") == "video"), {})
    audio = next((row for row in streams if row.get("codec_type") == "audio"), {})
    return (
        video.get("codec_name") == "h264"
        and video.get("width") == 1920
        and video.get("height") == 1080
        and video.get("r_frame_rate") == "30/1"
        and audio.get("codec_name") == "aac"
        and audio.get("sample_rate") == "48000"
        and audio.get("channels") == 2
    )


def sha256(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def source_fingerprint(project: Path) -> str:
    digest = hashlib.sha256()
    inputs = [project / "index.html", *(project / "assets").rglob("*")]
    for path in sorted(item for item in inputs if item.is_file()):
        digest.update(path.relative_to(project).as_posix().encode("utf-8"))
        digest.update(b"\0")
        digest.update(path.read_bytes())
        digest.update(b"\0")
    return digest.hexdigest()


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--ids", nargs="+", help="Render only these manifest guide IDs")
    parser.add_argument("--skip-current", action="store_true", help="Skip only outputs recorded for the current project fingerprint")
    parser.add_argument("--workers", type=int, default=2, help="HyperFrames capture workers (default: 2)")
    args = parser.parse_args()

    manifest = json.loads(MANIFEST.read_text(encoding="utf-8"))
    guides = manifest["guides"]
    if args.ids:
        requested = set(args.ids)
        guides = [guide for guide in guides if guide["id"] in requested]
        found = {guide["id"] for guide in guides}
        missing = requested - found
        if missing:
            parser.error("Unknown guide IDs: " + ", ".join(sorted(missing)))

    if not guides:
        parser.error("No guide outputs selected")

    status = json.loads(STATUS.read_text(encoding="utf-8")) if STATUS.is_file() else {"guides": {}}
    records = status.setdefault("guides", {})

    for guide in guides:
        output = ROOT / guide["output"]
        project = ROOT / guide["project"]
        fingerprint = source_fingerprint(project)
        prior = records.get(guide["id"], {})
        if (
            args.skip_current
            and prior.get("source_sha256") == fingerprint
            and output.is_file()
            and prior.get("output_sha256") == sha256(output)
            and output_is_valid(output)
        ):
            print(f"SKIP current {guide['id']} -> {guide['output']}", flush=True)
            continue
        output.parent.mkdir(parents=True, exist_ok=True)
        command = [
            "npx", "--yes", "--package=hyperframes@0.10.26", "--",
            "hyperframes", "render", str(project),
            "--fps", str(manifest["fps"]), "--quality", "looks",
            "--workers", str(args.workers), "--no-browser-gpu",
            "--output", str(output),
        ]
        print(f"RENDER {guide['id']} -> {guide['output']}", flush=True)
        subprocess.run(command, cwd=project, check=True)
        if not output_is_valid(output):
            raise SystemExit(f"Rendered output failed the delivery profile: {output}")
        records[guide["id"]] = {
            "project": guide["project"],
            "output": guide["output"],
            "source_sha256": fingerprint,
            "output_sha256": sha256(output),
            "bytes": output.stat().st_size,
            "profile": "H.264 1920x1080 30fps + AAC stereo 48kHz",
            "hyperframes": "0.10.26",
            "rendered_at_utc": datetime.now(timezone.utc).isoformat(timespec="seconds"),
        }
        status["updated_at_utc"] = datetime.now(timezone.utc).isoformat(timespec="seconds")
        STATUS.write_text(json.dumps(status, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
        print(f"DONE {guide['id']} ({output.stat().st_size} bytes)", flush=True)


if __name__ == "__main__":
    main()
