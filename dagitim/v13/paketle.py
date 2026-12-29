"""Build the split V1.3 deployment from Git-visible source files."""
import argparse
import hashlib
import re
import subprocess
from pathlib import Path, PurePosixPath
from zipfile import ZIP_DEFLATED, ZipFile

ROOT = Path(__file__).resolve().parents[2]
KIT = Path(__file__).resolve().parent
PRIVATE = "inegol-v13/"
PUBLIC = "public_html/projeler/inegol-v13/"
PAGES = ("index.php", "analiz.php", "urun.php", "yorum_ekle.php", "yorumlar.php", "yonetim.php")
FALLBACK_SHA = "0d150e32bf1285bc35845bdbef6cd5f079c333cb46ddfdad00d81e2f3f3347e9"


def publish(out: Path, db_prefix: str | None) -> None:
    if db_prefix is not None and not re.fullmatch("[A-Za-z0-9_]+", db_prefix):
        raise SystemExit("Invalid cPanel database prefix")
    names = subprocess.check_output([
        "git", "-C", str(ROOT), "ls-files", "--cached", "--others", "--exclude-standard", "-z",
        "--", "assets", "araclar", "lib", "motor", "templates",
    ]).decode("utf-8").split("\0")
    entries = {PRIVATE + name: (ROOT / name).read_bytes() for name in (*PAGES, "data/firma.json")}
    for name in sorted(set(names) - {""}):
        path = PurePosixPath(name)
        source = ROOT / name
        if source.is_symlink() or not source.is_file() or ROOT not in source.resolve().parents:
            raise SystemExit(f"Unexpected source entry: {name}")
        if path.parts[0] == "assets" and path.suffix in {".css", ".js", ".svg", ".webp"}:
            entries[PUBLIC + name] = source.read_bytes()
        elif path.parts[0] in {"araclar", "lib", "motor", "templates"} and (
            path.suffix == ".php" or path.name == ".htaccess" or (
                path.parts[0] == "motor" and name in {
                    "motor/argo.json", "motor/kelimeler.json", "motor/kategoriler.json", "motor/yedek7b2/aday_php.json",
                }
            )
        ):
            entries[PRIVATE + name] = source.read_bytes()

    wrapper = (KIT / "web-girisi.php.in").read_text(encoding="utf-8")
    for page in PAGES:
        entries[PUBLIC + page] = wrapper.replace("@SAYFA@", page).encode("utf-8")
    entries[PRIVATE + "araclar/veri-kontrol.php"] = (KIT / "veri-kontrol.php").read_bytes()

    expected_images = {
        f"{PUBLIC}assets/images/urunler/{n}{suffix}.webp"
        for n in range(1, 13) for suffix in ("", "-card")
    }
    if expected_images != {n for n in entries if n.endswith(".webp")}:
        raise SystemExit("Expected exactly 24 product photos")
    if hashlib.sha256(entries[PRIVATE + "motor/yedek7b2/aday_php.json"]).hexdigest() != FALLBACK_SHA:
        raise SystemExit("Unexpected 7B.2 model")
    for name in ("lib/bert_analiz.php", "lib/yonetim_analiz.php", "lib/analiz_raporu.php",
                 "motor/yedek7b2/motor.php", "templates/parcalar/analiz_karsilastirma.php"):
        if PRIVATE + name not in entries:
            raise SystemExit(f"Missing {name}")

    out.mkdir(parents=True, exist_ok=True)
    files = {
        "inegol-web-v13.zip": None,
        "migration-v13.sql": (ROOT / "docs/asama10a-analiz.sql").read_bytes(),
        "KURULUM.md": (KIT / "KURULUM.md").read_bytes(),
        "GERI-DONUS.md": (KIT / "GERI-DONUS.md").read_bytes(),
        "SHA256SUMS": None,
    }
    if db_prefix:
        files["KURULUM.md"] = files["KURULUM.md"].replace(
            b"CPANEL_USER_inegolv", db_prefix.encode("ascii") + b"_inegolv"
        ).replace(b'DB_PREFIX="CPANEL_USER"', b'DB_PREFIX="' + db_prefix.encode("ascii") + b'"')
    if any((out / name).exists() for name in files):
        raise SystemExit("One or more delivery files already exist")
    archive = out / "inegol-web-v13.zip"
    with ZipFile(archive, "x", ZIP_DEFLATED, compresslevel=5) as zipped:
        for name, payload in sorted(entries.items()):
            zipped.writestr(name, payload)
    with ZipFile(archive) as zipped:
        if zipped.testzip() is not None or zipped.namelist() != sorted(entries):
            raise SystemExit("ZIP CRC/inventory verification failed")
    for name, payload in files.items():
        if payload is not None:
            (out / name).write_bytes(payload)
    manifest = []
    for name in files.keys() - {"SHA256SUMS"}:
        with (out / name).open("rb") as file:
            digest = hashlib.file_digest(file, "sha256").hexdigest()
        manifest.append(f"{digest}  {name}\n")
    (out / "SHA256SUMS").write_text("".join(sorted(manifest)), encoding="ascii", newline="\n")
    print(f"{len(entries)} ZIP entries, {archive.stat().st_size} bytes")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("out", type=Path)
    parser.add_argument("--db-prefix", help="cPanel database prefix for the local delivery instructions")
    args = parser.parse_args()
    publish(args.out, args.db_prefix)
