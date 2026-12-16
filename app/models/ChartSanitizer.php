<?php

namespace app\models;

/**
 * Whitelist-based validation of chart datasets saved via "Save link".
 *
 * Saved charts are user input that is later embedded into an inline <script>
 * (Chart.js config). Anything outside the known structure is dropped, and
 * strings are stripped of characters that could close a <script> tag.
 *
 * Compatible with PHP 7.2.
 */
class ChartSanitizer
{
    const MAX_DATASETS = 50;
    const MAX_POINTS = 20000;
    const MAX_LABEL_LENGTH = 255;
    const MAX_JSON_LENGTH = 2000000;

    const COLOR_PATTERN = '/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9 .,%]{1,40}\))$/';

    private static $numericKeys = [
        'pointBorderWidth', 'pointRadius', 'pointHoverRadius', 'borderWidth',
    ];
    private static $colorKeys = [
        'backgroundColor', 'borderColor', 'pointBackgroundColor',
        'pointHoverBackgroundColor', 'pointHoverBorderColor',
    ];

    /**
     * @param mixed $json JSON string (as posted / stored) or an already decoded array
     * @return array|null sanitized list of datasets, or null if the input is not a valid chart list
     */
    public static function sanitize($json)
    {
        if (is_string($json)) {
            if ($json === '' || strlen($json) > self::MAX_JSON_LENGTH) {
                return null;
            }
            $decoded = json_decode($json, true);
        } else {
            $decoded = $json;
        }
        if (!is_array($decoded) || count($decoded) > self::MAX_DATASETS) {
            return null;
        }

        $result = [];
        foreach ($decoded as $dataset) {
            if (!is_array($dataset)) {
                return null;
            }
            $clean = self::sanitizeDataset($dataset);
            if ($clean === null) {
                return null;
            }
            $result[] = $clean;
        }
        return $result;
    }

    private static function sanitizeDataset(array $dataset)
    {
        $clean = [];

        if (isset($dataset['label'])) {
            if (!is_string($dataset['label'])) {
                return null;
            }
            $clean['label'] = self::sanitizeString($dataset['label']);
        }

        foreach (self::$colorKeys as $key) {
            if (!isset($dataset[$key])) {
                continue;
            }
            if (!is_string($dataset[$key]) || !preg_match(self::COLOR_PATTERN, $dataset[$key])) {
                return null;
            }
            $clean[$key] = $dataset[$key];
        }

        foreach (self::$numericKeys as $key) {
            if (!isset($dataset[$key])) {
                continue;
            }
            if (!is_int($dataset[$key]) && !is_float($dataset[$key])) {
                return null;
            }
            $clean[$key] = $dataset[$key];
        }

        foreach (['steppedLine', 'hidden'] as $key) {
            if (isset($dataset[$key])) {
                if (!is_bool($dataset[$key])) {
                    return null;
                }
                $clean[$key] = $dataset[$key];
            }
        }

        if (isset($dataset['cohortId'])) {
            if (!is_int($dataset['cohortId']) && !(is_string($dataset['cohortId']) && ctype_digit($dataset['cohortId']))) {
                return null;
            }
            $clean['cohortId'] = (int)$dataset['cohortId'];
        }

        if (isset($dataset['data'])) {
            if (!is_array($dataset['data']) || count($dataset['data']) > self::MAX_POINTS) {
                return null;
            }
            $points = [];
            foreach ($dataset['data'] as $point) {
                if (!is_array($point) || !isset($point['x'], $point['y'])
                    || !(is_int($point['x']) || is_float($point['x']))
                    || !(is_int($point['y']) || is_float($point['y']))) {
                    return null;
                }
                $points[] = ['x' => $point['x'], 'y' => $point['y']];
            }
            $clean['data'] = $points;
        }

        return $clean;
    }

    /**
     * Labels are plain text (cohort/strain/substance names): drop angle brackets
     * and control characters so that the value can never break out of a
     * <script> block or inject markup, and cap the length.
     */
    private static function sanitizeString($value)
    {
        $value = preg_replace('/[<>\x00-\x1F\x7F]/u', '', $value);
        if ($value === null) { // invalid UTF-8
            return '';
        }
        // mbstring may be missing: cut by characters with PCRE instead of mb_substr()
        preg_match('/^.{0,' . self::MAX_LABEL_LENGTH . '}/su', $value, $matches);
        return isset($matches[0]) ? $matches[0] : '';
    }
}
