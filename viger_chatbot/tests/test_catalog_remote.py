"""Dữ liệu bang/trường tải từ Admin của viger_web (giả lập HTTP, không gọi mạng thật)."""
import httpx

from chatbot import catalog_remote
from chatbot.catalog_remote import RemoteCatalog
from chatbot.data import DEFAULT_FILE

GOOD = DEFAULT_FILE.read_bytes()


class Clock:
    t = 0.0

    def __call__(self):
        return self.t


def install(monkeypatch, responses, calls):
    def _get(url, timeout, headers):
        calls.append(headers)
        r = responses.pop(0)
        if isinstance(r, Exception):
            raise r
        return r
    monkeypatch.setattr(catalog_remote.httpx, "get", _get)


def resp(status, content=b"", etag=None):
    return httpx.Response(status, content=content, headers={"ETag": f'"{etag}"'} if etag else {},
                          request=httpx.Request("GET", "http://web/api"))


def make(tmp_path, clock):
    return RemoteCatalog("http://web/api", "tok", cache_dir=tmp_path, ttl=60, clock=clock)


def test_downloads_new_file_then_uses_etag(tmp_path, monkeypatch):
    calls, clock = [], Clock()
    install(monkeypatch, [resp(200, GOOD, "abc"), resp(304)], calls)
    rc = make(tmp_path, clock)
    first = rc.get()
    assert rc.source == "web" and rc.etag == "abc" and len(first.regions) == 16
    assert (tmp_path / "catalog_web.xlsx").exists()

    assert rc.get() is first and len(calls) == 1  # trong TTL không hỏi lại
    clock.t = 61
    assert rc.get() is first
    assert calls[1]["If-None-Match"] == '"abc"'


def test_bad_file_or_error_keeps_current_data(tmp_path, monkeypatch):
    calls, clock = [], Clock()
    install(monkeypatch, [resp(200, b"not an excel", "bad"), httpx.ConnectError("down"), resp(404)], calls)
    rc = make(tmp_path, clock)
    base = rc.get()
    for _ in range(2):
        clock.t += 61
        assert rc.get() is base
    assert rc.source == "file" and rc.etag is None and len(base.schools) > 300


def test_restart_reuses_last_downloaded_file(tmp_path, monkeypatch):
    install(monkeypatch, [resp(200, GOOD, "abc"), httpx.ConnectError("down")], [])
    make(tmp_path, Clock()).get()
    rc2 = make(tmp_path, Clock())
    assert rc2.source == "web" and rc2.etag == "abc"
    assert len(rc2.get().regions) == 16


def test_app_rebuilds_engine_when_catalog_changes(monkeypatch):
    import app

    class Src:
        source = "web"
        cat = None

        def get(self):
            return self.cat

    from chatbot.data import Catalog
    src = Src()
    src.cat = Catalog.from_excel(DEFAULT_FILE)
    monkeypatch.setattr(app, "_catalog_source", src)
    monkeypatch.setattr(app, "_engine", None)
    e1 = app.engine()
    assert app.engine() is e1
    src.cat = Catalog.from_excel(DEFAULT_FILE)
    assert app.engine() is not e1 and app.engine().catalog is src.cat
    assert app.health()["catalog"] == "web"
