"""API: preset kasus, rekomendasi, autentikasi, scoring pelanggan."""
import pytest
from fastapi.testclient import TestClient

from ml_service.api import app

H = {"Authorization": "Bearer test-token"}

CASE_B = dict(recency=335, frequency=20, monetary=2982, avg_basket_value=17, unique_products=100, tenure_days=304)
CASE_A = dict(recency=5, frequency=25, monetary=9000, avg_basket_value=22, unique_products=180, tenure_days=600)
CASE_H = dict(recency=420, frequency=1, monetary=150, avg_basket_value=15, unique_products=10, tenure_days=0)


@pytest.fixture(scope="module")
def client():
    with TestClient(app) as c:
        yield c


def test_auth_required(client):
    assert client.post("/predict", json=CASE_A).status_code == 401


def test_health(client):
    j = client.get("/health").json()
    assert j["model_version"] and j["database"] is True


def test_case_b_loyal_but_kritis(client):
    j = client.post("/predict", json=CASE_B, headers=H).json()
    assert j["segment"]["code"] == "LOYAL"
    assert j["rfm"]["segment"] == "Can't Lose Them"
    assert j["churn"]["risk_level"] == "TINGGI"
    assert j["priority"]["urgency"] == "KRITIS"
    assert len(j["reasons"]) == 3


def test_case_a_rutin(client):
    j = client.post("/predict", json=CASE_A, headers=H).json()
    assert j["segment"]["code"] == "LOYAL" and j["rfm"]["segment"] == "Champions"
    assert j["priority"]["urgency"] == "RUTIN"


def test_case_h_low_value(client):
    j = client.post("/predict", json=CASE_H, headers=H).json()
    assert j["segment"]["code"] == "HILANG" and j["rfm"]["segment"] == "Hibernating"
    assert j["priority"]["urgency"] in {"SEDANG", "RUTIN"}


def test_validation(client):
    assert client.post("/predict", json={**CASE_A, "frequency": 0}, headers=H).status_code == 422


def test_recommend(client):
    j = client.post("/recommend", json={"items": ["GREEN REGENCY TEACUP AND SAUCER", "PINK REGENCY TEACUP AND SAUCER"]},
                    headers=H).json()
    prods = [r["product"] for r in j["recommendations"]]
    assert "REGENCY CAKESTAND 3 TIER" in prods or "ROSES REGENCY TEACUP AND SAUCER" in prods
    assert j["recommendations"][0]["source"] == "association_rule"


def test_score_customer_roundtrip(client):
    j = client.post("/score/customer/14590", headers=H)
    if j.status_code == 404:
        pytest.skip("pelanggan 14590 tidak ada di DB test")
    j = j.json()
    assert j["after"]["segment"]["code"] and j["after"]["priority"]["urgency"] in {"KRITIS", "TINGGI", "SEDANG", "RUTIN"}


def test_model_summary(client):
    j = client.get("/model", headers=H).json()
    assert j["cap_upper"]["Quantity"] > 0 and len(j["rfm_edges"]["Recency"]) == 4


PRESETS = {  # sama dengan web SimulationController::PRESETS -> (segmen, sel matriks, risiko, urgensi)
    "A": ([17, 12, 4308, 16.7, 148, 551], ("LOYAL", "Champions", "RENDAH", "RUTIN")),
    "B": ([416, 15, 4390, 9.7, 285, 312], ("LOYAL", "Can't Lose Them", "TINGGI", "KRITIS")),
    "C": ([12, 8, 1820, 19.8, 65, 651], ("LOYAL", "Champions", "SEDANG", "TINGGI")),
    "D": ([429, 3, 1185, 15.8, 69, 147], ("POTENSIAL", "At Risk", "TINGGI", "KRITIS")),
    "E": ([46, 4, 1049, 3.9, 218, 218], ("BERISIKO", "Potential Loyalists", "RENDAH", "RUTIN")),
    "F": ([10, 3, 642, 16.5, 30, 53], ("BARU", "Potential Loyalists", "RENDAH", "RUTIN")),
    "G": ([88, 1, 162, 23.1, 7, 0], ("BARU", "About to Sleep", "TINGGI", "SEDANG")),
    "H": ([433, 1, 241, 17.2, 14, 0], ("HILANG", "Hibernating", "TINGGI", "SEDANG")),
}
KEYS = ["recency", "frequency", "monetary", "avg_basket_value", "unique_products", "tenure_days"]


@pytest.mark.parametrize("code", sorted(PRESETS))
def test_simulation_presets(client, code):
    values, (seg, cell, risk, urg) = PRESETS[code]
    j = client.post("/predict", json=dict(zip(KEYS, values)), headers=H).json()
    assert (j["segment"]["code"], j["rfm"]["segment"], j["churn"]["risk_level"], j["priority"]["urgency"]) == (seg, cell, risk, urg)
