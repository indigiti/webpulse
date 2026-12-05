"""Validate owner activation before expensive builds or release promotion."""
import os
import hashlib
import json
import time
import re
from pathlib import Path

def activation_key(env):
    if env.get("WEBPULSE_ACTIVATE_OWNER") != "true":
        return None
    if env.get("GITHUB_EVENT_NAME") != "workflow_dispatch" or env.get("GITHUB_REF") != "refs/heads/main":
        raise ValueError("Owner activation requires a manual main-branch workflow.")
    key = env.get("WEBPULSE_SETUP_KEY", "")
    if not key:
        raise ValueError("Repository secret WEBPULSE_SETUP_KEY is missing or unavailable. Add it in Settings > Secrets and variables > Actions > New repository secret.")
    if not re.fullmatch(r"[a-f0-9]{64}", key) or len(set(key)) < 12:
        raise ValueError("WEBPULSE_SETUP_KEY must contain 64 cryptographically random lowercase hexadecimal characters (32 random bytes).")
    return key

def repository_activation(env, manifest, now):
    if env.get("GITHUB_REF") != "refs/heads/main" or env.get("GITHUB_EVENT_NAME") not in ("push", "workflow_dispatch"):
        return None
    if not isinstance(manifest, dict) or manifest.get("schema") != "WEBPULSE-REPOSITORY-ACTIVATION/1" or manifest.get("origin") != "https://stage.digiti.in":
        raise ValueError("Invalid repository activation manifest.")
    issued, expires, digest = (manifest.get(k) for k in ("issuedAt", "expiresAt", "digest"))
    if type(issued) is not int or type(expires) is not int or not 0 < expires-issued <= 86400 or not isinstance(digest,str) or not re.fullmatch(r"[a-f0-9]{64}",digest):
        raise ValueError("Invalid repository activation metadata.")
    if now >= expires:
        return None
    if now < issued:
        raise ValueError("Repository activation is not yet valid.")
    return {"issuedAt":issued,"expiresAt":expires,"digest":digest}

def deployment_activation(env, now=None, path=None):
    now = int(time.time()) if now is None else now
    path = Path(__file__).with_name("owner-activation.json") if path is None else Path(path)
    if path.exists():
        if path.is_symlink() or not path.is_file() or path.stat().st_size > 4096:
            raise ValueError("Invalid repository activation file.")
        grant = repository_activation(env,json.loads(path.read_text()),now)
        if grant is not None:
            return grant
    key = activation_key(env)
    if key is None:
        return None
    return {"issuedAt":now,"expiresAt":now+86400,"digest":hashlib.sha256(key.encode("ascii")).hexdigest()}

def preflight():
    try:
        active = deployment_activation(os.environ) is not None
        print("Owner activation preflight passed." if active else "Ordinary staging build; owner activation disabled.")
    except ValueError as exc:
        message = str(exc)
        print("::error title=Owner activation configuration::" + message)
        summary = os.environ.get("GITHUB_STEP_SUMMARY")
        if summary:
            with Path(summary).open("a", encoding="utf-8") as stream:
                stream.write("## Owner activation blocked\n\n" + message + "\n\n[Configure repository Actions secret](https://github.com/indigiti/webpulse/settings/secrets/actions). Keep the key private. Retry the failed job after setting it, or run a new activation workflow. Ordinary builds may run without activation.\n")
        raise SystemExit(1)

if __name__ == "__main__":
    preflight()
