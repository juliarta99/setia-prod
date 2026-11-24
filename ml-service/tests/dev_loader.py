"""Pemuat data untuk test ML service TANPA Laravel (di aplikasi, gunakan `php artisan setia:import`)."""
import pandas as pd
from sqlalchemy import text

from ml_service import db


def load_csv(eng, csv_path, customer_ids=None, limit_customers=None):
    df = pd.read_csv(csv_path, dtype={"Invoice": str, "StockCode": str}, parse_dates=["InvoiceDate"])
    df = df.dropna(subset=["Customer ID"])
    df["Customer ID"] = df["Customer ID"].astype("int64")
    if limit_customers:
        keep = sorted(df["Customer ID"].unique())[:limit_customers]
        df = df[df["Customer ID"].isin(keep)]
    if customer_ids is not None:
        df = df[df["Customer ID"].isin(customer_ids)]
    df["IsCancelled"] = df["IsCancelled"].astype(str).str.lower().isin(["true", "1"])
    with eng.begin() as con:
        for t in ["invoice_items", "invoices", "customers"]:
            con.execute(text(f"DELETE FROM {t}"))
    cust = df.groupby("Customer ID")["Country"].last().reset_index()
    cust.columns = ["id", "country"]
    inv = df.groupby("Invoice").agg(customer_id=("Customer ID", "first"), invoice_date=("InvoiceDate", "min"),
                                     country=("Country", "first"), is_cancelled=("IsCancelled", "first")).reset_index()
    inv = inv.rename(columns={"Invoice": "invoice_no"})
    inv["id"] = range(1, len(inv) + 1)
    inv["source"] = "dataset"
    idmap = dict(zip(inv["invoice_no"], inv["id"]))
    items = pd.DataFrame({"invoice_id": df["Invoice"].map(idmap), "stock_code": df["StockCode"],
                          "description": df["Description"].fillna(""), "quantity": df["Quantity"],
                          "unit_price": df["Price"], "line_total": df["TotalPrice"]})
    with eng.begin() as con:
        cust.to_sql("customers", con, if_exists="append", index=False, chunksize=5000)
        inv.to_sql("invoices", con, if_exists="append", index=False, chunksize=5000)
        items.to_sql("invoice_items", con, if_exists="append", index=False, chunksize=5000, method="multi")
    return len(cust), len(inv), len(items)
