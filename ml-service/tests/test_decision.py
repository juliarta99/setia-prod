"""Aturan matriks RFM & prioritas identik dengan notebook (§5-6, predict_customer)."""
import numpy as np
import pandas as pd

from ml_service import decision
from ml_service.features import add_derived


def notebook_predict(meta, feat, p):
    """Salinan logika predict_customer() notebook §8 sebagai acuan."""
    rm, pr = meta["rfm_matrix"], meta["priority"]
    e = rm["edges"]
    r = 5 - int(np.searchsorted(e["Recency"], feat["Recency"], side="left"))
    f = 1 + int(np.searchsorted(e["Frequency"], feat["Frequency"], side="left"))
    m = 1 + int(np.searchsorted(e["Monetary"], feat["Monetary"], side="left"))
    fm = int(np.floor((f + m) / 2 + 0.5))
    risk = next(n for lo, hi, n in pr["risk_bands"] if lo <= p < hi)
    val = next(n for lo, hi, n in pr["value_tiers_by_fm"] if lo <= fm <= hi)
    return {"R": r, "F": f, "M": m, "FM": fm, "rfm_segment": rm["grid"][f"{r},{fm}"], "risk_level": risk,
            "urgency": pr["grid"][f"{val}|{risk}"]}


def test_grid_covers_25_cells_once(pred):
    grid = pred.meta["rfm_matrix"]["grid"]
    assert sorted(grid) == sorted(f"{r},{fm}" for r in range(1, 6) for fm in range(1, 6))
    assert set(grid.values()) == set(pred.meta["rfm_matrix"]["strategies"])


def test_decision_matches_notebook(pred):
    rng = np.random.default_rng(0)
    f = add_derived(pd.DataFrame({"Recency": rng.integers(0, 700, 300), "Frequency": rng.integers(1, 40, 300),
                                  "Monetary": rng.uniform(5, 20000, 300), "TenureDays": rng.integers(0, 700, 300),
                                  "AvgBasketValue": rng.uniform(1, 60, 300), "UniqueProducts": rng.integers(1, 300, 300)}))
    p = rng.uniform(0, 1, 300)
    out = decision.decide(f, p, pred.meta)
    for i, row in out.iterrows():
        ref = notebook_predict(pred.meta, row, p[i])
        for k, v in ref.items():
            assert row[k] == v, (k, row[k], v)


def test_edge_cells(pred):
    e = pred.meta["rfm_matrix"]["edges"]
    r, f, m, fm = decision.rfm_scores([e["Recency"][0]], [e["Frequency"][-1] + 1], [e["Monetary"][-1] + 1], e)
    assert (r[0], f[0], m[0], fm[0]) == (5, 5, 5, 5)


def test_rfm_code():
    assert decision.rfm_code("Can't Lose Them") == "cant_lose_them"
    assert decision.rfm_code("Champions") == "champions"
