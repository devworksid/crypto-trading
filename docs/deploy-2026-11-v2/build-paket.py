"""Build the v2 deploy kit from git, so file fingerprints are never typed by hand.

    python -I docs/deploy-2026-11-v2/build-paket.py

Reads from git (not the working tree):
  BASE  = code currently on the server (baseline commit)
  V1    = first package (2 Nov 2026), in case it was deployed before v2
  HEAD  = branch to ship

Writes into this folder: 1-cek-server.sh, 2-cek-jejak-php2shell.sh, 3-deploy.sh,
the zip package and daftar-file.txt. Fingerprints are md5 with CR removed,
the same way the shell scripts compute them on the server.
"""
import hashlib
import io
import subprocess
import sys
import zipfile
from pathlib import Path

BASE = "0d9d8ba"
V1 = "df10537"
HEAD = sys.argv[1] if len(sys.argv) > 1 else "HEAD"
STAMP = "2026-11-12"
PKG = f"3-paket-perbaikan-{STAMP}.zip"

HERE = Path(__file__).resolve().parent
REPO = HERE.parents[1]
# .user.ini is merged into whatever the server has, never overwritten.
SPECIAL = {"public/.user.ini"}
SKIP_PREFIXES = ("tests/", "docs/")


def git(*args: str) -> bytes:
    return subprocess.run(["git", *args], cwd=REPO, check=True, capture_output=True).stdout


def blob(rev: str, path: str) -> bytes | None:
    try:
        return git("show", f"{rev}:{path}")
    except subprocess.CalledProcessError:
        return None


def fp(data: bytes | None) -> str:
    return "-" if data is None else hashlib.md5(data.replace(b"\r", b"")).hexdigest()


changed = [
    line.split("\t")
    for line in git("diff", "--name-status", "--no-renames", BASE, HEAD).decode().splitlines()
]
deleted = [p for s, p in changed if s == "D" and not p.startswith(SKIP_PREFIXES)]
if deleted:
    sys.exit(f"paket tidak mendukung penghapusan file: {deleted}")
files = sorted(p for s, p in changed if not p.startswith(SKIP_PREFIXES) and p not in SPECIAL)

rows, new_files = [], []
for path in files:
    old, v1, new = blob(BASE, path), blob(V1, path), blob(HEAD, path)
    known = [fp(old)]
    if v1 is not None and fp(v1) not in known and fp(v1) != fp(new):
        known.append(fp(v1))
    rows.append(f"{','.join(known)} {fp(new)} {path}")
    if old is None:
        new_files.append(path)

with zipfile.ZipFile(HERE / PKG, "w", zipfile.ZIP_DEFLATED) as z:
    for path in files:
        info = zipfile.ZipInfo(path, date_time=(2026, 11, 12, 0, 0, 0))
        info.compress_type = zipfile.ZIP_DEFLATED
        info.external_attr = 0o644 << 16
        z.writestr(info, blob(HEAD, path))

user_ini_line = next(
    l for l in blob(HEAD, "public/.user.ini").decode().splitlines() if l.strip() and not l.startswith(";")
)

subst = {
    "@@PKG@@": PKG,
    "@@STAMP@@": STAMP,
    "@@COUNT@@": str(len(files)),
    "@@LIST@@": "\n".join(rows),
    "@@NEWFILES@@": " ".join(new_files),
    "@@USERINI@@": user_ini_line,
}
for name in ("1-cek-server.sh", "3-deploy.sh"):
    text = (HERE / "template" / name).read_text(encoding="utf-8")
    for k, v in subst.items():
        text = text.replace(k, v)
    (HERE / name).write_bytes(text.replace("\r", "").encode())

(HERE / "2-cek-jejak-php2shell.sh").write_bytes(
    (REPO / "docs/deploy-2026-11/2-cek-jejak-php2shell.sh").read_bytes().replace(b"\r", b"")
)
(HERE / "daftar-file.txt").write_text("\n".join(files + sorted(SPECIAL)) + "\n", encoding="utf-8", newline="\n")

head = git("rev-parse", "--short", HEAD).decode().strip()
print(f"{PKG}: {len(files)} file dari {head} (+ {', '.join(sorted(SPECIAL))} digabung terpisah)")
print(f"file baru: {len(new_files)}, file dengan 2 sidik lama (v1 mungkin sudah terpasang): "
      f"{sum(1 for r in rows if ',' in r.split()[0])}")
