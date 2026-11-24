"""Konfigurasi ML service. Nilai dibaca dari ml-service/.env (lihat .env.example)."""
import os
from pathlib import Path

from dotenv import load_dotenv

BASE_DIR = Path(__file__).resolve().parent.parent
load_dotenv(BASE_DIR / ".env")

DATABASE_URL = os.getenv("DATABASE_URL", "mysql+pymysql://setia:setia@127.0.0.1:3306/setia")
API_TOKEN = os.getenv("ML_API_TOKEN", "setia-demo-token")

_models = Path(os.getenv("MODELS_DIR", "models"))
MODELS_DIR = _models if _models.is_absolute() else BASE_DIR / _models

# max_data -> tanggal acuan = invoice terakhir di DB + 1 hari (dataset Online Retail II berakhir 9 Des 2011)
# now      -> tanggal acuan = hari ini (data operasional sungguhan)
# YYYY-MM-DD -> tanggal tetap
REFERENCE_DATE_MODE = os.getenv("ML_REFERENCE_DATE_MODE", "max_data")

# Notebook §1: horizon churn & parameter yang tidak tersimpan di metadata
CHURN_DAYS = 90
RANDOM_STATE = 42
MIN_ITEM_FREQ_FOR_BASKET = 50
RECENT_ITEMS_FOR_RECS = 10

# Quality gate (notebook §9)
GATE = {
    "churn_min_auc": 0.70,
    "churn_max_drop": 0.02,
    "segment_min_silhouette": 0.20,
    "segment_min_cluster_share": 0.05,
    "rules_min_count": 20,
}
