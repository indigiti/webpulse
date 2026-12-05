import unittest
from activation import activation_key, repository_activation, deployment_activation
from pathlib import Path
import tempfile
import json

class ActivationTests(unittest.TestCase):
    def test_normal_build(self):
        self.assertIsNone(activation_key({}))
        self.assertIsNone(activation_key({"WEBPULSE_ACTIVATE_OWNER":"false","WEBPULSE_SETUP_KEY":"ignored"}))

    def test_manual_missing_and_invalid(self):
        env={"WEBPULSE_ACTIVATE_OWNER":"true","GITHUB_EVENT_NAME":"workflow_dispatch","GITHUB_REF":"refs/heads/main"}
        with self.assertRaisesRegex(ValueError,"missing or unavailable"):
            activation_key(env)
        for value in ["a"*64,"short","Z"*64]:
            with self.assertRaises(ValueError):
                activation_key(dict(env,WEBPULSE_SETUP_KEY=value))
        # Fixture only. Never use this example as a real credential.
        key="0123456789abcdef"*4
        self.assertEqual(activation_key(dict(env,WEBPULSE_SETUP_KEY=key)),key)
        with self.assertRaises(ValueError):
            activation_key(dict(env,WEBPULSE_SETUP_KEY=key,GITHUB_EVENT_NAME="push"))
        with self.assertRaises(ValueError):
            activation_key(dict(env,WEBPULSE_SETUP_KEY=key,GITHUB_REF="refs/heads/other"))

    def test_repository_grant(self):
        env={"GITHUB_REF":"refs/heads/main","GITHUB_EVENT_NAME":"push"}
        m={"schema":"WEBPULSE-REPOSITORY-ACTIVATION/1","origin":"https://stage.digiti.in","issuedAt":100,"expiresAt":400,"digest":"a"*64}
        self.assertEqual(repository_activation(env,m,101)["digest"],"a"*64)
        self.assertIsNone(repository_activation(env,m,400))
        self.assertIsNone(repository_activation(dict(env,GITHUB_EVENT_NAME="pull_request"),m,101))
        self.assertIsNone(repository_activation(dict(env,GITHUB_REF="refs/heads/other"),m,101))
        with self.assertRaises(ValueError):
            repository_activation(env,dict(m,expiresAt=100000),101)
        with tempfile.TemporaryDirectory() as tmp:
            path=Path(tmp)/"owner-activation.json"
            path.write_text(json.dumps(m))
            self.assertEqual(deployment_activation(env,101,path)["expiresAt"],400)
            self.assertIsNone(deployment_activation(env,401,path))
            manual=dict(env,GITHUB_EVENT_NAME="workflow_dispatch",WEBPULSE_ACTIVATE_OWNER="true")
            self.assertEqual(deployment_activation(manual,101,path)["digest"],"a"*64)

if __name__ == "__main__":
    unittest.main()
