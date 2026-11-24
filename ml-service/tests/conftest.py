import os

import pytest

os.environ.setdefault("DATABASE_URL", "mysql+pymysql://setia:setia@127.0.0.1:3306/setia_mltest")
os.environ.setdefault("ML_API_TOKEN", "test-token")


@pytest.fixture(scope="session", autouse=True)
def dev_schema():
    """Database test (default: setia_mltest) harus sudah dibuat; tabelnya dibuat otomatis bila belum ada."""
    from ml_service import db
    db.create_dev_schema(db.engine())


@pytest.fixture(scope="session")
def pred():
    from ml_service.inference import Predictor
    return Predictor()
