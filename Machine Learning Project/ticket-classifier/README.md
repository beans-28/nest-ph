# NEST.PH maintenance request classifier

Reads what a tenant types in a maintenance request and suggests which of the
13 categories it belongs to. Uses **Multinomial Naive Bayes** with TF-IDF.

## Run it (Windows)

```
cd "Machine Learning Project\ticket-classifier"
py -3.13 -m venv .venv
.venv\Scripts\python -m pip install -r requirements.txt
.venv\Scripts\python generate_dataset.py
.venv\Scripts\python train.py
```

## Files

| File | What it is |
|---|---|
| `generate_dataset.py` | Makes the demo dataset, `data/tickets.csv` (1,105 labeled requests in English, Tagalog and Taglish) |
| `data/handwritten_test.csv` | 26 requests written by hand, used only for testing |
| `train.py` | Trains and compares Naive Bayes, Logistic Regression, Linear SVM and KNN, then saves the model |
| `results/` | Tables and charts for the paper |
| `model/ticket_classifier.json` | The trained Naive Bayes model, which the Laravel app will read |

## Results (test set = problems the model never saw while training)

| Model | Accuracy | F1 | 5-fold CV | Handwritten |
|---|---|---|---|---|
| Multinomial Naive Bayes | 0.84 | 0.84 | 0.82 | 0.92 |
| Logistic Regression | 0.85 | 0.85 | 0.83 | 0.92 |
| Linear SVM | 0.87 | 0.87 | 0.86 | 0.88 |
| KNN (K=5) | 0.81 | 0.81 | 0.75 | 0.81 |

Naive Bayes is used in the app. It is within 3 points of the best model, has
the best handwritten score (tied), gives a probability for each category (used
as the "confidence"), and is simple enough to run as plain math in PHP.

## Limitations (write these in the paper)

- The data is simulated from templates, not real tenant tickets. Some
  generated sentences are a bit unnatural. Accuracy must be re-checked on
  real tickets.
- Some categories overlap (Security vs Safety & Security, Electrical vs
  Fire / Safety Hazard). The confusion matrix shows most mistakes are there.
- Confidence values are low (often 0.2 to 0.5) because 13 categories share
  the probability. Compare them to each other; don't read them as "% sure".
