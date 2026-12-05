"""Check packaged layout using an isolated mock Cloudways filesystem."""
import os
from pathlib import Path
import json
import shutil
import subprocess
import tempfile
import hashlib
ROOT = Path(__file__).resolve().parents[2]
RELEASE = ROOT / "release"
def main():
    checksums = json.loads((RELEASE / "CHECKSUMS.json").read_text())
    for name, digest in checksums.items():
        assert hashlib.sha256((RELEASE / name).read_bytes()).hexdigest() == digest, name
    with tempfile.TemporaryDirectory(prefix="wp-release-") as tmp:
        app = Path(tmp)
        public = app / "public_html/webpulse"
        private = app / "private_html/webpulse"
        storage = private / "storage"
        storage.mkdir(parents=True)
        sentinel = storage / "retained.txt"
        sentinel.write_text("persistent")
        shutil.copytree(RELEASE / "public", public, dirs_exist_ok=True)
        shutil.copytree(RELEASE / "private", private, dirs_exist_ok=True)
        assert sentinel.read_text() == "persistent"
        env = dict(os.environ, WEBPULSE_STORAGE=str(storage), WEBPULSE_APP_ORIGIN="https://stage.example.test")
        env.pop("WEBPULSE_CODE_ROOT", None)
        api = public / "api/index.php"
        code = '$_GET["route"]="health";$_SERVER["REQUEST_METHOD"]="GET";$_SERVER["DOCUMENT_ROOT"]=$argv[1];require $argv[2];'
        result = subprocess.run(["php","-r",code,str(app/"public_html"),str(api)],env=env,capture_output=True,text=True,check=True)
        body = json.loads(result.stdout)
        assert body["data"]["php"] == "reachable", body
        assert body["data"]["collector"] == "disabled", body
        shutil.copytree(RELEASE / "private", private, dirs_exist_ok=True)
        assert sentinel.read_text() == "persistent"
    print("Mock split-payload smoke test passed. Not a live DigiOps deployment or rollback.")
if __name__ == "__main__":
    main()
