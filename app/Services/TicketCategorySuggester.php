<?php

namespace App\Services;

/**
 * Machine-learning category suggestion for maintenance tickets (ML subject
 * project). Reads what the tenant typed and guesses the concern type, so
 * the form can fill in the dropdown for them. The tenant can still change it.
 *
 * The model is Multinomial Naive Bayes with TF-IDF, trained in Python
 * ("Machine Learning Project/ticket-classifier/train.py") and saved to
 * resources/ml/ticket_classifier.json. This class repeats the exact math
 * scikit-learn uses, so no Python is needed on the server:
 *   1. Lowercase the text and split it into words (2+ characters).
 *   2. Make terms: single words plus two-word phrases ("walang tubig").
 *   3. TF-IDF: weight = (1 + log(count)) x idf, then scale so the
 *      weights' squares add up to 1.
 *   4. Score per category = log(prior) + sum(weight x log P(term|category)).
 *   5. Highest score wins; softmax of the scores gives the confidence.
 *
 * To retrain: run train.py again and copy the new JSON over the old one.
 */
class TicketCategorySuggester
{
    private const MODEL_PATH = 'ml/ticket_classifier.json';

    /**
     * Below this confidence the form shows no suggestion. Chosen from
     * cross-validation: at 0.15 the model still suggests for ~82% of
     * requests, and those suggestions are ~91% right (vs ~82% with no
     * cut-off). 13 categories share the probability, so 0.15 is about
     * twice an even guess (1/13 = 0.077).
     */
    public const MIN_CONFIDENCE = 0.15;

    /**
     * What the tenant form uses: the raw guess, but only when the model is
     * reasonably sure and never "Report a Tenant" (that has its own form).
     */
    public static function suggestForForm(?string $title, ?string $description): ?array
    {
        $s = self::suggest($title, $description);

        return $s && $s['confidence'] >= self::MIN_CONFIDENCE && $s['category'] !== 'tenant_report' ? $s : null;
    }

    /** Loaded once per request; the JSON is about 1.4 MB. */
    private static ?array $model = null;

    /**
     * @return array{category: string, confidence: float}|null  null when
     *         the text has no words the model knows (nothing to go on).
     */
    public static function suggest(?string $title, ?string $description): ?array
    {
        $model = self::model();
        $text = mb_strtolower(trim(($title ?? '') . ' ' . ($description ?? '')));

        preg_match_all('/' . self::phpPattern($model['token_pattern']) . '/u', $text, $m);
        $words = $m[0];

        // Count every known term (single words and two-word phrases).
        [$lo, $hi] = $model['ngram_range'];
        $counts = [];
        for ($n = $lo; $n <= $hi; $n++) {
            for ($i = 0; $i + $n <= count($words); $i++) {
                $term = implode(' ', array_slice($words, $i, $n));
                if (isset($model['vocabulary'][$term])) {
                    $j = $model['vocabulary'][$term];
                    $counts[$j] = ($counts[$j] ?? 0) + 1;
                }
            }
        }
        if (! $counts) {
            return null;
        }

        // TF-IDF weights, scaled to length 1.
        $weights = [];
        foreach ($counts as $j => $c) {
            $weights[$j] = (1 + log($c)) * $model['idf'][$j];
        }
        $norm = sqrt(array_sum(array_map(fn ($w) => $w * $w, $weights))) ?: 1.0;

        // Naive Bayes score for each category.
        $scores = [];
        foreach ($model['classes'] as $k => $class) {
            $s = $model['class_log_prior'][$k];
            foreach ($weights as $j => $w) {
                $s += ($w / $norm) * $model['feature_log_prob'][$k][$j];
            }
            $scores[$k] = $s;
        }

        $best = array_keys($scores, max($scores))[0];
        $top = $scores[$best];
        $sum = array_sum(array_map(fn ($s) => exp($s - $top), $scores));

        return [
            'category' => $model['classes'][$best],
            'confidence' => round(1 / $sum, 3), // = exp(top - top) / sum
        ];
    }

    private static function model(): array
    {
        return self::$model ??= json_decode(file_get_contents(resource_path(self::MODEL_PATH)), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Python's "(?u)\b\w\w+\b" -> PHP: drop the inline (?u) flag; /u does the same job. */
    private static function phpPattern(string $pythonPattern): string
    {
        return str_replace(['(?u)', '/'], ['', '\/'], $pythonPattern);
    }
}
