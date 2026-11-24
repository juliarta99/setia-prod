"""Lapisan keputusan: skor RFM, sel matriks, risiko, nilai, urgensi, kalimat "Kenapa?".

Semua aturan dibaca dari metadata model (notebook §5-6). Fungsi murni, tidak menyentuh DB.
"""
import numpy as np
import pandas as pd

URGENCY_ORDER = {"KRITIS": 1, "TINGGI": 2, "SEDANG": 3, "RUTIN": 4}

RFM_GROUP = {  # kelompok warna di UI (DESIGN_SYSTEM §2.5)
    "Champions": "pertahankan", "Loyal Customers": "pertahankan",
    "Potential Loyalists": "kembangkan", "Promising": "kembangkan", "New Customers": "kembangkan",
    "Need Attention": "ingatkan", "About to Sleep": "ingatkan",
    "At Risk": "selamatkan", "Can't Lose Them": "selamatkan", "Hibernating": "bangunkan",
}


def rfm_code(name: str) -> str:
    """'Can't Lose Them' -> 'cant_lose_them' (primary key ml_rfm_segments)."""
    return name.lower().replace("'", "").replace("’", "").replace(" ", "_")


def rfm_scores(recency, frequency, monetary, edges: dict):
    """Notebook §5.1: skor = 1 + jumlah batas kuintil < nilai; Recency dibalik; FM = floor((F+M)/2 + 0.5)."""
    r = 5 - np.searchsorted(edges["Recency"], np.asarray(recency, float), side="left")
    f = 1 + np.searchsorted(edges["Frequency"], np.asarray(frequency, float), side="left")
    m = 1 + np.searchsorted(edges["Monetary"], np.asarray(monetary, float), side="left")
    fm = np.floor((f + m) / 2 + 0.5).astype(int)
    return r.astype(int), f.astype(int), m.astype(int), fm


def band(value: float, bands) -> str:
    for lo, hi, name in bands:
        if lo <= value < hi:
            return name
    return bands[-1][2]


def value_tier(fm: int, tiers) -> str:
    return next(name for lo, hi, name in tiers if lo <= fm <= hi)


def fmt_num(x: float, dec: int = 0) -> str:
    s = f"{x:,.{dec}f}"
    return s.replace(",", "X").replace(".", ",").replace("X", ".")


def reasons(row: dict) -> list[str]:
    """Notebook §6.3 (narasi): maksimal 3 kalimat deterministik."""
    out = []
    rec, freq = int(row["Recency"]), int(row["Frequency"])
    if freq > 1:
        ritme = row["TenureDays"] / max(freq - 1, 1)
        if rec <= 1:
            out.append(f"Biasanya belanja tiap ± {fmt_num(ritme)} hari, dan baru saja belanja lagi.")
        else:
            out.append(f"Biasanya belanja tiap ± {fmt_num(ritme)} hari, sudah {fmt_num(rec)} hari tidak belanja "
                       f"({fmt_num(row['RecencyRatio'], 1)}× ritme normalnya).")
    else:
        out.append(f"Baru sekali belanja, {fmt_num(rec)} hari lalu.")
    out.append(f"Total belanja £ {fmt_num(row['Monetary'])} dalam {freq} invoice "
               f"(skor F = {row['F']}, M = {row['M']}).")
    out.append(f"Nilai {row['value_tier']} dan risiko churn {row['risk_level']}, sehingga urgensi {row['urgency']}.")
    return out


def decide(features: pd.DataFrame, p_churn: np.ndarray, meta: dict) -> pd.DataFrame:
    """Gabungkan lapisan 2 & 3 untuk banyak pelanggan sekaligus."""
    rm, pr = meta["rfm_matrix"], meta["priority"]
    out = features.copy()
    out["R"], out["F"], out["M"], out["FM"] = rfm_scores(out["Recency"], out["Frequency"], out["Monetary"], rm["edges"])
    out["rfm_segment"] = [rm["grid"][f"{r},{fm}"] for r, fm in zip(out["R"], out["FM"])]
    out["rfm_segment_code"] = out["rfm_segment"].map(rfm_code)
    out["churn_probability"] = np.asarray(p_churn, float)
    out["churn_label"] = (out["churn_probability"] >= meta["churn"]["threshold"]).astype(int)
    out["risk_level"] = [band(p, pr["risk_bands"]) for p in out["churn_probability"]]
    out["value_tier"] = [value_tier(fm, pr["value_tiers_by_fm"]) for fm in out["FM"]]
    out["urgency"] = [pr["grid"][f"{v}|{r}"] for v, r in zip(out["value_tier"], out["risk_level"])]
    out["urgency_order"] = out["urgency"].map(URGENCY_ORDER)
    out["expected_loss"] = (out["churn_probability"] * out["Monetary"]).round(2)
    out["reasons"] = [reasons(r) for r in out.to_dict("records")]
    return out
