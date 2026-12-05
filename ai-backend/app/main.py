"""Private deterministic analysis. No network calls or shared storage."""
import os
import hmac
from datetime import datetime, timezone
from fastapi import FastAPI, Header, HTTPException
from pydantic import BaseModel, Field
from app.render import RenderInput, render_snapshot, rendering_enabled
app = FastAPI(title="WebPulse private analysis")
class Sample(BaseModel):
    views: int = Field(ge=0, le=1000000)
    failed_checks: int = Field(ge=0, le=10000)
    completed_checks: int = Field(ge=0, le=10000)
def authorize(token: str | None):
    expected = os.environ.get("WEBPULSE_ANALYSIS_TOKEN")
    if not expected or not token or not hmac.compare_digest(expected, token):
        raise HTTPException(403, "Service authentication required")
@app.get("/health")
def health(x_service_token: str | None = Header(default=None)):
    authorize(x_service_token)
    return {"status":"reachable"}
@app.post("/v1/analyze")
def analyze(sample: Sample, x_service_token: str | None = Header(default=None)):
    authorize(x_service_token)
    if sample.failed_checks > sample.completed_checks:
        raise HTTPException(422, "Invalid denominator")
    findings=[]
    if sample.completed_checks >= 5 and sample.failed_checks:
        findings.append({"text":"Review measured failed checks before changing monitoring cadence.", "confidence":"limited", "evidence":{"failed":sample.failed_checks,"completed":sample.completed_checks}})
    return {"model":"deterministic-v1","generatedAt":datetime.now(timezone.utc).isoformat(),"recommendations":findings,"limitations":"Aggregate sample only; no traffic attribution or causal inference."}

@app.post("/v1/render")
def render(sample: RenderInput, x_service_token: str | None = Header(default=None)):
    authorize(x_service_token)
    if not rendering_enabled():
        raise HTTPException(503, "Offline renderer disabled")
    try:
        return render_snapshot(sample)
    except (RuntimeError, ValueError):
        raise HTTPException(503, "Offline renderer unavailable")
    except Exception:
        raise HTTPException(503, "Offline renderer failed")
