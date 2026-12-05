"""Offline rendering only: no remote browser navigation or tracking execution."""
import base64
import html
import os
import threading
import time
from html.parser import HTMLParser
from typing import Literal
from pydantic import BaseModel, Field, ConfigDict
from playwright.sync_api import sync_playwright

VIEWPORTS = {"desktop": (1280, 800), "tablet": (768, 1024), "mobile": (390, 844)}
ALLOWED = set("article aside blockquote br caption code dd div dl dt em figcaption figure footer h1 h2 h3 h4 h5 h6 header hr li main nav ol p pre section small span strong table tbody td th thead tr ul".split())
VOID = {"br", "hr"}
DROP = {"script", "style", "iframe", "object", "embed", "template", "noscript", "svg", "math", "form", "head"}
LOCK = threading.Lock()

class RenderInput(BaseModel):
    model_config = ConfigDict(extra="forbid")
    html: str = Field(min_length=1, max_length=262144)
    viewport: Literal["desktop", "tablet", "mobile"] = "desktop"
    timeout_ms: Literal[5000, 8000] = 5000

class StaticHTML(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.parts = []
        self.skip = []
    def handle_starttag(self, tag, attrs):
        if self.skip:
            if tag in DROP:
                self.skip.append(tag)
            return
        if tag in DROP:
            self.skip.append(tag)
            return
        if tag in ALLOWED:
            # Only escaped structural markup. No URLs, inline handlers, CSS or inputs.
            self.parts.append("<" + tag + ">")
        elif tag == "img":
            alt = next((v for k, v in attrs if k == "alt"), None)
            if alt:
                self.parts.append("<span>[Image: " + html.escape(alt[:300]) + "]</span>")
    def handle_startendtag(self, tag, attrs):
        if tag not in DROP:
            self.handle_starttag(tag, attrs)
            if tag not in VOID:
                self.handle_endtag(tag)
    def handle_endtag(self, tag):
        if self.skip:
            if self.skip[-1] == tag:
                self.skip.pop()
            return
        if tag in ALLOWED and tag not in VOID:
            self.parts.append("</" + tag + ">")
    def handle_data(self, data):
        if not self.skip:
            self.parts.append(html.escape(data))

def safe_document(source: str) -> str:
    if len(source.encode("utf-8")) > 262144:
        raise ValueError("HTML byte limit exceeded")
    parser = StaticHTML()
    parser.feed(source)
    parser.close()
    return (
        "<!doctype html><html><head><meta charset='utf-8'>"
        "<meta http-equiv='Content-Security-Policy' content=\"default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'\">"
        "<style>body{font:16px/1.5 system-ui,sans-serif;max-width:960px;margin:24px auto;padding:16px;overflow-wrap:anywhere;color:#202124;background:#fff}table{border-collapse:collapse;max-width:100%}td,th{padding:8px;border:1px solid #ddd}pre{white-space:pre-wrap}</style>"
        "</head><body>" + "".join(parser.parts) + "</body></html>"
    )

def rendering_enabled() -> bool:
    return os.environ.get("WEBPULSE_RENDER_ENABLED") == "1"

def render_snapshot(sample: RenderInput, *, sandbox=True) -> dict:
    document = safe_document(sample.html)
    if not LOCK.acquire(blocking=False):
        raise RuntimeError("Renderer busy")
    try:
        started = time.monotonic()
        width, height = VIEWPORTS[sample.viewport]
        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True, chromium_sandbox=sandbox, timeout=sample.timeout_ms)
            try:
                context = browser.new_context(viewport={"width": width, "height": height},
                    java_script_enabled=False, offline=True, service_workers="block",
                    accept_downloads=False)
                # Defense in depth: never allow a request, even if HTML is malformed.
                context.route("**/*", lambda route: route.abort())
                page = context.new_page()
                page.set_default_timeout(sample.timeout_ms)
                page.set_content(document, wait_until="domcontentloaded", timeout=sample.timeout_ms)
                shot = page.screenshot(type="jpeg", quality=65, full_page=False, timeout=sample.timeout_ms)
                if len(shot) > 262144:
                    raise ValueError("Screenshot size limit exceeded")
                return {"engine":"chromium-offline-snapshot", "viewport":sample.viewport,
                        "width":width, "height":height,
                        "renderMs":round((time.monotonic()-started)*1000),
                        "screenshot":base64.b64encode(shot).decode("ascii")}
            finally:
                browser.close()
    finally:
        LOCK.release()
