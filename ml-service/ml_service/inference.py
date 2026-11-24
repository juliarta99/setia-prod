"""Predictor: memuat model aktif dan menghasilkan keputusan 4 lapisan."""
import pandas as pd

from . import decision, registry


def recommend_from_rules(rules: list, popular: list, items: list, top_n: int = 5) -> list[dict]:
    """Notebook §4: rule yang antecedent-nya ada di keranjang, urut lift lalu confidence; sisanya produk populer."""
    cart, best = set(items), {}
    for r in rules:
        if set(r["antecedents"]) <= cart:
            for c in r["consequents"]:
                if c not in cart and (c not in best or (r["lift"], r["confidence"]) > best[c][0]):
                    best[c] = ((r["lift"], r["confidence"]), r)
    recs = [{"product": c, "confidence": round(r["confidence"], 4), "lift": round(r["lift"], 2),
             "because_of": r["antecedents"], "source": "association_rule"}
            for c, (s, r) in sorted(best.items(), key=lambda kv: kv[1][0], reverse=True)]
    recs += [{"product": p, "confidence": None, "lift": None, "because_of": [], "source": "popular"}
             for p in popular if p not in cart and p not in best]
    return recs[:top_n]


class Predictor:
    def __init__(self, version: str = None, models_dir=None):
        self.bundle = registry.load_bundle(version, models_dir)
        self.meta = self.bundle["meta"]
        self.version = self.bundle["version"]

    def segment_info(self, cluster: int) -> dict:
        return self.meta["segment"]["clusters"][str(int(cluster))]

    def predict_frame(self, feats: pd.DataFrame) -> pd.DataFrame:
        """Fitur lengkap -> DataFrame berisi semua kolom keputusan."""
        if feats.empty:
            return feats
        p = self.bundle["churn"].predict_proba(feats[self.meta["churn"]["features"]])[:, 1]
        clusters = self.bundle["segment"].predict(feats[self.meta["segment"]["features"]])
        out = decision.decide(feats, p, self.meta)
        info = [self.segment_info(c) for c in clusters]
        out["segment_code"] = [i["code"] for i in info]
        out["segment_name"] = [i["name"] for i in info]
        return out

    def to_payload(self, row: dict) -> dict:
        """Satu baris predict_frame -> JSON respons API (CLAUDE.md §5)."""
        rm = self.meta["rfm_matrix"]
        seg = row["rfm_segment"]
        return {
            "features": {
                "recency": int(row["Recency"]), "frequency": int(row["Frequency"]),
                "monetary": round(float(row["Monetary"]), 2), "avg_basket_value": round(float(row["AvgBasketValue"]), 2),
                "unique_products": int(row["UniqueProducts"]), "tenure_days": int(row["TenureDays"]),
                "customer_age": int(row["CustomerAge"]), "recency_ratio": round(float(row["RecencyRatio"]), 3),
            },
            "segment": {"code": row["segment_code"], "name": row["segment_name"]},
            "rfm": {"r": int(row["R"]), "f": int(row["F"]), "m": int(row["M"]), "fm": int(row["FM"]),
                    "segment": seg, "segment_code": row["rfm_segment_code"], "name_id": rm["names_id"][seg],
                    "group": decision.RFM_GROUP[seg], "strategy": rm["strategies"][seg]},
            "churn": {"probability": round(float(row["churn_probability"]), 4), "label": int(row["churn_label"]),
                      "risk_level": row["risk_level"]},
            "priority": {"value_tier": row["value_tier"], "urgency": row["urgency"],
                         "sla": self.meta["priority"]["sla"][row["urgency"]],
                         "expected_loss": float(row["expected_loss"])},
            "reasons": row["reasons"],
        }

    def recommend(self, items: list, top_n: int = 5) -> list[dict]:
        return recommend_from_rules(self.bundle["rules"], self.bundle["popular"], items, top_n)

    def summary(self) -> dict:
        m = self.meta
        return {
            "version": self.version, "created_at": m.get("created_at"), "data": m.get("data"),
            "cap_upper": m["cleaning"]["cap_upper"],
            "churn": {k: m["churn"][k] for k in ("algorithm", "features", "threshold", "metrics", "n_customers", "churn_rate", "horizon_days")},
            "segment": {"k": m["segment"]["k"], "features": m["segment"]["features"], "metrics": m["segment"]["metrics"],
                        "n_customers": m["segment"]["n_customers"]},
            "rules": {k: m["rules"][k] for k in ("algorithm", "min_support", "min_confidence", "min_lift", "n_rules", "n_invoices", "n_products", "evaluation")},
            "rfm_edges": m["rfm_matrix"]["edges"], "rfm_source": m["rfm_matrix"]["source"],
        }

