"""Promote the same run's tested package to staging, never production."""
import hashlib
import json
import os
import re
import time
from pathlib import Path
ROOT = Path(__file__).resolve().parents[2]
RELEASE = ROOT / "release"
def write_json(path, value):
    path.write_text(json.dumps(value, indent=2) + "\n")
def digest(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()
def files():
    return {p.relative_to(RELEASE).as_posix(): p for p in RELEASE.rglob("*") if p.is_file()}
def main():
    if os.environ.get("GITHUB_REF") != "refs/heads/main" or os.environ.get("GITHUB_EVENT_NAME") == "pull_request":
        raise RuntimeError("Main branch staging promotion required")
    if any(p.is_symlink() for p in RELEASE.rglob("*")):
        raise RuntimeError("Symlink in artifact")
    actual = files()
    expected = json.loads((RELEASE / "CHECKSUMS.json").read_text())
    if set(expected) != set(actual) - {"CHECKSUMS.json"}:
        raise RuntimeError("Unexpected or missing files")
    for name, checksum in expected.items():
        if digest(actual[name]) != checksum:
            raise RuntimeError("Checksum mismatch: " + name)
        parts = Path(name).parts
        if not (parts[0] in {"public", "private"} or name == "RELEASE.json"):
            raise RuntimeError("Unexpected release root")
        if parts[0] == "private" and (len(parts) < 3 or parts[1] not in {"app", "build"} or any(p in {"storage","backups","sessions","inbox","logs","runtime"} or p.startswith(".env") for p in parts)):
            raise RuntimeError("Private runtime payload prohibited")
    meta = json.loads((RELEASE / "RELEASE.json").read_text())
    private_meta = RELEASE / "private/build/release.json"
    if meta != json.loads(private_meta.read_text()):
        raise RuntimeError("Manifest mismatch")
    if meta.get("schema") != "DIGIOPS-BUILD/1" or meta.get("sourceSha") != os.environ.get("GITHUB_SHA") or meta.get("ciRunId") != os.environ.get("GITHUB_RUN_ID") or meta.get("branch") != "main" or meta.get("candidateOnly") is not True:
        raise RuntimeError("Wrong source or workflow identity")
    if meta.get("public") != "public" or meta.get("private") != "private":
        raise RuntimeError("Invalid payload mapping")
    for name in ["public/index.html","public/.htaccess","public/api/index.php","private/app/backend/src/Api.php"]:
        if name not in actual:
            raise RuntimeError("Missing required file: " + name)
    meta.update({"candidateOnly":False,"releaseChannel":"staging","productionApproved":False,"version":"0.1.0-staging"})
    write_json(RELEASE / "RELEASE.json",meta)
    write_json(private_meta,meta)
    # Always overwrite activation metadata, including on ordinary releases.
    # Only explicit manual main-branch builds may carry a short-lived digest.
    activation = {"schema":"WEBPULSE-OWNER-ACTIVATION/1","enabled":False}
    key = os.environ.get("WEBPULSE_SETUP_KEY","")
    if os.environ.get("WEBPULSE_ACTIVATE_OWNER") == "true":
        if os.environ.get("GITHUB_EVENT_NAME") != "workflow_dispatch":
            raise RuntimeError("Owner activation requires an explicit manual workflow")
        if not re.fullmatch(r"[a-f0-9]{64}",key):
            raise RuntimeError("Configure WEBPULSE_SETUP_KEY as a private 64-character random lowercase hexadecimal repository secret")
        if len(set(key)) < 12:
            raise RuntimeError("Activation key lacks sufficient character diversity")
        issued = int(time.time())
        activation.update({"enabled":True,"sourceSha":meta["sourceSha"],"ciRunId":meta["ciRunId"],"origin":"https://stage.digiti.in","issuedAt":issued,"expiresAt":issued+86400,"digest":hashlib.sha256(key.encode("ascii")).hexdigest()})
    write_json(RELEASE / "private/build/owner-activation.json",activation)
    write_json(RELEASE / "CHECKSUMS.json",{name:digest(p) for name,p in sorted(files().items()) if name != "CHECKSUMS.json"})
    print("Validated staging release promoted; actual deployment and production approval are separate.")
if __name__ == "__main__":
    main()
