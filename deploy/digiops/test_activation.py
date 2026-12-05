import unittest
from activation import activation_key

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

if __name__ == "__main__":
    unittest.main()
