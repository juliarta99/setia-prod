"""REST API untuk Laravel (CLAUDE.md §5). Jalankan: uvicorn ml_service.api:app --port 8001"""
import logging
import threading
from contextlib import asynccontextmanager

from fastapi import BackgroundTasks, Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from . import config, db, jobs
from .features import features_from_input
from .inference import Predictor

log = logging.getLogger("ml_service")
STATE: dict = {}
_lock = threading.Lock()   # satu penulisan skor/retrain dalam satu waktu


def predictor() -> Predictor:
    if "pred" not in STATE:
        raise HTTPException(503, "Model belum dimuat")
    return STATE["pred"]


def reload_predictor() -> Predictor:
    STATE["pred"] = Predictor()
    return STATE["pred"]


@asynccontextmanager
async def lifespan(app: FastAPI):
    STATE["engine"] = db.engine()
    try:
        reload_predictor()
    except Exception as e:  # service tetap hidup; /health melaporkan masalahnya
        log.exception("Gagal memuat model: %s", e)
    yield
    STATE["engine"].dispose()


app = FastAPI(title="SETIA ML Service", version="1.0", lifespan=lifespan)


def auth(authorization: str = Header(default="")):
    if authorization != f"Bearer {config.API_TOKEN}":
        raise HTTPException(401, "Token salah")


class PredictIn(BaseModel):
    recency: float = Field(ge=0)
    frequency: float = Field(ge=1)
    monetary: float = Field(gt=0)
    avg_basket_value: float = Field(gt=0)
    unique_products: float = Field(ge=1)
    tenure_days: float = Field(ge=0)


class RecommendIn(BaseModel):
    items: list[str]
    top_n: int = Field(default=5, ge=1, le=20)


class RetrainIn(BaseModel):
    components: list[str] = ["churn", "segment", "rules"]


@app.get("/health")
def health():
    eng = STATE.get("engine")
    pred = STATE.get("pred")
    ref = None
    db_ok = bool(eng) and db.ping(eng)
    if db_ok:
        try:
            ref = str(jobs.reference_date(eng).date())
        except Exception:
            ref = None
    return {"status": "ok" if pred and db_ok else "degraded", "model_version": pred.version if pred else None,
            "database": db_ok, "reference_date": ref}


@app.get("/model", dependencies=[Depends(auth)])
def model_summary():
    return predictor().summary()


@app.post("/predict", dependencies=[Depends(auth)])
def predict(body: PredictIn):
    pred = predictor()
    feats = features_from_input(body.model_dump())
    row = pred.predict_frame(feats).iloc[0].to_dict()
    return pred.to_payload(row)


@app.post("/score/customer/{customer_id}", dependencies=[Depends(auth)])
def score_customer(customer_id: int, trigger: str = "manual", invoice_id: int | None = None):
    if trigger not in {"invoice", "manual", "nightly", "import", "retrain"}:
        raise HTTPException(422, "trigger tidak dikenal")
    with _lock:
        res = jobs.score_customer(STATE["engine"], predictor(), customer_id, trigger=trigger, invoice_id=invoice_id)
    if res is None:
        raise HTTPException(404, "Pelanggan tidak punya transaksi pembelian")
    return res


@app.post("/recommend", dependencies=[Depends(auth)])
def recommend(body: RecommendIn):
    return {"items": body.items, "recommendations": predictor().recommend(body.items, body.top_n)}


def _run(job_name: str, fn):
    eng = STATE["engine"]
    with _lock:
        try:
            with db.job_run(eng, job_name, trigger="api") as st:
                st["rows"], st["message"] = fn()
        except Exception:
            log.exception("Job %s gagal", job_name)


@app.post("/jobs/score-all", dependencies=[Depends(auth)])
def job_score_all(bg: BackgroundTasks):
    def fn():
        n, scored, ref = jobs.score(STATE["engine"], predictor(), trigger="nightly")
        return n, f"tanggal acuan {ref.date()}"
    bg.add_task(_run, "score-all", fn)
    return {"queued": "score-all"}


@app.post("/jobs/sync", dependencies=[Depends(auth)])
def job_sync():
    pred = reload_predictor()
    with _lock, db.job_run(STATE["engine"], "sync", trigger="api") as st:
        st["rows"] = jobs.sync(STATE["engine"], pred)
    return {"model_version": pred.version, "rules": st["rows"]}


@app.post("/jobs/retrain", dependencies=[Depends(auth)])
def job_retrain(body: RetrainIn, bg: BackgroundTasks):
    bad = set(body.components) - {"churn", "segment", "rules"}
    if bad:
        raise HTTPException(422, f"komponen tidak dikenal: {sorted(bad)}")

    def fn():
        res = jobs.retrain(STATE["engine"], tuple(body.components))
        reload_predictor()
        return (1 if res["activated"] else 0), str(res)
    bg.add_task(_run, "retrain", fn)
    return {"queued": "retrain", "components": body.components}
