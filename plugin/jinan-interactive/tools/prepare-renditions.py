"""Build responsive WebP copies of the local WordPress media used in a saved page."""
import argparse
import hashlib
import json
import re
import tempfile
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import unquote, urlsplit

from PIL import Image, ImageOps


class PageImages(HTMLParser):
    def __init__(self):
        super().__init__()
        self.sources = set()
        self.shapes = {}
        self.covers = {}
        self.stack = []

    def handle_starttag(self, tag, attributes):
        attrs = dict(attributes)
        if tag == "img":
            src = attrs.get("data-jinan-source") or attrs.get("src", "")
            self.sources.add(src)
            parents = {c for _, names in self.stack for c in names}
            is_cover = "studio-project-cover" in attrs.get("class", "").split() or "atelier-tour-cover" in parents
            if is_cover or "studio-card" in parents:
                self.covers[src] = max(self.covers.get(src, 0), 2560 if is_cover else 1920)
            shape = ("hero" if "atelier-plate" in parents else "service" if "atelier-service-photo" in parents
                     else "card" if "atelier-portfolio" in parents and "studio-frame" in parents else "consult" if "consult-project" in parents else "")
            if shape:
                self.shapes.setdefault(unquote(urlsplit(src).path.split("/uploads/")[-1]), set()).add(shape)
        if tag not in {"area","base","br","col","embed","hr","img","input","link","meta","param","source","track","wbr"}:
            self.stack.append((tag, attrs.get("class","").split()))

    def handle_endtag(self, tag):
        for i in range(len(self.stack)-1,-1,-1):
            if self.stack[i][0] == tag:
                del self.stack[i:]
                break


