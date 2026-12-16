<?php

namespace app\models;

use InvalidArgumentException;
use yii\helpers\ArrayHelper;

class SavedLink extends ar\SavedLink
{
    /**
     * Reduce a saved page address to its query string ("?a=b&c=d", or "" if there is none).
     *
     * The browser sends location.href.split("/").pop(), i.e. "?x=1" or "demo?x=1". Only the
     * query matters: / and /demo are the same page. Everything else (paths, "//host", schemes,
     * backslashes, quotes, whitespace, "#") is not allowed, so the value can never turn the
     * redirect in SiteController::actionChart into a redirect to another site.
     *
     * @param mixed $url
     * @return string|null normalized query string, "" for none, null if the value is not acceptable
     */
    public static function normalizeUrl($url)
    {
        if (!is_string($url)) {
            return null;
        }
        $pos = strpos($url, '?');
        $query = $pos === false ? '' : substr($url, $pos);
        if (strlen($query) > 255 || !preg_match('/^(\?[A-Za-z0-9%&=_.\-\[\]+,~]*)?$/D', $query)) {
            return null;
        }
        return $query === '?' ? '' : $query;
    }

    public static function saveLink($postArray)
    {
        if (!is_array($postArray) || !isset($postArray['url'], $postArray['charts'])
            || !is_string($postArray['url']) || !is_string($postArray['charts'])) {
            return json_encode(['error' => 'Invalid request']);
        }
        $charts = ChartSanitizer::sanitize($postArray['charts']);
        if ($charts === null) {
            return json_encode(['error' => 'Invalid chart data']);
        }
        $url = self::normalizeUrl($postArray['url']);
        if ($url === null) {
            return json_encode(['error' => 'Invalid page address']);
        }

        $model = new self();
        $model->url = $url;
        $model->chart = json_encode($charts);
        $model->timestamp = (string)time();
        $model->link = uniqid();
        if (!$model->save()) {
            return json_encode(['error' => $model->getErrorSummary(true)]);
        }
        return json_encode(['link' => $model->link]);
    }

}
