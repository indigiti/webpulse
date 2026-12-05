"""Validate owner activation before expensive builds or release promotion."""
import os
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

def preflight():
    try:
        active = activation_key(os.environ) is not None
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
