from fastapi.testclient import TestClient
from app.main import app
def test_private_auth_and_denominator(monkeypatch):
    monkeypatch.setenv("WEBPULSE_ANALYSIS_TOKEN","test-only")
    c=TestClient(app)
    assert c.get("/health").status_code==403
    h={"X-Service-Token":"test-only"}
    assert c.get("/health",headers=h).status_code==200
    assert c.post("/v1/analyze",headers=h,json={"views":0,"failed_checks":2,"completed_checks":1}).status_code==422
    result=c.post("/v1/analyze",headers=h,json={"views":10,"failed_checks":1,"completed_checks":5})
    assert result.status_code==200
    assert len(result.json()["recommendations"])==1
