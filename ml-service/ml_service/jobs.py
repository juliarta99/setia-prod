"""Job batch & fungsi layanan yang dipakai CLI dan API.

CLI:
    python -m ml_service.jobs sync
    python -m ml_service.jobs score-all
    python -m ml_service.jobs score-customer 14590
    python -m ml_service.jobs retrain [--components churn segment rules]
    python -m ml_service.jobs status
"""
import argparse
import json
import logging

import pandas as pd

from . import config, db, registry
from .features import build_features
from .inference import Predictor

log = logging.getLogger("ml_service")


def reference_date(eng) -> pd.Timestamp:
    """Tanggal acuan global (CLAUDE.md §6)."""
    mode = config.REFERENCE_DATE_MODE
    if mode == "now":
        return pd.Timestamp.now().normalize() + pd.Timedelta(days=1)
    if mode == "max_data":
        mx = db.max_invoice_date(eng)
        return pd.Timestamp(mx) + pd.Timedelta(days=1) if mx is not None else pd.Timestamp.now().normalize()
    return pd.Timestamp(mode)


def ensure_synced(eng, pred: Predictor) -> None:
    """Pastikan DB mengenal versi model aktif (katalog segmen, aturan, rules)."""
    if db.active_version(eng) != pred.version:
        db.register_version(eng, pred.meta, "active")
        db.sync_model_tables(eng, pred.bundle)


def sync(eng, pred: Predictor) -> int:
    db.register_version(eng, pred.meta, "active")
    db.sync_model_tables(eng, pred.bundle)
    db.refresh_segment_stats(eng)
    return len(pred.bundle["rules"])


def score(eng, pred: Predictor, customer_ids=None, trigger="nightly", invoice_id=None) -> tuple:
    """Hitung ulang fitur + keputusan. Kembalikan (jumlah, DataFrame hasil, tanggal acuan)."""
    ensure_synced(eng, pred)
    ref = reference_date(eng)
    trans = db.read_transactions(eng, customer_ids)
    if trans is None or trans.empty:
        return 0, pd.DataFrame(), ref
    feats = build_features(trans, ref)
    scored = pred.predict_frame(feats)
    n = db.write_scores(eng, scored, pred.version, ref, trigger=trigger, invoice_id=invoice_id)
    if customer_ids is None:
        db.remove_profiles_without_purchase(eng, feats["Customer ID"].tolist())
        db.refresh_segment_stats(eng)
    return n, scored, ref


def score_customer(eng, pred: Predictor, customer_id: int, trigger="manual", invoice_id=None) -> dict:
    before = db.read_profiles(eng, [customer_id]).get(int(customer_id))
    n, scored, ref = score(eng, pred, [customer_id], trigger=trigger, invoice_id=invoice_id)
    if not n:
        return None
    after = pred.to_payload(scored.iloc[0].to_dict())
    b = None
    if before:
        b = {"risk_level": before["risk_level"], "churn_probability": float(before["churn_probability"]),
             "segment_code": before["segment_code"], "rfm_segment_code": before["rfm_segment_code"],
             "urgency": before["urgency"]}
    return {"customer_id": int(customer_id), "model_version": pred.version, "reference_date": str(ref.date()),
            "before": b, "after": after}


def retrain(eng, components=("churn", "segment", "rules")) -> dict:
    from . import training
    active = registry.load_bundle()
    trans = db.read_transactions(eng)
    ref = reference_date(eng)
    bundle, gate = training.retrain(trans, ref, active, components)
    if bundle is None:
        return {"activated": False, "gate": gate, "version": active["version"]}
    registry.save_bundle(bundle, activate=True)
    pred = Predictor()
    db.register_version(eng, pred.meta, "active", gate_result=gate)
    db.sync_model_tables(eng, pred.bundle)
    score(eng, pred, trigger="retrain")
    return {"activated": True, "gate": gate, "version": pred.version}


def main(argv=None):
    logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(message)s")
    ap = argparse.ArgumentParser(prog="ml_service.jobs")
    sub = ap.add_subparsers(dest="cmd", required=True)
    sub.add_parser("sync")
    sub.add_parser("score-all")
    sc = sub.add_parser("score-customer")
    sc.add_argument("customer_id", type=int)
    rt = sub.add_parser("retrain")
    rt.add_argument("--components", nargs="+", default=["churn", "segment", "rules"])
    sub.add_parser("status")
    sub.add_parser("dev-schema", help="buat tabel tanpa Laravel (hanya untuk test)")
    a = ap.parse_args(argv)
    eng = db.engine()
    if a.cmd == "dev-schema":
        db.create_dev_schema(eng)
        print("schema dev dibuat")
        return
    if a.cmd == "status":
        print(json.dumps({"model_version": registry.current_version(), "db_active_version": db.active_version(eng),
                          "reference_date": str(reference_date(eng).date()), "versions": registry.list_versions()}, indent=2))
        return
    pred = Predictor()
    job = {"sync": "sync", "score-all": "score-all", "score-customer": "score-customer", "retrain": "retrain"}[a.cmd]
    with db.job_run(eng, job, trigger="cli") as st:
        if a.cmd == "sync":
            st["rows"] = sync(eng, pred)
            print(f"sinkron model {pred.version}: {st['rows']} rules")
        elif a.cmd == "score-all":
            st["rows"], scored, ref = score(eng, pred, trigger="manual")
            print(f"{st['rows']} pelanggan dihitung (tanggal acuan {ref.date()})")
            print(scored["urgency"].value_counts().to_string())
        elif a.cmd == "score-customer":
            res = score_customer(eng, pred, a.customer_id)
            st["rows"] = 1 if res else 0
            print(json.dumps(res, ensure_ascii=False, indent=2, default=str))
        elif a.cmd == "retrain":
            res = retrain(eng, tuple(a.components))
            st["message"] = json.dumps(res, default=str)
            print(json.dumps(res, indent=2, default=str))


if __name__ == "__main__":
    main()
