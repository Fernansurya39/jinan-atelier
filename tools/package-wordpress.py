"""Build the dashboard theme ZIP and the complete Jinan staging code package."""
import hashlib
import json
from pathlib import Path
from tempfile import NamedTemporaryFile
from zipfile import ZIP_DEFLATED, ZipFile

ROOT = Path(__file__).resolve().parents[1]
THEME = ROOT / "theme/jinan-atelier"
PLUGIN = ROOT / "plugin/jinan-interactive"
RELEASE = ROOT / "release"


def tree(directory, archive_directory):
    return {
        f"{archive_directory}/{path.relative_to(directory).as_posix()}": path
        for path in directory.rglob("*") if path.is_file()
    }


def package(name, files, runtime_dir):
    with NamedTemporaryFile(dir=RELEASE, suffix=".zip", delete=False) as temporary:
        path = Path(temporary.name)
    try:
        with ZipFile(path, "w", ZIP_DEFLATED) as archive:
            for member, source in sorted(files.items()):
                archive.write(source, member)
        with ZipFile(path) as archive:
            if archive.testzip() is not None:
                raise ValueError(f"Damaged archive: {name}")
            manifest = json.loads(archive.read(runtime_dir + "/dist/.vite/manifest.json"))
            for entry in manifest.values():
                archive.getinfo(runtime_dir + "/dist/" + entry["file"])
        result = {
            "filename": name, "size_bytes": path.stat().st_size,
            "sha256": hashlib.sha256(path.read_bytes()).hexdigest(),
            "file_count": len(files), "archive_crc": "pass", "vite_manifest_targets": "pass",
        }
        path.replace(RELEASE / name)
        return result
    finally:
        path.unlink(missing_ok=True)


def main():
    RELEASE.mkdir(exist_ok=True)
    theme = tree(THEME, "jinan-atelier")
    for required in ("style.css", "index.php", "functions.php", "screenshot.jpg"):
        if f"jinan-atelier/{required}" not in theme:
            raise FileNotFoundError(required)
    runtime = {"runtime.php": PLUGIN / "runtime.php", **tree(PLUGIN / "dist", "dist")}
    embedded = "jinan-atelier/inc/interactive"
    dashboard = {**theme, **{f"{embedded}/{name}": src for name, src in runtime.items()}}
    install = package("jinan-atelier.zip", dashboard, embedded)

    plugin_dir = "plugins/jinan-interactive"
    staging = {
        **{f"themes/{name}": src for name, src in theme.items()},
        **{f"{plugin_dir}/{name}": src for name, src in runtime.items()},
        f"{plugin_dir}/jinan-interactive.php": PLUGIN / "jinan-interactive.php",
        **tree(PLUGIN / "tools", f"{plugin_dir}/tools"),
        "mu-plugins/jinan-native-frontend.php": ROOT / "mu-plugins/jinan-native-frontend.php",
    }
    manifest = package("jinan-atelier-staging.zip", staging, plugin_dir)
    manifest["dashboard_theme"] = install
    (RELEASE / "manifest.json").write_text(json.dumps(manifest, indent=2) + "\n", encoding="utf-8")
    print(f"{install['filename']} / {install['size_bytes']} bytes / SHA256 {install['sha256']}")


if __name__ == "__main__":
    main()
