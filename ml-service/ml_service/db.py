"""Akses database (SQLAlchemy Core).

Tabel dibuat oleh migration Laravel (web/database/migrations). Definisi di bawah adalah CERMIN
yang harus sama dengan DATABASE_SCHEMA.md. ML service hanya MEMBACA tabel transaksi dan MENULIS
tabel hasil ML (customer_ml_profiles, ml_*).
"""
import json
from contextlib import contextmanager
from datetime import datetime

import pandas as pd
from sqlalchemy import (JSON, BigInteger, Boolean, Column, Date, DateTime, Float, Integer, MetaData,
                        Numeric, SmallInteger, String, Table, Text, create_engine, delete, func,
                        insert, select, text, update)

from . import config, decision
from .features import to_internal

metadata = MetaData()

# ---------------- tabel transaksi (milik Laravel, dibaca) ----------------
customers = Table("customers", metadata,
    Column("id", BigInteger, primary_key=True), Column("name", String(120)), Column("email", String(160)),
    Column("country", String(80)), Column("created_at", DateTime), Column("updated_at", DateTime))

invoices = Table("invoices", metadata,
    Column("id", BigInteger, primary_key=True), Column("invoice_no", String(20)),
    Column("customer_id", BigInteger), Column("invoice_date", DateTime), Column("country", String(80)),
    Column("is_cancelled", Boolean), Column("source", String(10)))

invoice_items = Table("invoice_items", metadata,
    Column("id", BigInteger, primary_key=True), Column("invoice_id", BigInteger),
    Column("product_id", BigInteger), Column("stock_code", String(20)), Column("description", String(255)),
    Column("quantity", Integer), Column("unit_price", Numeric(10, 2)), Column("line_total", Numeric(12, 2)))

# ---------------- tabel hasil ML (ditulis ML service) ----------------
customer_ml_profiles = Table("customer_ml_profiles", metadata,
    Column("customer_id", BigInteger, primary_key=True), Column("model_version", String(32)),
    Column("reference_date", Date), Column("scored_at", DateTime),
    Column("recency", Integer), Column("frequency", Integer), Column("monetary", Numeric(12, 2)),
    Column("avg_basket_value", Numeric(10, 2)), Column("unique_products", Integer), Column("tenure_days", Integer),
    Column("customer_age", Integer), Column("recency_ratio", Numeric(10, 3)), Column("return_rate", Numeric(5, 4)),
    Column("last_invoice_at", DateTime), Column("segment_code", String(16)),
    Column("r_score", SmallInteger), Column("f_score", SmallInteger), Column("m_score", SmallInteger),
    Column("fm_score", SmallInteger), Column("rfm_segment_code", String(32)),
    Column("churn_probability", Numeric(6, 4)), Column("churn_label", SmallInteger), Column("risk_level", String(8)),
    Column("value_tier", String(8)), Column("urgency", String(8)), Column("urgency_order", SmallInteger),
    Column("expected_loss", Numeric(12, 2)), Column("reasons", JSON),
    Column("previous_rfm_segment_code", String(32)), Column("previous_urgency", String(8)),
    Column("previous_churn_probability", Numeric(6, 4)), Column("updated_at", DateTime))

ml_prediction_logs = Table("ml_prediction_logs", metadata,
    Column("id", BigInteger, primary_key=True, autoincrement=True), Column("customer_id", BigInteger),
    Column("model_version", String(32)), Column("triggered_by", String(10)), Column("invoice_id", BigInteger),
    Column("churn_probability", Numeric(6, 4)), Column("risk_level", String(8)), Column("segment_code", String(16)),
    Column("rfm_segment_code", String(32)), Column("urgency", String(8)), Column("r_score", SmallInteger),
    Column("fm_score", SmallInteger), Column("created_at", DateTime))

