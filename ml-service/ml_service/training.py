"""Retrain model + quality gate. Logika mengikuti notebook (§2 churn, §3 segmentasi, §4 rules, §5 matriks RFM, §9 gate).

Komponen yang gagal quality gate tetap memakai model aktif; komponen yang lolos diganti.
"""
from datetime import datetime

import numpy as np
import pandas as pd
from mlxtend.frequent_patterns import association_rules, fpgrowth
from sklearn.cluster import KMeans
from sklearn.ensemble import RandomForestClassifier
from sklearn.metrics import (adjusted_rand_score, davies_bouldin_score, roc_auc_score, roc_curve,
                             silhouette_score)
from sklearn.model_selection import StratifiedKFold, cross_val_predict, train_test_split
from sklearn.pipeline import make_pipeline
from sklearn.preprocessing import FunctionTransformer, StandardScaler

from . import config, decision
from .features import build_features

SEGMENT_CATALOG = [("LOYAL", "Pelanggan Loyal Bernilai Tinggi"), ("POTENSIAL", "Pelanggan Aktif Potensial"),
                   ("BERISIKO", "Pelanggan Mulai Hilang"), ("HILANG", "Pelanggan Hilang (Sekali Beli)")]
NEW_SEGMENT = ("BARU", "Pelanggan Baru")
PROFILE_COLS = ["Recency", "Frequency", "Monetary", "AvgBasketValue", "UniqueProducts", "CustomerAge", "TenureDays", "ReturnRate"]


def _log1p():
    return FunctionTransformer(np.log1p)


# ---------------- churn (notebook §2) ----------------
def train_churn(trans: pd.DataFrame, ref: pd.Timestamp, old_meta: dict) -> tuple:
    features = old_meta["churn"]["features"]
    params = {k.split("__")[-1]: int(v) for k, v in old_meta["churn"].get("params", {}).items()}
    cutoff = ref - pd.Timedelta(days=config.CHURN_DAYS)
    data = build_features(trans, cutoff)
    buyers = set(trans.loc[(trans["InvoiceDate"] >= cutoff) & (~trans["IsCancelled"]), "Customer ID"])
    data["Churn"] = (~data["Customer ID"].isin(buyers)).astype(int)
    X, y = data[features], data["Churn"]
    Xtr, Xte, ytr, yte = train_test_split(X, y, test_size=0.25, stratify=y, random_state=config.RANDOM_STATE)

    def pipe():
        return make_pipeline(_log1p(), RandomForestClassifier(n_estimators=300, random_state=config.RANDOM_STATE,
                                                              n_jobs=-1, **params))
    cv = StratifiedKFold(5, shuffle=True, random_state=config.RANDOM_STATE)
    oof = cross_val_predict(pipe(), Xtr, ytr, cv=cv, method="predict_proba")[:, 1]
    fpr, tpr, thr = roc_curve(ytr, oof)
    threshold = float(np.clip(thr[np.argmax(tpr - fpr)], 0, 1))
    test_model = pipe().fit(Xtr, ytr)
    p_te = test_model.predict_proba(Xte)[:, 1]
    pred = (p_te >= threshold).astype(int)
    tp, fp, fn = int(((pred == 1) & (yte == 1)).sum()), int(((pred == 1) & (yte == 0)).sum()), int(((pred == 0) & (yte == 1)).sum())
    prec, rec = tp / max(tp + fp, 1), tp / max(tp + fn, 1)
    metrics = {"cv_roc_auc": {"RandomForest": round(float(roc_auc_score(ytr, oof)), 4)},
               "test_roc_auc": round(float(roc_auc_score(yte, p_te)), 4),
               "test_accuracy": round(float((pred == yte).mean()), 4), "test_precision": round(prec, 4),
               "test_recall": round(rec, 4), "test_f1": round(2 * prec * rec / max(prec + rec, 1e-9), 4)}
    model = pipe().fit(X, y)
    meta = {**old_meta["churn"], "threshold": round(threshold, 4), "n_customers": int(len(data)),
            "churn_rate": round(float(y.mean()), 4), "metrics": metrics}
    return model, meta


# ---------------- segmentasi + matriks RFM (notebook §3, §5) ----------------
def _segment_pipeline(k, seed=config.RANDOM_STATE):
    return make_pipeline(_log1p(), StandardScaler(), KMeans(n_clusters=k, n_init=10, random_state=seed))


