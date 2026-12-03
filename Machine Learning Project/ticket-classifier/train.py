"""
Step 2: train and compare the classifiers, then save the chosen model.

What this does, in order:
  1. Loads data/tickets.csv (made by generate_dataset.py).
  2. Turns each request's text into numbers with TF-IDF (how important
     each word is to that request).
  3. Splits 80% train / 20% test. Whole problems are kept on one side, so
     the test set only has problems the model never saw while training.
  4. Trains the four classifiers from our lessons and compares them with
     accuracy, precision, recall and F1:
        Multinomial Naive Bayes, Logistic Regression, Linear SVM, KNN
  5. Double-checks with 5-fold cross-validation (5 different splits).
  6. Tests on data/handwritten_test.csv: requests written by hand, with
     wording the generator never produced.
  7. Retrains Naive Bayes on ALL data and saves it as
     model/ticket_classifier.json so the Laravel app can use it.

Run:   .venv\\Scripts\\python train.py
Makes: results/  (tables + charts for the paper)  and  model/ticket_classifier.json
"""

import json
import math
import re
from pathlib import Path

import matplotlib

matplotlib.use("Agg")  # save charts to files, no window needed
import matplotlib.pyplot as plt
import numpy as np
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import (
    ConfusionMatrixDisplay,
    accuracy_score,
    classification_report,
    precision_recall_fscore_support,
)
from sklearn.model_selection import StratifiedGroupKFold
from sklearn.naive_bayes import MultinomialNB
from sklearn.neighbors import KNeighborsClassifier
from sklearn.pipeline import make_pipeline
from sklearn.svm import LinearSVC

HERE = Path(__file__).parent
RESULTS = HERE / "results"
MODEL_DIR = HERE / "model"
RESULTS.mkdir(exist_ok=True)
MODEL_DIR.mkdir(exist_ok=True)

# Same tokenizer settings are saved in the JSON so PHP splits words identically.
TOKEN_PATTERN = r"(?u)\b\w\w+\b"  # words with 2+ letters/numbers
NGRAM_RANGE = (1, 2)  # single words and two-word phrases ("no water", "walang tubig")

LABELS = {
    "billing_payment_concern": "Billing & Payment",
    "electrical_issue": "Electrical",
    "plumbing_water_emergency": "Plumbing / Water",
    "security_concern": "Security",
    "structural_damage": "Structural",
    "safety_security": "Safety & Security",
    "fire_safety_hazard": "Fire / Safety Hazard",
    "maintenance_repairs": "Maintenance & Repairs",
    "facilities_amenities": "Facilities & Amenities",
    "administrative_leasing_concern": "Admin / Leasing",
    "account_access_issue": "Account & Access",
    "noise_roommate_concern": "Noise / Roommate",
    "suggestion_feedback": "Suggestion / Feedback",
}


def make_vectorizer():
    return TfidfVectorizer(lowercase=True, token_pattern=TOKEN_PATTERN, ngram_range=NGRAM_RANGE, sublinear_tf=True)


def make_models():
    return {
        "Multinomial Naive Bayes": MultinomialNB(alpha=1.0),  # alpha=1.0 is Laplace smoothing
        "Logistic Regression": LogisticRegression(max_iter=2000),
        "Linear SVM": LinearSVC(),
        "KNN (K=5)": KNeighborsClassifier(n_neighbors=5, metric="cosine"),
    }


def text_of(df):
    return (df["title"].fillna("") + " " + df["description"].fillna("")).tolist()


def scores(y_true, y_pred):
    p, r, f, _ = precision_recall_fscore_support(y_true, y_pred, average="macro", zero_division=0)
    return {"accuracy": accuracy_score(y_true, y_pred), "precision": p, "recall": r, "f1": f}