ml_model_versions = Table("ml_model_versions", metadata,
    Column("version", String(32), primary_key=True), Column("status", String(10)),
    Column("churn_algorithm", String(40)), Column("churn_test_auc", Numeric(5, 4)),
    Column("churn_threshold", Numeric(5, 4)), Column("segment_k", SmallInteger),
    Column("segment_silhouette", Numeric(5, 4)), Column("rules_count", Integer), Column("rules_hit_at5", Numeric(5, 4)),
    Column("rfm_edges", JSON), Column("gate_result", JSON), Column("metadata", JSON),
    Column("created_at", DateTime), Column("activated_at", DateTime))

ml_segments = Table("ml_segments", metadata,
    Column("code", String(16), primary_key=True), Column("name", String(80)), Column("description", Text),
    Column("dominant_rfm_segment_code", String(32)), Column("default_action", Text), Column("median_profile", JSON),
    Column("customer_count", Integer), Column("revenue_share", Numeric(5, 4)), Column("sort_order", SmallInteger),
    Column("model_version", String(32)))

ml_association_rules = Table("ml_association_rules", metadata,
    Column("id", BigInteger, primary_key=True, autoincrement=True), Column("model_version", String(32)),
    Column("antecedents", JSON), Column("consequents", JSON), Column("antecedent_key", String(255)),
    Column("support", Numeric(8, 5)), Column("confidence", Numeric(8, 5)), Column("lift", Numeric(10, 3)))

ml_popular_products = Table("ml_popular_products", metadata,
    Column("id", BigInteger, primary_key=True, autoincrement=True), Column("model_version", String(32)),
    Column("rank", SmallInteger), Column("description", String(255)))

ml_rfm_segments = Table("ml_rfm_segments", metadata,
    Column("code", String(32), primary_key=True), Column("name_en", String(40)), Column("name_id", String(40)),
    Column("r_min", SmallInteger), Column("r_max", SmallInteger), Column("fm_min", SmallInteger),
    Column("fm_max", SmallInteger), Column("action_group", String(12)), Column("strategy", Text),
    Column("source", String(200)), Column("sort_order", SmallInteger))

ml_priority_rules = Table("ml_priority_rules", metadata,
    Column("value_tier", String(8), primary_key=True), Column("risk_level", String(8), primary_key=True),
    Column("urgency", String(8)), Column("sla_days", SmallInteger), Column("sla_label", String(60)))

ml_job_runs = Table("ml_job_runs", metadata,
    Column("id", BigInteger, primary_key=True, autoincrement=True), Column("job_name", String(30)),
    Column("status", String(10)), Column("triggered_by", String(20)), Column("rows_affected", Integer),
    Column("message", Text), Column("started_at", DateTime), Column("finished_at", DateTime))

SEGMENT_DESCRIPTIONS = {
    "LOYAL": "Sering belanja, baru saja belanja, total belanja dan ragam produk paling besar. Menopang mayoritas pendapatan.",
    "POTENSIAL": "Beberapa kali belanja dengan nilai menengah, tetapi belum rutin. Segmen terbesar dan paling beragam.",
    "BERISIKO": "Pernah belanja lebih dari sekali, tetapi sudah sekitar 10 bulan tidak kembali.",
    "HILANG": "Hanya sekali belanja, lebih dari setahun lalu. Nilai terendah.",
    "BARU": "Baru datang (umur pelanggan sekitar 2 bulan) dengan satu kali belanja. Kuncinya pembelian kedua.",
}
SEGMENT_ORDER = {"LOYAL": 1, "POTENSIAL": 2, "BERISIKO": 3, "HILANG": 4, "BARU": 5}
SLA_DAYS = {"KRITIS": 7, "TINGGI": 14, "SEDANG": 30, "RUTIN": None}


def engine(url: str = None):
    return create_engine(url or config.DATABASE_URL, pool_pre_ping=True, future=True)