def train_segment(trans: pd.DataFrame, ref: pd.Timestamp, old_meta: dict) -> tuple:
    feats = old_meta["segment"]["features"]
    k = int(old_meta["segment"]["k"])
    clu = build_features(trans, ref)
    X = clu[feats].astype(float)
    model = _segment_pipeline(k).fit(X)
    Z = model[:-1].transform(X)
    labels = model[-1].labels_
    cen = pd.DataFrame(model[-1].cluster_centers_, columns=feats)
    new_c = int(cen["CustomerAge"].idxmin())
    rest = [c for c in cen.index if c != new_c]
    score = -cen.loc[rest, "Recency"] + cen.loc[rest, "Frequency"] + cen.loc[rest, "Monetary"] + cen.loc[rest, "UniqueProducts"]
    names = {new_c: NEW_SEGMENT}
    for i, c in enumerate(score.sort_values(ascending=False).index):
        names[int(c)] = SEGMENT_CATALOG[min(i, len(SEGMENT_CATALOG) - 1)]

    # matriks RFM: batas kuintil dari pelanggan saat ini, grid & strategi tetap dari jurnal (metadata lama)
    rm = dict(old_meta["rfm_matrix"])
    rm["edges"] = {c: [round(float(x), 4) for x in clu[c].quantile(rm["quantiles"])] for c in ["Recency", "Frequency", "Monetary"]}
    r, f, m, fm = decision.rfm_scores(clu["Recency"], clu["Frequency"], clu["Monetary"], rm["edges"])
    rfm_seg = pd.Series([rm["grid"][f"{a},{b}"] for a, b in zip(r, fm)], index=clu.index)

    clusters = {}
    ranked = {code: i + 1 for i, (code, _) in enumerate(SEGMENT_CATALOG + [NEW_SEGMENT])}
    for c in range(k):
        code, name = names[c]
        mask = labels == c
        dom = rfm_seg[mask].value_counts().idxmax()
        clusters[str(c)] = {"code": code, "name": name, "action": rm["strategies"][dom], "rank": ranked[code],
                            "median_profile": {col: round(float(clu.loc[mask, col].median()), 2) for col in PROFILE_COLS},
                            "size": int(mask.sum()), "rfm_dominant": dom}
    alt = _segment_pipeline(k, seed=7).fit(X)[-1].labels_
    metrics = {"silhouette": round(float(silhouette_score(Z, labels, sample_size=min(len(Z), 6000),
                                                          random_state=config.RANDOM_STATE)), 4),
               "davies_bouldin": round(float(davies_bouldin_score(Z, labels)), 4),
               "min_cluster_share": round(float(np.bincount(labels).min() / len(labels)), 4),
               "stability_ari": round(float(adjusted_rand_score(labels, alt)), 4)}
    meta = {**old_meta["segment"], "clusters": clusters, "metrics": metrics, "n_customers": int(len(clu))}
    return model, meta, rm


# ---------------- association rules (notebook §4) ----------------
def _baskets(df: pd.DataFrame) -> pd.DataFrame:
    src = df[(~df["IsCancelled"]) & (df["Quantity"] > 0)]
    keep = src["Description"].value_counts().loc[lambda s: s >= config.MIN_ITEM_FREQ_FOR_BASKET].index
    long = src[src["Description"].isin(keep)][["Invoice", "Description"]].drop_duplicates()
    return pd.crosstab(long["Invoice"], long["Description"]).astype(bool)


def _mine(basket: pd.DataFrame, rp: dict) -> list:
    fi = fpgrowth(basket, min_support=rp["min_support"], use_colnames=True, max_len=rp["max_len"])
    if fi.empty:
        return []
    r = association_rules(fi, metric="confidence", min_threshold=rp["min_confidence"])
    r = r[r["lift"] >= rp["min_lift"]]
    return [{"antecedents": sorted(a), "consequents": sorted(c), "support": round(float(s), 5),
             "confidence": round(float(cf), 4), "lift": round(float(l), 3)}
            for a, c, s, cf, l in r[["antecedents", "consequents", "support", "confidence", "lift"]].itertuples(index=False)]