def main():
    data = pd.read_csv(HERE / "data" / "tickets.csv")
    handwritten = pd.read_csv(HERE / "data" / "handwritten_test.csv")
    X, y, groups = np.array(text_of(data), dtype=object), data["category"].to_numpy(), data["problem_id"].to_numpy()
    X_hand, y_hand = text_of(handwritten), handwritten["category"].to_numpy()

    print(f"Dataset: {len(data)} requests, {data['category'].nunique()} categories\n")

    # ---- 80/20 split, whole problems kept together ------------------------
    folds = list(StratifiedGroupKFold(n_splits=5, shuffle=True, random_state=42).split(X, y, groups))
    train_idx, test_idx = folds[0]
    print(f"Train: {len(train_idx)} rows   Test: {len(test_idx)} rows (problems never seen in training)\n")

    rows = []
    fitted = {}
    for name, model in make_models().items():
        pipe = make_pipeline(make_vectorizer(), model)
        pipe.fit(X[train_idx], y[train_idx])
        fitted[name] = pipe
        test = scores(y[test_idx], pipe.predict(X[test_idx]))
        hand = scores(y_hand, pipe.predict(X_hand))

        # 5-fold cross-validation: train/test 5 times on different splits.
        cv_acc = []
        for tr, te in folds:
            p = make_pipeline(make_vectorizer(), make_models()[name]).fit(X[tr], y[tr])
            cv_acc.append(accuracy_score(y[te], p.predict(X[te])))

        rows.append({
            "Model": name,
            "Test accuracy": test["accuracy"],
            "Test precision": test["precision"],
            "Test recall": test["recall"],
            "Test F1": test["f1"],
            "5-fold CV accuracy (mean)": np.mean(cv_acc),
            "5-fold CV accuracy (std)": np.std(cv_acc),
            "Handwritten accuracy": hand["accuracy"],
        })

    table = pd.DataFrame(rows)
    table.to_csv(RESULTS / "model_comparison.csv", index=False, float_format="%.4f")
    with pd.option_context("display.width", 200, "display.float_format", "{:.3f}".format):
        print(table.to_string(index=False), "\n")

    # ---- Chart: model comparison -----------------------------------------
    fig, ax = plt.subplots(figsize=(9, 4.5))
    metrics = ["Test accuracy", "Test F1", "5-fold CV accuracy (mean)", "Handwritten accuracy"]
    width = 0.2
    xs = np.arange(len(table))
    for i, m in enumerate(metrics):
        bars = ax.bar(xs + (i - 1.5) * width, table[m], width, label=m)
        ax.bar_label(bars, fmt="%.2f", fontsize=7, padding=2)
    ax.set_xticks(xs, table["Model"])
    ax.set_ylim(0, 1.1)
    ax.set_ylabel("Score (1.0 = perfect)")
    ax.set_title("Maintenance request classifier: model comparison")
    ax.legend(fontsize=8, loc="lower right")
    ax.spines[["top", "right"]].set_visible(False)
    fig.tight_layout()
    fig.savefig(RESULTS / "model_comparison.png", dpi=200)
    plt.close(fig)

    # ---- Naive Bayes details: report + confusion matrix ------------------
    nb = fitted["Multinomial Naive Bayes"]
    y_pred = nb.predict(X[test_idx])
    report = classification_report(y[test_idx], y_pred, zero_division=0)
    (RESULTS / "naive_bayes_report.txt").write_text(report, encoding="utf-8")
    print("Naive Bayes, per category (test set):\n", report)

    order = list(LABELS)
    fig, ax = plt.subplots(figsize=(10, 9))
    ConfusionMatrixDisplay.from_predictions(
        y[test_idx], y_pred, labels=order, display_labels=[LABELS[c] for c in order],
        xticks_rotation=60, cmap="Blues", colorbar=False, ax=ax,
    )
    ax.set_title("Naive Bayes confusion matrix (test set)\nRows = real category, columns = predicted")
    fig.tight_layout()
    fig.savefig(RESULTS / "confusion_matrix_naive_bayes.png", dpi=200)
    plt.close(fig)

    # ---- Handwritten examples, one by one --------------------------------
    hand_rows = []
    for text, truth in zip(X_hand, y_hand):
        probs = nb.predict_proba([text])[0]
        best = int(np.argmax(probs))
        guess = nb.classes_[best]
        hand_rows.append({"text": text, "real": truth, "predicted": guess,
                          "confidence": round(float(probs[best]), 3), "correct": guess == truth})
    pd.DataFrame(hand_rows).to_csv(RESULTS / "handwritten_predictions.csv", index=False)

    # ---- Final model: Naive Bayes trained on ALL data, saved as JSON -----
    final = make_pipeline(make_vectorizer(), MultinomialNB(alpha=1.0)).fit(X, y)
    export(final, X)


def export(pipe, X_check):
    vec, nb = pipe.named_steps["tfidfvectorizer"], pipe.named_steps["multinomialnb"]
    vocab = {term: int(i) for term, i in vec.vocabulary_.items()}
    model = {
        "about": "Multinomial Naive Bayes ticket classifier for NEST.PH. Made by train.py; do not edit by hand.",
        "token_pattern": TOKEN_PATTERN,
        "ngram_range": list(NGRAM_RANGE),
        "sublinear_tf": True,
        "classes": nb.classes_.tolist(),
        "class_log_prior": nb.class_log_prior_.tolist(),
        "vocabulary": vocab,
        "idf": vec.idf_.tolist(),
        "feature_log_prob": nb.feature_log_prob_.tolist(),
    }
    path = MODEL_DIR / "ticket_classifier.json"
    path.write_text(json.dumps(model), encoding="utf-8")

    # Check: predicting from the JSON alone (no scikit-learn) must give the
    # same answers. The PHP version will follow these exact steps.
    mismatches = sum(predict_from_json(model, t)[0] != pipe.predict([t])[0] for t in X_check)
    print(f"Saved {path.name} ({path.stat().st_size // 1024} KB, {len(vocab)} words/phrases). "
          f"JSON-only predictions that differ from scikit-learn: {mismatches} of {len(X_check)}")


def predict_from_json(model, text):
    """Plain-math prediction from the saved JSON, the same steps PHP will do."""
    words = re.findall(model["token_pattern"], text.lower())
    lo, hi = model["ngram_range"]
    terms = [" ".join(words[i:i + n]) for n in range(lo, hi + 1) for i in range(len(words) - n + 1)]

    counts = {}
    for t in terms:
        if t in model["vocabulary"]:
            j = model["vocabulary"][t]
            counts[j] = counts.get(j, 0) + 1
    weights = {j: (1 + math.log(c)) * model["idf"][j] for j, c in counts.items()}  # sublinear TF x IDF
    norm = math.sqrt(sum(w * w for w in weights.values())) or 1.0
    weights = {j: w / norm for j, w in weights.items()}

    scores = [prior + sum(w * flp[j] for j, w in weights.items())
              for prior, flp in zip(model["class_log_prior"], model["feature_log_prob"])]
    top = max(scores)
    exp = [math.exp(s - top) for s in scores]
    best = int(np.argmax(scores))
    return model["classes"][best], exp[best] / sum(exp)


if __name__ == "__main__":
    main()
