"""Bake current-app screenshots and a checksum manifest from a capture map.

Sources must be screenshots of the running application. This helper adds only
the guide callout; it does not draw or replace application UI.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import math
from pathlib import Path
from typing import Any

from PIL import Image, ImageDraw, ImageFont


ROOT = Path(__file__).resolve().parents[3]
ACCENT = (214, 102, 52)
WHITE = (255, 255, 255)


def font(size: int) -> ImageFont.FreeTypeFont | ImageFont.ImageFont:
    candidates = (
        Path("/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"),
        Path("C:/Windows/Fonts/seguisb.ttf"),
        Path("C:/Windows/Fonts/arialbd.ttf"),
    )
    for candidate in candidates:
        if candidate.exists():
            return ImageFont.truetype(str(candidate), size=size)
    return ImageFont.load_default()


def draw_arrow(draw: ImageDraw.ImageDraw, start: tuple[int, int], end: tuple[int, int], width: int) -> None:
    draw.line((start, end), fill=ACCENT, width=width)
    angle = math.atan2(end[1] - start[1], end[0] - start[0])
    head = max(10, width * 4)
    left = (end[0] - head * math.cos(angle - math.pi / 6), end[1] - head * math.sin(angle - math.pi / 6))
    right = (end[0] - head * math.cos(angle + math.pi / 6), end[1] - head * math.sin(angle + math.pi / 6))
    draw.polygon((end, left, right), fill=ACCENT)


def bake(source: Path, destination: Path, expected: dict[str, int], target: list[float], label_pos: list[float], label: str) -> None:
    image = Image.open(source).convert("RGB")
    if image.size != (expected["width"], expected["height"]):
        raise ValueError(f"Ukuran screenshot {source} adalah {image.size}, seharusnya {(expected['width'], expected['height'])}")
    if len(target) != 4 or len(label_pos) != 2 or any(value < 0 or value > 1 for value in target + label_pos):
        raise ValueError(f"Koordinat anotasi di luar rentang 0..1 untuk {source}")

    draw = ImageDraw.Draw(image)
    x, y, width, height = target
    box = (round(image.width * x), round(image.height * y), round(image.width * (x + width)), round(image.height * (y + height)))
    stroke = max(3, round(min(image.width, image.height) / 180))
    draw.rounded_rectangle(box, radius=stroke * 2, outline=ACCENT, width=stroke)

    label_font = font(max(14, round(min(image.width, image.height) / 30)))
    bounds = draw.textbbox((0, 0), label, font=label_font)
    padding_x = max(12, label_font.size // 2)
    padding_y = max(7, label_font.size // 4)
    label_width = bounds[2] - bounds[0] + padding_x * 2
    label_height = bounds[3] - bounds[1] + padding_y * 2
    label_x = min(round(image.width * label_pos[0]), image.width - label_width - stroke)
    label_y = min(round(image.height * label_pos[1]), image.height - label_height - stroke)
    label_box = (label_x, label_y, label_x + label_width, label_y + label_height)
    draw.rounded_rectangle(label_box, radius=stroke * 2, fill=ACCENT)
    draw.text((label_x + padding_x, label_y + padding_y - bounds[1]), label, fill=WHITE, font=label_font)

    start = ((label_box[0] + label_box[2]) // 2, (label_box[1] + label_box[3]) // 2)
    end = (box[0] + (box[2] - box[0]) // 2, box[1])
    draw_arrow(draw, start, end, stroke)
    destination.parent.mkdir(parents=True, exist_ok=True)
    image.save(destination, format="PNG", optimize=True)


def bake_guide(config: dict[str, Any], default_viewports: dict[str, Any]) -> int:
    guide_id = config["guide_id"]
    viewport_map = config.get("viewports", default_viewports)
    asset_dir = ROOT / "assets" / "guides" / guide_id
    manifest: dict[str, Any] = {
        "guide_id": guide_id,
        "method": "pillow-baked",
        "annotation_version": config.get("annotation_version", "2026-12-09.2"),
        "source_viewports": {name: f"{value['width']}x{value['height']}" for name, value in viewport_map.items()},
        "steps": {},
    }

    for step_id, step in config["steps"].items():
        variants: dict[str, Any] = {}
        for name, viewport in viewport_map.items():
            variant = step["variants"][name]
            source = ROOT / variant["source"]
            output = asset_dir / f"{step_id}.{name}.png"
            bake(source, output, viewport, variant["target"], variant["label_position"], step["target_label"])
            variants[name] = {
                "file": output.name,
                "width": viewport["width"],
                "height": viewport["height"],
                "sha256": hashlib.sha256(output.read_bytes()).hexdigest(),
            }
        manifest_step: dict[str, Any] = {"target_label": step["target_label"], "variants": variants}
        if step.get("source_note"):
            manifest_step["source_note"] = step["source_note"]
        manifest["steps"][step_id] = manifest_step

    manifest_path = asset_dir / "manifest.json"
    manifest_path.write_text(json.dumps(manifest, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    total = len(manifest["steps"]) * len(viewport_map)
    print(f"Baked {total} screenshots to {asset_dir}")
    print(f"Manifest: {manifest_path.relative_to(ROOT)}")
    return total


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("capture_map", type=Path)
    parser.add_argument("--ids", nargs="+", help="Bake only these guide IDs from a multi-guide capture map")
    args = parser.parse_args()
    config_path = args.capture_map if args.capture_map.is_absolute() else ROOT / args.capture_map
    config: dict[str, Any] = json.loads(config_path.read_text(encoding="utf-8"))
    viewport_map = config["viewports"]
    guides = config.get("guides")
    if guides is None:
        guides = [config]
    if args.ids:
        requested = set(args.ids)
        guides = [guide for guide in guides if guide.get("guide_id") in requested]
        missing = requested - {guide.get("guide_id") for guide in guides}
        if missing:
            parser.error("Unknown guide IDs: " + ", ".join(sorted(missing)))

    total = 0
    for guide in guides:
        total += bake_guide(guide, viewport_map)
    print(f"Baked {total} screenshots total")


if __name__ == "__main__":
    main()