def create_dev_schema(eng) -> None:
    """HANYA untuk test/pengembangan ML service tanpa Laravel. Di aplikasi, migration Laravel yang membuat tabel."""
    metadata.create_all(eng)


# ---------------- baca ----------------
def read_transactions(eng, customer_ids=None) -> pd.DataFrame:
    q = (select(invoices.c.invoice_no, invoices.c.customer_id, invoices.c.invoice_date, invoices.c.country,
                invoices.c.is_cancelled, invoice_items.c.stock_code, invoice_items.c.description,
                invoice_items.c.quantity, invoice_items.c.unit_price, invoice_items.c.line_total)
         .select_from(invoices.join(invoice_items, invoice_items.c.invoice_id == invoices.c.id))
         .where(invoices.c.customer_id.is_not(None)))
    if customer_ids is not None:
        q = q.where(invoices.c.customer_id.in_([int(c) for c in customer_ids]))
    with eng.connect() as con:
        rows = pd.read_sql(q, con)
    return to_internal(rows) if not rows.empty else rows


def max_invoice_date(eng):
    with eng.connect() as con:
        return con.execute(select(func.max(invoices.c.invoice_date))).scalar()


def read_profiles(eng, customer_ids) -> dict:
    with eng.connect() as con:
        rows = con.execute(select(customer_ml_profiles).where(
            customer_ml_profiles.c.customer_id.in_([int(c) for c in customer_ids]))).mappings().all()
    return {int(r["customer_id"]): dict(r) for r in rows}


def active_version(eng):
    with eng.connect() as con:
        return con.execute(select(ml_model_versions.c.version).where(ml_model_versions.c.status == "active")).scalar()


# ---------------- tulis hasil scoring ----------------
def _num(x, dec=None):
    if x is None or (isinstance(x, float) and pd.isna(x)):
        return None
    return round(float(x), dec) if dec is not None else float(x)


def write_scores(eng, scored: pd.DataFrame, version: str, ref_date, trigger: str = "nightly",
                 invoice_id: int = None, batch: int = 1000) -> int:
    """Upsert customer_ml_profiles (menyimpan sel/urgensi sebelumnya) + catat ml_prediction_logs."""
    if scored.empty:
        return 0
    now = datetime.now().replace(microsecond=0)
    ids = scored["Customer ID"].astype(int).tolist()
    prev = {}
    for i in range(0, len(ids), 5000):
        prev.update(read_profiles(eng, ids[i:i + 5000]))
    profiles, logs = [], []
    for r in scored.to_dict("records"):
        cid = int(r["Customer ID"])
        old = prev.get(cid)
        profiles.append({
            "customer_id": cid, "model_version": version, "reference_date": pd.Timestamp(ref_date).date(),
            "scored_at": now, "recency": int(r["Recency"]), "frequency": int(r["Frequency"]),
            "monetary": _num(r["Monetary"], 2), "avg_basket_value": _num(r["AvgBasketValue"], 2),
            "unique_products": int(r["UniqueProducts"]), "tenure_days": int(r["TenureDays"]),
            "customer_age": int(r["CustomerAge"]), "recency_ratio": _num(r["RecencyRatio"], 3),
            "return_rate": _num(r.get("ReturnRate"), 4),
            "last_invoice_at": pd.Timestamp(r["LastInvoiceAt"]).to_pydatetime() if r.get("LastInvoiceAt") is not None else None,
            "segment_code": r["segment_code"], "r_score": int(r["R"]), "f_score": int(r["F"]), "m_score": int(r["M"]),
            "fm_score": int(r["FM"]), "rfm_segment_code": r["rfm_segment_code"],
            "churn_probability": _num(r["churn_probability"], 4), "churn_label": int(r["churn_label"]),
            "risk_level": r["risk_level"], "value_tier": r["value_tier"], "urgency": r["urgency"],
            "urgency_order": int(r["urgency_order"]), "expected_loss": _num(r["expected_loss"], 2),
            "reasons": r["reasons"],
            "previous_rfm_segment_code": old["rfm_segment_code"] if old else None,
            "previous_urgency": old["urgency"] if old else None,
            "previous_churn_probability": old["churn_probability"] if old else None,
            "updated_at": now})
        logs.append({"customer_id": cid, "model_version": version, "triggered_by": trigger, "invoice_id": invoice_id,
                     "churn_probability": _num(r["churn_probability"], 4), "risk_level": r["risk_level"],
                     "segment_code": r["segment_code"], "rfm_segment_code": r["rfm_segment_code"],
                     "urgency": r["urgency"], "r_score": int(r["R"]), "fm_score": int(r["FM"]), "created_at": now})
    with eng.begin() as con:
        for i in range(0, len(profiles), batch):
            chunk = profiles[i:i + batch]
            con.execute(delete(customer_ml_profiles).where(
                customer_ml_profiles.c.customer_id.in_([p["customer_id"] for p in chunk])))
            con.execute(insert(customer_ml_profiles), chunk)
        for i in range(0, len(logs), batch):
            con.execute(insert(ml_prediction_logs), logs[i:i + batch])
    return len(profiles)