def train_rules(trans: pd.DataFrame, ref: pd.Timestamp, old_meta: dict) -> tuple:
    from .inference import recommend_from_rules
    rp = {k: old_meta["rules"][k] for k in ("min_support", "min_confidence", "min_lift", "max_len")}
    split = ref - pd.Timedelta(days=config.CHURN_DAYS)
    old, new = trans[trans["InvoiceDate"] < split], trans[trans["InvoiceDate"] >= split]
    b_old = _baskets(old)
    rules_old = _mine(b_old, rp)
    pop_old = b_old.sum().sort_values(ascending=False).index[:50].tolist()
    tests = new[(~new["IsCancelled"]) & (new["Quantity"] > 0)].groupby("Invoice")["Description"].agg(lambda s: sorted(set(s)))
    tests = [x for x in tests if len(x) >= 2]
    rng = np.random.default_rng(config.RANDOM_STATE)
    hits = base = 0
    idx = rng.permutation(len(tests))[:5000]
    for i in idx:
        items = tests[i]
        hidden = items[rng.integers(len(items))]
        rest = [x for x in items if x != hidden]
        hits += hidden in [r["product"] for r in recommend_from_rules(rules_old, pop_old, rest, 5)]
        base += hidden in [p for p in pop_old if p not in rest][:5]
    n = max(len(idx), 1)
    basket = _baskets(trans)
    rules = _mine(basket, rp)
    popular = basket.sum().sort_values(ascending=False).index[:50].tolist()
    meta = {**old_meta["rules"], "n_invoices": int(basket.shape[0]), "n_products": int(basket.shape[1]),
            "n_rules": len(rules), "evaluation": {**old_meta["rules"].get("evaluation", {}),
                                                  "hit_rate_at_k": round(hits / n, 4), "popular_baseline": round(base / n, 4),
                                                  "k": 5, "n_test_invoices": int(n), "n_rules_train": len(rules_old)}}
    return rules, popular, meta


# ---------------- orkestrasi + gate ----------------
def retrain(trans: pd.DataFrame, ref: pd.Timestamp, active: dict, components=("churn", "segment", "rules")) -> tuple:
    """Kembalikan (bundle_baru, gate_result). bundle_baru = active bila tidak ada komponen yang lolos."""
    g = config.GATE
    om = active["meta"]
    new = {k: active[k] for k in ("churn", "segment", "rules", "popular")}
    meta = {k: v for k, v in om.items()}
    gate = {}
    if "churn" in components:
        model, cm = train_churn(trans, ref, om)
        auc, old_auc = cm["metrics"]["test_roc_auc"], om["churn"]["metrics"]["test_roc_auc"]
        ok = auc >= g["churn_min_auc"] and auc >= old_auc - g["churn_max_drop"]
        gate["churn"] = {"passed": ok, "test_roc_auc": auc, "active_roc_auc": old_auc}
        if ok:
            new["churn"], meta["churn"] = model, cm
    if "segment" in components:
        model, sm, rm = train_segment(trans, ref, om)
        ok = sm["metrics"]["silhouette"] >= g["segment_min_silhouette"] and sm["metrics"]["min_cluster_share"] >= g["segment_min_cluster_share"]
        gate["segment"] = {"passed": ok, **sm["metrics"]}
        if ok:
            new["segment"], meta["segment"], meta["rfm_matrix"] = model, sm, rm
    if "rules" in components:
        rules, popular, rmeta = train_rules(trans, ref, om)
        ok = len(rules) >= g["rules_min_count"]
        gate["rules"] = {"passed": ok, "n_rules": len(rules), "hit_rate_at_k": rmeta["evaluation"]["hit_rate_at_k"]}
        if ok:
            new["rules"], new["popular"], meta["rules"] = rules, popular, rmeta
    changed = any(v["passed"] for v in gate.values())
    if not changed:
        return None, gate
    version = datetime.now().strftime("%Y%m%d-%H%M%S")
    trans_ok = trans[~trans["IsCancelled"]]
    meta.update({"version": version, "created_at": datetime.now().isoformat(timespec="seconds"),
                 "data": {"n_transactions": int(len(trans)), "period_start": str(trans_ok["InvoiceDate"].min()),
                          "period_end": str(trans_ok["InvoiceDate"].max())}})
    return {"version": version, **new, "meta": meta}, gate
