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
        env = dict(os.environ)
        for key in ("WEBPULSE_CODE_ROOT","WEBPULSE_STORAGE","WEBPULSE_APP_ORIGIN","WEBPULSE_OWNER_PASSWORD_HASH","WEBPULSE_ACCOUNTS_JSON"):
            env.pop(key, None)
        api = public / "api/index.php"
        code = '$_GET["route"]="health";$_SERVER["REQUEST_METHOD"]="GET";$_SERVER["DOCUMENT_ROOT"]=$argv[1];require $argv[2];'
        result = subprocess.run(["php","-d","disable_functions=putenv","-r",code,str(app/"public_html"),str(api)],env=env,capture_output=True,text=True,check=True)
        body = json.loads(result.stdout)
        assert body["data"]["php"] == "reachable", body
        # The deployment must also honor explicit environment overrides without putenv.
        override = dict(env, WEBPULSE_APP_ORIGIN="https://alternate.example.org")
        override_response = subprocess.run(["php","-d","disable_functions=putenv","-r",code,str(app/"public_html"),str(api)],env=override,capture_output=True,text=True,check=True)
        assert json.loads(override_response.stdout)["data"]["php"] == "reachable"
        invalid_origin = subprocess.run(["php","-d","disable_functions=putenv","-r",code,str(app/"public_html"),str(api)],env=dict(env, WEBPULSE_APP_ORIGIN="http://invalid.example.org"),capture_output=True,text=True,check=True)
        assert json.loads(invalid_origin.stdout)["error"]["message"] == "Application origin configuration is invalid"
        assert body["data"]["collector"] == "disabled", body
        assert body["data"]["authentication"] == "setup_required", body
        assert body["data"]["sessionStorage"] == "not checked by health endpoint"
        assert not (storage/"sessions").exists()
        invalid_storage = dict(env, WEBPULSE_STORAGE=str(app/"public_html"/"unsafe"))
        invalid = subprocess.run(["php","-d","disable_functions=putenv","-r",code,str(app/"public_html"),str(api)],env=invalid_storage,capture_output=True,text=True,check=True)
        assert json.loads(invalid.stdout)["error"]["code"] == "STORAGE_UNSAFE"
        # A regular file cannot serve as the private directory.
        blocked_path = storage/"blocked"
        blocked_path.write_text("not a directory")
        blocked = subprocess.run(["php","-d","disable_functions=putenv","-r",code,str(app/"public_html"),str(api)],env=dict(env,WEBPULSE_STORAGE=str(blocked_path)),capture_output=True,text=True,check=True)
        assert json.loads(blocked.stdout)["error"]["code"] == "STORAGE_CREATE_FAILED"
        blocked_path.unlink()
        # Exercise private session bootstrap with a deliberately invalid login body;
        # the session must be initialized before request validation.
        login = code.replace('"health"','"auth/login"').replace('"GET"','"POST"').replace('require $argv[2];','$_SERVER["HTTP_ORIGIN"]="https://stage.digiti.in";require $argv[2];')
        session = subprocess.run(["php","-d","disable_functions=putenv","-r",login,str(app/"public_html"),str(api)],env=env,capture_output=True,text=True,check=True)
        assert (storage/"sessions").is_dir(), session.stdout
        assert (storage/"sessions").stat().st_mode & 0o777 == 0o700
        assert json.loads(session.stdout)["error"]["code"] == "REQUEST_FAILED", session.stdout
        auth = code.replace('"health"','"auth/me"')
        guest = subprocess.run(["php","-d","disable_functions=putenv","-r",auth,str(app/"public_html"),str(api)],env=env,capture_output=True,text=True,check=True)
        assert json.loads(guest.stdout)["error"]["message"] == "Sign in required", guest.stdout
        bad_origin = code.replace('"GET"','"POST"').replace('require $argv[2];','$_SERVER["HTTP_ORIGIN"]="https://untrusted.example";require $argv[2];')
        rejected = subprocess.run(["php","-d","disable_functions=putenv","-r",bad_origin,str(app/"public_html"),str(api)],env=env,capture_output=True,text=True,check=True)
        assert json.loads(rejected.stdout)["error"]["message"] == "Origin rejected", rejected.stdout
        setup = private / "app/backend/bin/setup-owner.php"
        test_password = "local-smoke-fixture-only-123456"
        provision = subprocess.run(["php","-d","disable_functions=putenv",str(setup)],input=test_password+"\n",env=env,capture_output=True,text=True,check=True)
        assert "Owner configured" in provision.stdout
        assert (storage/"owner.hash").stat().st_mode & 0o777 == 0o600
        verify = '$h=trim(file_get_contents($argv[1]));exit(password_verify($argv[2],$h)?0:1);'
        subprocess.run(["php","-d","disable_functions=putenv","-r",verify,str(storage/"owner.hash"),test_password],env=env,check=True)
        duplicate = subprocess.run(["php","-d","disable_functions=putenv",str(setup)],input="another-fixture-password\n",env=env,capture_output=True,text=True)
        assert duplicate.returncode != 0
        subprocess.run(["php","-d","disable_functions=putenv","-r",verify,str(storage/"owner.hash"),test_password],env=env,check=True)
        health = subprocess.run(["php","-d","disable_functions=putenv","-r",code,str(app/"public_html"),str(api)],env=env,capture_output=True,text=True,check=True)
        assert json.loads(health.stdout)["data"]["authentication"] == "configured"
        credential_before = (storage/"owner.hash").read_bytes()
        shutil.copytree(RELEASE / "private", private, dirs_exist_ok=True)
        assert sentinel.read_text() == "persistent"
        assert (storage/"owner.hash").read_bytes() == credential_before
    print("Mock split-payload smoke test passed. Not a live DigiOps deployment or rollback.")
if __name__ == "__main__":
    main()
