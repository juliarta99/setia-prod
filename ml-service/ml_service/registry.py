"""Simpan & muat model berversi: models/<versi>/ + models/current.json (notebook §7)."""
import json
from pathlib import Path

import joblib

from . import config


def current_version(models_dir: Path = None) -> str:
    d = models_dir or config.MODELS_DIR
    return json.loads((d / "current.json").read_text(encoding="utf-8"))["version"]


def load_bundle(version: str = None, models_dir: Path = None) -> dict:
    d = models_dir or config.MODELS_DIR
    version = version or current_version(d)
    vdir = d / version
    rules = json.loads((vdir / "association_rules.json").read_text(encoding="utf-8"))
    return {
        "version": version,
        "churn": joblib.load(vdir / "churn_model.joblib"),
        "segment": joblib.load(vdir / "segment_model.joblib"),
        "rules": rules["rules"], "popular": rules["popular"],
        "meta": json.loads((vdir / "metadata.json").read_text(encoding="utf-8")),
    }


def save_bundle(bundle: dict, activate: bool, models_dir: Path = None) -> Path:
    d = models_dir or config.MODELS_DIR
    vdir = d / bundle["version"]
    vdir.mkdir(parents=True, exist_ok=True)
    joblib.dump(bundle["churn"], vdir / "churn_model.joblib")
    joblib.dump(bundle["segment"], vdir / "segment_model.joblib")
    (vdir / "association_rules.json").write_text(
        json.dumps({"rules": bundle["rules"], "popular": bundle["popular"]}, ensure_ascii=False, indent=1), encoding="utf-8")
    (vdir / "metadata.json").write_text(json.dumps(bundle["meta"], ensure_ascii=False, indent=2, default=str), encoding="utf-8")
    if activate:
        set_current(bundle["version"], d)
    return vdir


def set_current(version: str, models_dir: Path = None) -> None:
    d = models_dir or config.MODELS_DIR
    if not (d / version).is_dir():
        raise FileNotFoundError(f"Versi {version} tidak ada di {d}")
    (d / "current.json").write_text(json.dumps({"version": version}, indent=2), encoding="utf-8")


def list_versions(models_dir: Path = None) -> list[str]:
    d = models_dir or config.MODELS_DIR
    return sorted(p.name for p in d.iterdir() if p.is_dir() and (p / "metadata.json").exists())
