<?php

namespace app\models;

use InvalidArgumentException;
use yii\helpers\ArrayHelper;

class SavedLink extends ar\SavedLink
{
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

        $model = new self();
        $model->url = $postArray['url'];
        $model->chart = json_encode($charts);
        $model->timestamp = (string)time();
        $model->link = uniqid();
        if (!$model->save()) {
            return json_encode(['error' => $model->getErrorSummary(true)]);
        }
        return json_encode(['link' => $model->link]);
    }

}
