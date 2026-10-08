"""Bake guide callouts into deterministic screenshot files.

The output is a complete image. The browser only chooses the desktop or mobile
file; it never draws or positions an annotation at runtime.
"""

from __future__ import annotations

import argparse
import math
from pathlib import Path
from typing import Iterable

from PIL import Image, ImageDraw, ImageFont


ACCENT = (214, 102, 52)
WHITE = (255, 255, 255)


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--source-mobile", type=Path, required=True)
    parser.add_argument("--source-desktop", type=Path, required=True)
    parser.add_argument("--output-dir", type=Path, required=True)
    parser.add_argument("--prefix", default="01-izin-kamera-lokasi")
    parser.add_argument(
        "--permission-output-dir",
        type=Path,
        help="Also create illustrative camera/location permission-dialog images.",
    )
    parser.add_argument(
        "--extended-output-dir",
        type=Path,
        help="Create the remaining Absensi guide step images from captured page areas.",
    )
    parser.add_argument("--camera-source-mobile", type=Path)
    parser.add_argument("--camera-source-desktop", type=Path)
    parser.add_argument("--actions-source-mobile", type=Path)
    parser.add_argument("--actions-source-desktop", type=Path)
    parser.add_argument("--history-source-mobile", type=Path)
    parser.add_argument("--history-source-desktop", type=Path)
    return parser.parse_args()


def font_candidates() -> Iterable[Path]:
    yield Path("C:/Windows/Fonts/seguisb.ttf")
    yield Path("C:/Windows/Fonts/arialbd.ttf")
    yield Path("/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf")


def load_font(size: int) -> ImageFont.FreeTypeFont | ImageFont.ImageFont:
    for path in font_candidates():
        if path.exists():
            return ImageFont.truetype(str(path), size=size)
    return ImageFont.load_default()


def point_from_normalized(image: Image.Image, point: tuple[float, float]) -> tuple[int, int]:
    return round(image.width * point[0]), round(image.height * point[1])


def box_from_normalized(
    image: Image.Image, box: tuple[float, float, float, float]
) -> tuple[int, int, int, int]:
    x, y = point_from_normalized(image, (box[0], box[1]))
    width, height = round(image.width * box[2]), round(image.height * box[3])
    return x, y, x + width, y + height


def draw_arrow(
    draw: ImageDraw.ImageDraw, start: tuple[int, int], end: tuple[int, int], width: int
) -> None:
    draw.line((start, end), fill=ACCENT, width=width)
    angle = math.atan2(end[1] - start[1], end[0] - start[0])
    head = max(10, width * 4)
    left = (
        end[0] - head * math.cos(angle - math.pi / 6),
        end[1] - head * math.sin(angle - math.pi / 6),
    )
    right = (
        end[0] - head * math.cos(angle + math.pi / 6),
        end[1] - head * math.sin(angle + math.pi / 6),
    )
    draw.polygon((end, left, right), fill=ACCENT)


