"""Fitur dari ML service = fitur dari notebook (04_clustering_profil.csv)."""
from pathlib import Path

import pandas as pd
import pytest

from ml_service.features import build_features

DATA = Path(__file__).resolve().parents[2] / "data"


@pytest.mark.skipif(not (DATA / "04_clustering_profil.csv").exists(), reason="04_clustering_profil.csv tidak ada")
def test_features_match_notebook():
    trans = pd.read_csv(DATA / "01_transaksi_clean.csv", parse_dates=["InvoiceDate"], dtype={"Invoice": str, "StockCode": str})
    trans = trans.dropna(subset=["Customer ID"])
    trans["Customer ID"] = trans["Customer ID"].astype("int64")
    trans["IsCancelled"] = trans["IsCancelled"].astype(str).str.lower().isin(["true", "1"])
    ref = trans["InvoiceDate"].max() + pd.Timedelta(days=1)
    mine = build_features(trans, ref).set_index("Customer ID")
    nb = pd.read_csv(DATA / "04_clustering_profil.csv").set_index("Customer ID")
    assert len(mine) == len(nb)
    cols = ["Recency", "Frequency", "Monetary", "AvgBasketValue", "UniqueProducts", "TenureDays", "CustomerAge"]
    diff = (mine.loc[nb.index, cols] - nb[cols]).abs().max()
    assert (diff < 1e-6).all(), diff