def remove_profiles_without_purchase(eng, keep_ids) -> int:
    """Pelanggan yang tidak lagi punya pembelian valid dihapus dari tabel keputusan."""
    keep = {int(i) for i in keep_ids}
    with eng.begin() as con:
        existing = [r[0] for r in con.execute(select(customer_ml_profiles.c.customer_id))]
        gone = [c for c in existing if c not in keep]
        for i in range(0, len(gone), 1000):
            con.execute(delete(customer_ml_profiles).where(customer_ml_profiles.c.customer_id.in_(gone[i:i + 1000])))
    return len(gone)


def refresh_segment_stats(eng) -> None:
    """Jumlah pelanggan & porsi pendapatan per segmen dari tabel keputusan terkini."""
    with eng.begin() as con:
        total = con.execute(select(func.sum(customer_ml_profiles.c.monetary))).scalar() or 0
        rows = con.execute(select(customer_ml_profiles.c.segment_code, func.count(), func.sum(customer_ml_profiles.c.monetary))
                           .group_by(customer_ml_profiles.c.segment_code)).all()
        for code, n, rev in rows:
            con.execute(update(ml_segments).where(ml_segments.c.code == code).values(
                customer_count=int(n), revenue_share=round(float(rev or 0) / float(total), 4) if total else 0))


# ---------------- sinkron katalog model ----------------
def register_version(eng, meta: dict, status: str, gate_result: dict = None) -> None:
    now = datetime.now().replace(microsecond=0)
    row = {"version": meta["version"], "status": status, "churn_algorithm": meta["churn"]["algorithm"],
           "churn_test_auc": meta["churn"]["metrics"]["test_roc_auc"], "churn_threshold": meta["churn"]["threshold"],
           "segment_k": meta["segment"]["k"], "segment_silhouette": meta["segment"]["metrics"]["silhouette"],
           "rules_count": meta["rules"]["n_rules"], "rules_hit_at5": meta["rules"]["evaluation"]["hit_rate_at_k"],
           "rfm_edges": meta["rfm_matrix"]["edges"], "gate_result": gate_result,
           "metadata": json.loads(json.dumps(meta, default=str)),
           "created_at": pd.Timestamp(meta.get("created_at", now)).to_pydatetime(),
           "activated_at": now if status == "active" else None}
    with eng.begin() as con:
        if status == "active":
            con.execute(update(ml_model_versions).where(ml_model_versions.c.status == "active").values(status="archived"))
        con.execute(delete(ml_model_versions).where(ml_model_versions.c.version == meta["version"]))
        con.execute(insert(ml_model_versions), [row])