def bake_callout(
    source: Path,
    destination: Path,
    target: tuple[float, float, float, float],
    label_position: tuple[float, float],
    label: str,
) -> None:
    image = Image.open(source).convert("RGB")
    draw = ImageDraw.Draw(image)
    target_box = box_from_normalized(image, target)
    stroke = max(3, round(min(image.width, image.height) / 180))
    draw.rounded_rectangle(target_box, radius=stroke * 2, outline=ACCENT, width=stroke)

    font_size = max(14, round(min(image.width, image.height) / 30))
    font = load_font(font_size)
    label_x, label_y = point_from_normalized(image, label_position)
    text_box = draw.textbbox((0, 0), label, font=font)
    padding_x, padding_y = font_size, round(font_size * 0.55)
    label_width = text_box[2] - text_box[0] + padding_x * 2
    label_height = text_box[3] - text_box[1] + padding_y * 2
    label_x = min(label_x, image.width - label_width - stroke)
    label_y = min(label_y, image.height - label_height - stroke)
    label_box = (label_x, label_y, label_x + label_width, label_y + label_height)
    draw.rounded_rectangle(label_box, radius=stroke * 2, fill=ACCENT)
    draw.text(
        (label_x + padding_x, label_y + padding_y - text_box[1]),
        label,
        fill=WHITE,
        font=font,
    )

    anchor = (target_box[2], target_box[1])
    arrow_start = (label_box[0], label_box[3] // 2 + label_box[1] // 2)
    draw_arrow(draw, arrow_start, anchor, stroke)
    destination.parent.mkdir(parents=True, exist_ok=True)
    image.save(destination, format="PNG", optimize=True)


def bake_annotation(
    source: Path,
    destination: Path,
    target: tuple[float, float, float, float],
    label_position: tuple[float, float],
) -> None:
    bake_callout(source, destination, target, label_position, "Area foto webcam")


def wrap_text(draw: ImageDraw.ImageDraw, text: str, font: ImageFont.ImageFont, max_width: int) -> str:
    words = text.split()
    lines: list[str] = []
    current = ""
    for word in words:
        candidate = f"{current} {word}".strip()
        if current and draw.textlength(candidate, font=font) > max_width:
            lines.append(current)
            current = word
        else:
            current = candidate
    if current:
        lines.append(current)
    return "\n".join(lines)


def bake_permission_dialog(
    source: Path,
    destination: Path,
    permission: str,
    request_text: str,
) -> None:
    image = Image.open(source).convert("RGB")
    draw = ImageDraw.Draw(image)
    margin = max(16, round(image.width * 0.04))
    card_width = min(round(image.width * 0.78), 520)
    card_height = max(190, round(image.height * 0.28))
    card_x = image.width - card_width - margin
    card_y = max(margin, round(image.height * 0.08))
    shadow = (0, 0, 0)
    draw.rounded_rectangle(
        (card_x + 6, card_y + 8, card_x + card_width + 6, card_y + card_height + 8),
        radius=16,
        fill=shadow,
    )
    draw.rounded_rectangle(
        (card_x, card_y, card_x + card_width, card_y + card_height),
        radius=16,
        fill=(255, 255, 255),
        outline=(217, 226, 225),
        width=2,
    )

    title_font = load_font(max(17, round(card_width / 23)))
    body_font = load_font(max(13, round(card_width / 33)))
    small_font = load_font(max(11, round(card_width / 42)))
    padding = max(16, round(card_width * 0.06))
    draw.text((card_x + padding, card_y + padding), "Contoh dialog izin browser", fill=ACCENT, font=small_font)
    draw.text((card_x + padding, card_y + padding + 28), f"Izinkan {permission}?", fill=(31, 41, 51), font=title_font)
    body = wrap_text(draw, request_text, body_font, card_width - padding * 2)
    body_y = card_y + padding + 70
    draw.multiline_text((card_x + padding, body_y), body, fill=(102, 115, 127), font=body_font, spacing=6)

    button_y = card_y + card_height - max(48, round(card_height * 0.22))
    allow_width = max(95, round(card_width * 0.25))
    allow_box = (card_x + card_width - padding - allow_width, button_y, card_x + card_width - padding, button_y + 36)
    draw.rounded_rectangle(allow_box, radius=8, fill=ACCENT)
    allow_font = load_font(max(13, round(card_width / 34)))
    allow_text = "Izinkan"
    text_width = draw.textlength(allow_text, font=allow_font)
    draw.text((allow_box[0] + (allow_width - text_width) / 2, button_y + 8), allow_text, fill=WHITE, font=allow_font)
    draw.text((card_x + padding, button_y + 8), "Blokir", fill=(102, 115, 127), font=allow_font)

    destination.parent.mkdir(parents=True, exist_ok=True)
    image.save(destination, format="PNG", optimize=True)


def bake_extended_steps(args: argparse.Namespace) -> None:
    sources = {
        "01-buka-absensi": (args.source_mobile, args.source_desktop),
        "05-ambil-foto": (args.camera_source_mobile, args.camera_source_desktop),
        "06-pilih-jenis-absensi": (args.actions_source_mobile, args.actions_source_desktop),
        "07-tunggu-konfirmasi": (args.actions_source_mobile, args.actions_source_desktop),
        "08-riwayat-absensi": (args.history_source_mobile, args.history_source_desktop),
    }
    definitions = {
        "01-buka-absensi": ((0.06, 0.28, 0.67, 0.10), (0.48, 0.20), "Judul halaman Absensi"),
        "05-ambil-foto": ((0.13, 0.65, 0.28, 0.04), (0.08, 0.57), "Pilih Ambil Foto"),
        "06-pilih-jenis-absensi": ((0.13, 0.51, 0.74, 0.13), (0.08, 0.41), "Pilih jenis absensi"),
        "07-tunggu-konfirmasi": ((0.14, 0.64, 0.72, 0.06), (0.08, 0.56), "Tunggu konfirmasi"),
        "08-riwayat-absensi": ((0.08, 0.52, 0.84, 0.35), (0.08, 0.42), "Riwayat absensi"),
    }
    desktop_definitions = {
        "01-buka-absensi": ((0.22, 0.22, 0.32, 0.09), (0.52, 0.14), "Judul halaman Absensi"),
        "05-ambil-foto": ((0.36, 0.57, 0.08, 0.04), (0.43, 0.47), "Pilih Ambil Foto"),
        "06-pilih-jenis-absensi": ((0.24, 0.49, 0.40, 0.06), (0.45, 0.40), "Pilih jenis absensi"),
        "07-tunggu-konfirmasi": ((0.26, 0.55, 0.38, 0.04), (0.50, 0.44), "Tunggu konfirmasi"),
        "08-riwayat-absensi": ((0.23, 0.80, 0.74, 0.20), (0.68, 0.64), "Riwayat absensi"),
    }
    required = [path for pair in sources.values() for path in pair]
    missing = [path for path in required if path is None or not path.exists()]
    if missing:
        raise FileNotFoundError("Sumber screenshot langkah Absensi tidak ditemukan: " + ", ".join(map(str, missing)))

    for step, (mobile_source, desktop_source) in sources.items():
        mobile_target, mobile_label_position, label = definitions[step]
        desktop_target, desktop_label_position, _ = desktop_definitions[step]
        bake_callout(
            mobile_source,
            args.extended_output_dir / f"{step}.mobile.png",
            mobile_target,
            mobile_label_position,
            label,
        )
        bake_callout(
            desktop_source,
            args.extended_output_dir / f"{step}.desktop.png",
            desktop_target,
            desktop_label_position,
            label,
        )


def main() -> None:
    args = parse_args()
    bake_annotation(
        args.source_mobile,
        args.output_dir / f"{args.prefix}.mobile.png",
        target=(0.133, 0.317, 0.733, 0.252),
        label_position=(0.43, 0.24),
    )
    bake_annotation(
        args.source_desktop,
        args.output_dir / f"{args.prefix}.desktop.png",
        target=(0.314, 0.396, 0.249, 0.301),
        label_position=(0.57, 0.36),
    )
    if args.permission_output_dir:
        for variant, source in (("mobile", args.source_mobile), ("desktop", args.source_desktop)):
            bake_permission_dialog(
                source,
                args.permission_output_dir / f"02-izin-kamera.{variant}.png",
                "kamera",
                "panel.koperasi-ppt.com ingin menggunakan kamera perangkat.",
            )
            bake_permission_dialog(
                source,
                args.permission_output_dir / f"03-izin-lokasi.{variant}.png",
                "lokasi",
                "panel.koperasi-ppt.com ingin mengetahui lokasi perangkat.",
            )
    if args.extended_output_dir:
        bake_extended_steps(args)


if __name__ == "__main__":
    main()
