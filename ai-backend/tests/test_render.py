from fastapi.testclient import TestClient
from app.main import app
from app.render import safe_document, render_snapshot, RenderInput
import base64

def test_sanitizer_blocks_executable_or_remote_content():
    source = '<h1>Hello</h1><script>evil()</script><img src="https://outside.example/pixel" alt="Example"><iframe src="http://localhost"></iframe><div onclick="evil()">Text</div><meta http-equiv="refresh" content="0;url=https://example.org"><form action="/submit"><input></form>'
    doc = safe_document(source)
    assert "<h1>Hello</h1>" in doc and "Example" in doc and "Text" in doc
    assert "evil()" not in doc and "https://outside" not in doc and "localhost" not in doc and "onclick" not in doc and "refresh" not in doc
    assert "default-src 'none'" in doc

def test_render_auth_disabled_and_invalid(monkeypatch):
    monkeypatch.setenv("WEBPULSE_ANALYSIS_TOKEN","fixture")
    monkeypatch.delenv("WEBPULSE_RENDER_ENABLED",raising=False)
    c=TestClient(app);sample={"html":"<h1>Fixture</h1>","viewport":"mobile","timeout_ms":5000}
    assert c.post("/v1/render",json=sample).status_code==403
    assert c.post("/v1/render",json=sample,headers={"X-Service-Token":"fixture"}).status_code==503
    assert c.post("/v1/render",json={**sample,"url":"https://example.org"},headers={"X-Service-Token":"fixture"}).status_code==422

def test_actual_chromium_offline_fixture():
    # CI's trusted local fixture only; production endpoint always uses sandbox=True.
    r=render_snapshot(RenderInput(html="<h1>Local fixture</h1><img src='https://example.org/never'>",viewport="mobile",timeout_ms=8000),sandbox=False)
    assert (r["width"],r["height"])==(390,844)
    assert base64.b64decode(r["screenshot"]).startswith(b"\xff\xd8\xff")
    assert r["engine"]=="chromium-offline-snapshot"
