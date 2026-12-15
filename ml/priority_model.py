#!/usr/bin/env python3
"""Local, review-labelled priority classifier. No external API or data uploads."""
import argparse
import json
import math
import os
import sys
import uuid
from collections import Counter
from datetime import datetime, timezone
from pathlib import Path

import joblib
from sklearn.feature_extraction import DictVectorizer
from sklearn.metrics import accuracy_score, f1_score
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.tree import DecisionTreeClassifier
from sklearn.ensemble import RandomForestClassifier

LABELS = ("Low", "Moderate", "High", "Very High")
FEATURE_KEYS = ("monthly_income", "household_size", "classification",
                "employment_status", "reason_length")


def clean_features(raw):
    if not isinstance(raw, dict):
        raise ValueError("Features must be a JSON object.")
    try:
        income = float(raw["monthly_income"])
        household = int(raw["household_size"])
        reason_length = int(raw["reason_length"])
    except (KeyError, TypeError, ValueError) as exc:
        raise ValueError("Invalid numeric input features.") from exc
    if not math.isfinite(income) or income < 0 or household < 1 or reason_length < 0:
        raise ValueError("Invalid numeric feature ranges.")

    return {
        "monthly_income": income,
        "household_size": household,
        "classification": str(raw.get("classification") or "Unknown")[:255],
        "employment_status": str(raw.get("employment_status") or "Unknown")[:255],
        "reason_length": reason_length,
    }


def load_training_rows(path):
    records = []
    with open(path, encoding="utf-8") as handle:
        for line in handle:
            if not line.strip():
                continue
            data = json.loads(line)
            label = data.get("label")
            if label not in LABELS:
                raise ValueError("Training labels must be explicit human priority levels.")
            records.append((clean_features(data["features"]), label))
    return records


def train(input_path, output_dir):
    records = load_training_rows(input_path)
    if len(records) < 20:
        raise ValueError("At least 20 human-labelled applications are required.")
    feature_rows = [features for features, _ in records]
    labels = [label for _, label in records]
    counts = Counter(labels)
    if len(counts) < 2 or any(count < 3 for count in counts.values()):
        raise ValueError("At least two priority levels with three or more examples each are required.")

    train_x, validation_x, train_y, validation_y = train_test_split(
        feature_rows, labels, test_size=0.25, random_state=42, stratify=labels
    )

    candidates = {
        "decision_tree": DecisionTreeClassifier(
            max_depth=5, min_samples_leaf=2, class_weight="balanced", random_state=42
        ),
        "random_forest": RandomForestClassifier(
            n_estimators=120, max_depth=10, min_samples_leaf=2,
            class_weight="balanced_subsample", random_state=42, n_jobs=1
        ),
    }

    destination = Path(output_dir)
    destination.mkdir(parents=True, exist_ok=True)
    version = datetime.now(timezone.utc).strftime("%Y%m%d%H%M%S") + "_" + uuid.uuid4().hex[:8]
    results = []

    for model_type, estimator in candidates.items():
        pipeline = Pipeline([
            ("vectorizer", DictVectorizer(sparse=False)),
            ("classifier", estimator),
        ])
        pipeline.fit(train_x, train_y)
        predicted = pipeline.predict(validation_x)
        accuracy = round(float(accuracy_score(validation_y, predicted)), 4)
        macro_f1 = round(float(f1_score(validation_y, predicted,
                                       average="macro", zero_division=0)), 4)

        # Holdout metrics reflect unseen examples; then refit deployment artifact on
        # all labelled records. Never evaluate metrics on this final refitted model.
        pipeline.fit(feature_rows, labels)
        filename = model_type + "_" + version + ".joblib"
        filepath = destination / filename
        tempfile = destination / (filename + ".tmp")
        try:
            joblib.dump({
                "schema_version": 1,
                "model_type": model_type,
                "pipeline": pipeline,
            }, tempfile)
            os.replace(tempfile, filepath)
        finally:
            if tempfile.exists():
                tempfile.unlink()

        results.append({
            "model_type": model_type,
            "model_file": filename,
            "accuracy": accuracy,
            "macro_f1": macro_f1,
            "training_count": len(records),
            "validation_count": len(validation_y),
        })

    chosen = max(results, key=lambda item: (
        item["macro_f1"], item["accuracy"], item["model_type"] == "random_forest"
    ))

    print(json.dumps({
        "version": version,
        "models": results,
        "selected_model_type": chosen["model_type"],
        "label_counts": dict(counts),
    }))


def predict(model_path):
    # IMPORTANT: joblib uses pickle. Only load artifacts generated locally by
    # the training command, never uploads or user-selected arbitrary paths.
    bundle = joblib.load(model_path)
    if not isinstance(bundle, dict) or bundle.get("schema_version") != 1:
        raise ValueError("Unsupported model artifact schema.")
    payload = json.load(sys.stdin)
    features = clean_features(payload)
    model = bundle["pipeline"]
    prediction = str(model.predict([features])[0])
    classes = model.classes_
    probabilities = model.predict_proba([features])[0]
    class_probabilities = {
        str(label): round(float(probability), 4)
        for label, probability in zip(classes, probabilities)
    }
    if prediction not in LABELS:
        raise ValueError("Unsupported model prediction label.")

    print(json.dumps({
        "priority_level": prediction,
        "confidence": class_probabilities[prediction],
        "class_probabilities": class_probabilities,
        # Input attributes, NOT causal importance / SHAP explanations.
        "factors_used": list(FEATURE_KEYS),
    }))


def main():
    parser = argparse.ArgumentParser(description="Train or run local assistance priority models.")
    commands = parser.add_subparsers(dest="command", required=True)
    trainer = commands.add_parser("train")
    trainer.add_argument("--input", required=True)
    trainer.add_argument("--output-dir", required=True)
    predictor = commands.add_parser("predict")
    predictor.add_argument("--model", required=True)
    options = parser.parse_args()

    try:
        if options.command == "train":
            train(options.input, options.output_dir)
        else:
            predict(options.model)
    except (ValueError, KeyError, OSError, TypeError, json.JSONDecodeError) as exc:
        print("ML command failed: " + str(exc), file=sys.stderr)
        sys.exit(1)


if __name__ == "__main__":
    main()
