"""Algorithm smoke tests using synthetic data ONLY for automated verification."""
import contextlib
import io
import json
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

import sys
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from priority_model import LABELS, clean_features, predict, train


class PriorityModelTest(unittest.TestCase):
    def test_invalid_features_fail_closed(self):
        with self.assertRaises(ValueError):
            clean_features({"monthly_income": -100, "household_size": 2, "reason_length": 10})

    def test_train_and_predict_both_real_estimators(self):
        with tempfile.TemporaryDirectory() as workspace:
            root = Path(workspace)
            records = root / "human_labels.jsonl"
            with records.open("w", encoding="utf-8") as handle:
                for level_index, level in enumerate(LABELS):
                    for i in range(10):
                        data = {
                            "label": level,
                            "features": {
                                "monthly_income": 2000 + level_index * 5000 + i * 50,
                                "household_size": 7 - level_index,
                                "classification": "Low Income" if i % 2 else "PWD",
                                "employment_status": "Employed" if level_index > 1 else "Unemployed",
                                "reason_length": 40 + i,
                            },
                        }
                        handle.write(json.dumps(data) + "\n")

            output = io.StringIO()
            with contextlib.redirect_stdout(output):
                train(records, root / "models")
            result = json.loads(output.getvalue())
            self.assertEqual({"decision_tree", "random_forest"},
                             {item["model_type"] for item in result["models"]})
            self.assertEqual(40, result["models"][0]["training_count"])

            model_file = root / "models" / result["models"][0]["model_file"]
            features = {
                "monthly_income": 3000, "household_size": 5, "classification": "PWD",
                "employment_status": "Unemployed", "reason_length": 80,
            }
            with patch("sys.stdin", io.StringIO(json.dumps(features))):
                prediction_output = io.StringIO()
                with contextlib.redirect_stdout(prediction_output):
                    predict(model_file)
            recommendation = json.loads(prediction_output.getvalue())
            self.assertIn(recommendation["priority_level"], LABELS)
            self.assertGreaterEqual(recommendation["confidence"], 0.0)
            self.assertLessEqual(recommendation["confidence"], 1.0)
            self.assertEqual(5, len(recommendation["factors_used"]))


if __name__ == "__main__":
    unittest.main()