def sync_model_tables(eng, bundle: dict) -> None:
    """Salin katalog dari model aktif ke DB: segmen, aturan matriks RFM, aturan prioritas, rules, produk populer."""
    meta, version = bundle["meta"], bundle["version"]
    rm, pr = meta["rfm_matrix"], meta["priority"]
    seg_rows = []
    for info in meta["segment"]["clusters"].values():
        dom = info.get("rfm_dominant")
        seg_rows.append({"code": info["code"], "name": info["name"],
                         "description": SEGMENT_DESCRIPTIONS.get(info["code"], ""),
                         "dominant_rfm_segment_code": decision.rfm_code(dom) if dom else None,
                         "default_action": info.get("action"), "median_profile": info.get("median_profile"),
                         "customer_count": info.get("size"), "revenue_share": None,
                         "sort_order": SEGMENT_ORDER.get(info["code"], 9), "model_version": version})
    # rentang sel dihitung dari grid metadata (bukan ditulis ulang)
    ranges = {}
    for key, seg in rm["grid"].items():
        r, fm = (int(x) for x in key.split(","))
        a = ranges.setdefault(seg, [9, 0, 9, 0])
        a[0], a[1], a[2], a[3] = min(a[0], r), max(a[1], r), min(a[2], fm), max(a[3], fm)
    rfm_rows = [{"code": decision.rfm_code(s), "name_en": s, "name_id": rm["names_id"][s],
                 "r_min": ranges[s][0], "r_max": ranges[s][1], "fm_min": ranges[s][2], "fm_max": ranges[s][3],
                 "action_group": decision.RFM_GROUP[s], "strategy": rm["strategies"][s], "source": rm["source"],
                 "sort_order": i + 1} for i, s in enumerate(rm["strategies"])]
    prio_rows = [{"value_tier": k.split("|")[0], "risk_level": k.split("|")[1], "urgency": u,
                  "sla_days": SLA_DAYS[u], "sla_label": pr["sla"][u]} for k, u in pr["grid"].items()]
    rule_rows = [{"model_version": version, "antecedents": r["antecedents"], "consequents": r["consequents"],
                  "antecedent_key": "|".join(sorted(r["antecedents"]))[:255], "support": r["support"],
                  "confidence": r["confidence"], "lift": r["lift"]} for r in bundle["rules"]]
    pop_rows = [{"model_version": version, "rank": i + 1, "description": p} for i, p in enumerate(bundle["popular"])]
    with eng.begin() as con:
        for t, rows in [(ml_segments, seg_rows), (ml_rfm_segments, rfm_rows), (ml_priority_rules, prio_rows)]:
            con.execute(delete(t))
            con.execute(insert(t), rows)
        con.execute(delete(ml_association_rules))
        for i in range(0, len(rule_rows), 1000):
            con.execute(insert(ml_association_rules), rule_rows[i:i + 1000])
        con.execute(delete(ml_popular_products))
        con.execute(insert(ml_popular_products), pop_rows)


# ---------------- job runs ----------------
@contextmanager
def job_run(eng, job_name: str, trigger: str = "manual"):
    with eng.begin() as con:
        run_id = con.execute(insert(ml_job_runs).values(job_name=job_name, status="running", triggered_by=trigger,
                                                         started_at=datetime.now().replace(microsecond=0))).inserted_primary_key[0]
    state = {"rows": None, "message": None, "status": "success"}
    try:
        yield state
    except Exception as e:  # dicatat lalu diteruskan
        state["status"], state["message"] = "failed", f"{type(e).__name__}: {e}"[:2000]
        raise
    finally:
        with eng.begin() as con:
            con.execute(update(ml_job_runs).where(ml_job_runs.c.id == run_id).values(
                status=state["status"], rows_affected=state["rows"], message=state["message"],
                finished_at=datetime.now().replace(microsecond=0)))


def ping(eng) -> bool:
    try:
        with eng.connect() as con:
            con.execute(text("SELECT 1"))
        return True
    except Exception:
        return False
