"""Build a staging review candidate; never copy live configuration or state."""
import hashlib
import json
import os
from pathlib import Path
import re
import shutil
from datetime import datetime, timezone
ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / "release"
def copy_tree(source, dest):
    if not source.is_dir():
        raise RuntimeError(f"Missing source: {source}")
    for path in source.rglob("*"):
        if path.is_symlink():
            raise RuntimeError(f"Unexpected symlink: {path}")
        if path.is_file():
            rel = path.relative_to(source)
            blocked = {".git", "node_modules", "storage", "backups", "sessions", "runtime", "logs", "inbox", "__pycache__"}
            # Next static /logs route is public UI, never private runtime logs.
            if source == ROOT / "frontend/out" and rel.parts[0] == "logs":
                blocked = blocked - {"logs"}
                if not (rel.name == "index.html" or (rel.suffix == ".txt" and (rel.name == "index.txt" or rel.name.startswith("__next.") or "__next" in rel.parts))):
                    raise RuntimeError(f"Unexpected static logs route file: {rel}")
            if any(x in blocked or x.startswith(".env") for x in rel.parts):
                raise RuntimeError(f"Unexpected runtime file: {rel}")
            target = dest / rel
            target.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(path, target)
def main():
    if OUT.is_symlink():
        raise RuntimeError("Unsafe release path")
    if OUT.exists():
        shutil.rmtree(OUT)
    OUT.mkdir()
    copy_tree(ROOT / "frontend/out", OUT / "public")
    shutil.copyfile(ROOT / "deploy/digiops/public.htaccess", OUT / "public/.htaccess")
    api = OUT / "public/api"
    api.mkdir(exist_ok=True)
    shutil.copyfile(ROOT / "backend/public/api/index.php", api / "index.php")
    private = OUT / "private/app/backend"
    for name in ("src", "bin"):
        copy_tree(ROOT / "backend" / name, private / name)
    copy_tree(ROOT / "ai-backend/app", OUT / "private/app/ai-backend/app")
    shutil.copyfile(ROOT / "ai-backend/requirements.txt", OUT / "private/app/ai-backend/requirements.txt")
    sha = os.environ.get("GITHUB_SHA", "")
    if not re.fullmatch("[a-f0-9]{40}", sha):
        raise RuntimeError("Exact source SHA required")
    build = {"schema":"DIGIOPS-BUILD/1","name":"WebPulse","version":"0.1.0-candidate","builtAt":datetime.now(timezone.utc).isoformat(),"sourceSha":sha,"branch":os.environ.get("GITHUB_REF_NAME",""),"ciRunId":os.environ.get("GITHUB_RUN_ID",""),"public":"public","private":"private","candidateOnly":True}
    payload = json.dumps(build, indent=2) + "\n"
    (OUT / "RELEASE.json").write_text(payload)
    metadata = OUT / "private/build"
    metadata.mkdir(parents=True)
    (metadata / "release.json").write_text(payload)
    (metadata / "owner-activation.json").write_text(json.dumps({"schema":"WEBPULSE-OWNER-ACTIVATION/1","enabled":False})+"\n")
    for required in ["public/index.html","public/projects/index.html","public/projects/detail/index.html","public/network/index.html","public/intelligence/index.html","public/evidence/index.html","public/diagnostics/index.html","public/business/index.html","public/synthetic/index.html","public/login/index.html","public/api/index.php","public/.htaccess","private/app/backend/src/Api.php","private/app/backend/bin/review-tick.php","private/app/backend/bin/issue-login-link.php","private/app/backend/bin/synthetic-tick.php","private/app/ai-backend/app/render.py","private/app/ai-backend/requirements.txt"]:
        if not (OUT / required).is_file():
            raise RuntimeError(f"Missing release file: {required}")
    if "/webpulse/_next/" not in (OUT / "public/index.html").read_text():
        raise RuntimeError("Wrong static base path")
    files = {str(p.relative_to(OUT)):hashlib.sha256(p.read_bytes()).hexdigest() for p in sorted(OUT.rglob("*")) if p.is_file()}
    (OUT / "CHECKSUMS.json").write_text(json.dumps(files, indent=2) + "\n")
    print("Candidate assembled; target registration and staging acceptance still required.")
if __name__ == "__main__":
    main()
