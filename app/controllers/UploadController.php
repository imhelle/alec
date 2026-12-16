<?php

namespace app\controllers;

use app\models\UploadedData;
use moonland\phpexcel\Excel;
use Yii;
use yii\log\Logger;
use yii\web\Controller;
use yii\web\Response;
use yii\web\UploadedFile;

/**
 * Upload controller
 */
class UploadController extends Controller
{

    public function actionIndex(): string
    {
        $model = new UploadedData();

        $this->view->title = 'ALEC - Animal Life Expectancy Comparisons';
        return $this->render('index', [
            'model' => $model,
        ]);
        
    }
    
    public function actionUpload()
    {
        $model = new UploadedData();
        if (Yii::$app->request->isPost) {
            $this->response->format = Response::FORMAT_JSON;
            try {
                $model->setExperimentFiles(UploadedFile::getInstances($model, 'files'));
                if ($model->validate()) {
                    $model->importToDb();
                }
            } catch (\yii\base\InvalidArgumentException | \InvalidArgumentException $e) {
                // validation messages for the contributor (Yii's own exception does not extend the SPL one,
                // and Lifespan throws the SPL one); they may contain pieces of the uploaded data,
                // so escape and shorten them
                Yii::getLogger()->log($e->getMessage() . PHP_EOL . $e->getTraceAsString(), Logger::LEVEL_WARNING);
                preg_match('/^.{0,300}/su', $e->getMessage(), $short); // mbstring is not guaranteed to be installed
                return ['error' => htmlspecialchars(isset($short[0]) ? $short[0] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')];
            } catch (\Exception $e) {
                // do not leak internals (paths, SQL) to the client
                Yii::getLogger()->log($e->getMessage() . PHP_EOL . $e->getTraceAsString(), Logger::LEVEL_ERROR);
                return ['error' => 'Upload failed, please check the files and try again'];
            }
        }
        return [];
    }

}