def prepare(uploads, html):
    parser = PageImages()
    parser.feed(html.read_text(encoding="utf-8-sig"))
    sources = {unquote(urlsplit(src).path.split("/uploads/", 1)[1])
               for src in parser.sources if "/uploads/" in urlsplit(src).path}
    sources.update({"2025/04/arabesque-768x512.webp", "2025/04/arabesque-300x200.webp"})
    target = uploads / "jinan-atelier/renditions"
    target.mkdir(parents=True, exist_ok=True)
    manifest_path = target / "manifest.json"
    manifest = json.loads(manifest_path.read_text(encoding="utf-8")) if manifest_path.exists() else {}
    for relative in sorted(sources):
        path = (uploads / relative).resolve()
        if not path.is_relative_to(uploads) or not path.is_file() or relative.startswith("jinan-atelier/renditions/"):
            continue
        original = path.with_name(re.sub(r"-\d+x\d+$", "", path.stem) + path.suffix)
        with Image.open(path) as displayed:
            ratio = displayed.width / displayed.height
        source = path
        if original.is_file():
            with Image.open(original) as master:
                if abs((master.width / master.height) / ratio - 1) < 0.015:
                    source = original
        stamp = hashlib.sha256(source.read_bytes()).hexdigest()[:18]
        with Image.open(source) as master:
            image = ImageOps.exif_transpose(master)
            widths = sorted({min(image.width, w) for w in (128, 224, 360, 480, 640, 800, 1024, 1440, 1920)})
            variants = {}
            for width in widths:
                label = "arabesque-" if source.stem.startswith("arabesque") else ""
                name = f"{label}{stamp}-q72-{width}.webp"
                dest = target / name
                if not dest.exists():
                    scaled = image.resize((width, max(1, round(width * image.height / image.width))), Image.Resampling.LANCZOS)
                    tmp = dest.with_suffix(".tmp")
                    scaled.save(tmp, format="WEBP", quality=72, method=4)
                    tmp.replace(dest)
                variants[width] = name
        manifest[relative] = variants
        manifest[source.relative_to(uploads).as_posix()] = variants
        frames = {"hero": {"portrait": (2,3)}, "card": {"square": (1,1)},
                  "service": {"square": (1,1)}, "consult": {"landscape": (4,3)}}
        shapes = {label: ratio for role in parser.shapes.get(relative, ()) for label, ratio in frames[role].items()}
        for label, (x,y) in shapes.items():
            sizes = {}
            limit = max(1, min(image.width, image.height*x//y))
            for width in sorted({min(w,limit) for w in (192,360,540,800,1080)}):
                name = f"{stamp}-{label}-q72-{width}.webp"
                dest = target / name
                if not dest.exists():
                    crop = ImageOps.fit(image, (width,max(1,round(width*y/x))), Image.Resampling.LANCZOS, centering=(0.5,0.4))
                    tmp = dest.with_suffix(".tmp")
                    crop.save(tmp, format="WEBP", quality=72, method=4)
                    tmp.replace(dest)
                sizes[width] = name
            manifest[relative+"#"+label] = sizes
            manifest[source.relative_to(uploads).as_posix()+"#"+label] = sizes
    tmp = target / "manifest.tmp"
    tmp.write_text(json.dumps(manifest, separators=(",", ":")), encoding="utf-8")
    tmp.replace(target / "manifest.json")
    print(f"{len(manifest)} media paths have responsive copies.")


def prepare_covers(uploads, html, target=None):
    """Keep the original composition, with separate AVIF sources for modern browsers."""
    target = target or uploads / "jinan-atelier/renditions"
    target.mkdir(parents=True, exist_ok=True)
    manifest = target / "covers.json"
    entries = json.loads(manifest.read_text(encoding="utf-8")) if manifest.exists() else {}
    masters = {}
    for page in sorted(html.glob("*.html")) if html.is_dir() else [html]:
        parser = PageImages()
        parser.feed(page.read_text(encoding="utf-8-sig"))
        for url, limit in parser.covers.items():
            path = unquote(urlsplit(url).path)
            if "/uploads/" not in path:
                continue
            relative = path.split("/uploads/", 1)[1]
            visible = (uploads / relative).resolve()
            if not visible.is_relative_to(uploads) or not visible.is_file() or visible.suffix.lower() not in {".webp", ".jpg", ".jpeg", ".png"}:
                continue
            with Image.open(visible) as img:
                aspect = img.width / img.height
            # A hard-cropped WordPress image must keep its own framing.
            original = visible.with_name(re.sub(r"-(?:\d+x\d+|scaled)$", "", visible.stem) + visible.suffix)
            source = visible
            if original != visible and original.is_file():
                with Image.open(original) as img:
                    if abs(img.width / img.height / aspect - 1) < .012:
                        source = original
            aliases = masters.setdefault(source, {})
            aliases[relative] = max(aliases.get(relative, 0), limit)
    for source, aliases in masters.items():
        stamp = hashlib.sha256(source.read_bytes()).hexdigest()[:18]
        with Image.open(source) as opened:
            if getattr(opened, "is_animated", False):
                continue
            master = ImageOps.exif_transpose(opened)
            widths = sorted({min(width, master.width, max(aliases.values())) for width in (360, 480, 640, 720, 800, 1024, 1440, 1920, 2560)})
            prefix = f"{stamp}-a60"
            for width in widths:
                output = target / f"{prefix}-{width}.avif"
                if output.exists():
                    continue
                scaled = master.resize((width, max(1, round(width * master.height / master.width))), Image.Resampling.LANCZOS)
                with tempfile.NamedTemporaryFile(dir=target, suffix=".tmp", delete=False) as tmp:
                    temp = Path(tmp.name)
                try:
                    scaled.save(temp, format="AVIF", quality=60, speed=7, max_threads=2, icc_profile=master.info.get("icc_profile"))
                    temp.replace(output)
                finally:
                    temp.unlink(missing_ok=True)
        for key, limit in aliases.items():
            entries[key] = [prefix, [width for width in widths if width <= limit]]
    with tempfile.NamedTemporaryFile(dir=target, mode="w", encoding="utf-8", delete=False) as tmp:
        json.dump(entries, tmp, separators=(",", ":"))
    Path(tmp.name).replace(manifest)
    print(f"{len(masters)} photographs prepared; {len(entries)} media paths indexed.")


if __name__ == "__main__":
    cli = argparse.ArgumentParser(description=__doc__)
    cli.add_argument("uploads", type=Path)
    cli.add_argument("html", type=Path)
    cli.add_argument("--covers", action="store_true", help="Prepare AVIF covers from a saved page or a directory of pages")
    cli.add_argument("--cover-output", type=Path, help="Write AVIF covers and their manifest to a separate directory")
    args = cli.parse_args()
    if args.covers:
        prepare_covers(args.uploads.resolve(), args.html, args.cover_output)
    else:
        prepare(args.uploads.resolve(), args.html)
