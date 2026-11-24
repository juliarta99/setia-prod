"""Cleaning & pembentukan fitur pelanggan. Identik dengan notebook (§1 build_features, add_derived)."""
import numpy as np
import pandas as pd

TRANS_COLUMNS = ["Invoice", "StockCode", "Description", "Quantity", "InvoiceDate", "Price",
                 "Customer ID", "Country", "IsCancelled", "TotalPrice"]


def to_internal(rows: pd.DataFrame) -> pd.DataFrame:
    """Baris DB (invoices JOIN invoice_items) -> kolom bernama seperti dataset/notebook."""
    df = rows.rename(columns={
        "invoice_no": "Invoice", "stock_code": "StockCode", "description": "Description",
        "quantity": "Quantity", "invoice_date": "InvoiceDate", "unit_price": "Price",
        "customer_id": "Customer ID", "country": "Country", "is_cancelled": "IsCancelled",
        "line_total": "TotalPrice"})
    df["InvoiceDate"] = pd.to_datetime(df["InvoiceDate"])
    df["IsCancelled"] = df["IsCancelled"].astype(bool)
    for c in ["Quantity", "Price", "TotalPrice"]:
        df[c] = pd.to_numeric(df[c]).astype(float)
    df["Customer ID"] = df["Customer ID"].astype("int64")
    return df


def cap_transactions(df: pd.DataFrame, cap_upper: dict) -> pd.DataFrame:
    """Notebook §7: transaksi baru dibersihkan dengan batas capping data training."""
    df = df.copy()
    df["Quantity"] = df["Quantity"].clip(upper=cap_upper["Quantity"])
    df["Price"] = df["Price"].clip(upper=cap_upper["Price"])
    df["TotalPrice"] = df["Quantity"] * df["Price"]
    return df


def add_derived(f: pd.DataFrame) -> pd.DataFrame:
    """Notebook §1: CustomerAge & RecencyRatio dari Recency, Frequency, TenureDays."""
    f = f.copy()
    f["CustomerAge"] = f["Recency"] + f["TenureDays"]
    avg_interval = np.where(f["Frequency"] > 1, f["TenureDays"] / (f["Frequency"] - 1).clip(lower=1), f["CustomerAge"])
    f["AvgInterval"] = avg_interval
    f["RecencyRatio"] = f["Recency"] / (avg_interval + 1)
    return f


def build_features(df: pd.DataFrame, ref_date: pd.Timestamp) -> pd.DataFrame:
    """Notebook §1: fitur per pelanggan dari transaksi sebelum ref_date (hanya Monetary > 0)."""
    hist = df[df["InvoiceDate"] < ref_date]
    buy = hist[~hist["IsCancelled"]]
    if buy.empty:
        return pd.DataFrame()
    f = buy.groupby("Customer ID").agg(
        Recency=("InvoiceDate", lambda x: (ref_date - x.max()).days), Frequency=("Invoice", "nunique"),
        Monetary=("TotalPrice", "sum"), AvgBasketValue=("TotalPrice", "mean"),
        UniqueProducts=("StockCode", "nunique"), First=("InvoiceDate", "min"), Last=("InvoiceDate", "max")).reset_index()
    f["TenureDays"] = (f["Last"] - f["First"]).dt.days
    canc = hist[hist["IsCancelled"]].groupby("Customer ID")["Invoice"].nunique()
    f["ReturnRate"] = (f["Customer ID"].map(canc).fillna(0) / f["Frequency"]).clip(upper=1)
    f = f.rename(columns={"Last": "LastInvoiceAt"}).drop(columns=["First"])
    f = add_derived(f)
    return f[f["Monetary"] > 0].reset_index(drop=True)


def features_from_input(d: dict) -> pd.DataFrame:
    """Simulasi: fitur dasar dari form -> DataFrame lengkap (dengan CustomerAge & RecencyRatio)."""
    f = pd.DataFrame([{
        "Recency": float(d["recency"]), "Frequency": float(d["frequency"]), "Monetary": float(d["monetary"]),
        "AvgBasketValue": float(d["avg_basket_value"]), "UniqueProducts": float(d["unique_products"]),
        "TenureDays": float(d["tenure_days"]), "ReturnRate": 0.0}])
    return add_derived(f)
