<?php

namespace app\models;

use moonland\phpexcel\Excel;
use yii\base\InvalidArgumentException;
use yii\base\Model;
use yii\web\UploadedFile;

class UploadedData extends Model
{
    /**
     * @var UploadedFile[]|Null file attribute
     */
    public $files;
    /**
     * @var UploadedFile|Null
     */
    private $studyFile;
    /**
     * @var UploadedFile[]|Null
     */
    private $experimentFiles;
    /**
     * @var UploadedFile[]|Null
     */
    private $lifespanFiles;

    /**
     * @return array the validation rules.
     */
    public function rules()
    {
        return [
            [['files'], 'file', 'minFiles' => 3, 'maxFiles' => 0], 
//            ['verifyCode', 'captcha'],
        ];
    }

    /**
     * @param UploadedFile[] $files
     * @return void
     */
    public function setExperimentFiles(array $files)
    {
        if (!$files) {
            throw new InvalidArgumentException('Upload error, no files uploaded');
        }
        // validate everything first: nothing is written to disk for a rejected upload
        $this->assertValidFiles($files);
        $fileDir = $this->createDirectory();
        foreach ($files as $file) {
            // keep a copy for moderation, outside of the web root, under a generated name
            $file->saveAs($fileDir . '/' . bin2hex(random_bytes(4)) . '_' . self::safeName($file->name), false);
            $fileNumber = $this->getFileNumber($file);
            if (strpos($file->name, 'study') !== false) {
                $this->studyFile = $file;
            } elseif (strpos($file->name, 'experiment') !== false) {
                $this->experimentFiles[$fileNumber] = $file;
            } elseif (strpos($file->name, 'lifespan') !== false) {
                $this->lifespanFiles[$fileNumber] = $file;
            }
        }
        $this->checkFiles();
    }
    
    const MAX_FILES = 100;
    const MAX_FILE_SIZE = 10485760; // 10 MB
    private static $allowedMimeTypes = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream',
    ];

    /**
     * Only real .xlsx files of a sane size and count are accepted.
     *
     * @param UploadedFile[] $files
     * @throws InvalidArgumentException
     */
    private function assertValidFiles(array $files)
    {
        if (count($files) > self::MAX_FILES) {
            throw new InvalidArgumentException('Too many files');
        }
        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
        foreach ($files as $file) {
            $name = self::safeName($file->name);
            if ($file->hasError) {
                throw new InvalidArgumentException("File {$name} was not uploaded correctly");
            }
            if (strtolower(pathinfo($file->name, PATHINFO_EXTENSION)) !== 'xlsx') {
                throw new InvalidArgumentException("File {$name}: only .xlsx files are accepted");
            }
            if ($file->size > self::MAX_FILE_SIZE) {
                throw new InvalidArgumentException("File {$name} is too large");
            }
            if ($finfo) {
                $mime = finfo_file($finfo, $file->tempName);
                if (!in_array($mime, self::$allowedMimeTypes, true)) {
                    throw new InvalidArgumentException("File {$name} is not a valid .xlsx file");
                }
            }
            // an .xlsx is a zip archive: check the signature as well
            $head = file_get_contents($file->tempName, false, null, 0, 4);
            if ($head !== "PK\x03\x04") {
                throw new InvalidArgumentException("File {$name} is not a valid .xlsx file");
            }
        }
        if ($finfo) {
            finfo_close($finfo);
        }
    }

    /**
     * File name that is safe to store and to show in messages.
     */
    public static function safeName($name): string
    {
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename((string)$name));
        return substr($name, 0, 100) ?: 'file';
    }

    /**
     * Uploads live outside of the web root (UPLOADS_DIR in .env), under generated
     * directory names: nothing user-controlled ends up in the path.
     */
    private function createDirectory(): string
    {
        $base = getenv('UPLOADS_DIR') ?: \Yii::getAlias('@runtime') . '/uploads';
        $owner = \Yii::$app->user->getIsGuest() ? 'guest' : 'user' . (int)\Yii::$app->user->id;
        $fileDir = rtrim($base, '/') . '/' . $owner . '/' . date('Y_m_d_His_') . bin2hex(random_bytes(4));
        if (!mkdir($fileDir, 0750, true) && !is_dir($fileDir)) {
            throw new \RuntimeException('Cannot create upload directory');
        }
        return $fileDir;
    }
    
    private function getFileNumber(UploadedFile $file) {
        $fileNameArray = explode('_', explode('.', $file->name)[0]);
        if (count($fileNameArray) == 1 && $fileNameArray[0] == 'study') {
            return 0;
        }
        if (count($fileNameArray) > 2 || !is_numeric($fileNameArray[1])) {
            throw new InvalidArgumentException('Invalid filename ' . self::safeName($file->name));
        }
        return $fileNameArray[1];
    }

    public function checkFiles()
    {
//        if (!$this->files) {
//            throw new InvalidArgumentException('Upload error, no files uploaded');
//        }
//        var_dump($this->studyFile);
        if (!$this->studyFile) {
            throw new InvalidArgumentException('No study file provided');
        }
        
        foreach ($this->experimentFiles as $number => $file) {
            if (!isset($this->lifespanFiles[$number])) {
                throw new InvalidArgumentException("No lifespan file for experiment {$number} provided");
            }
        }
        foreach ($this->lifespanFiles as $number => $file) {
            if (!isset($this->experimentFiles[$number])) {
                throw new InvalidArgumentException("No experiment file for lifespan {$number} provided");
            }
        }

    }
    
    public function importToDb()
    {
        $studyData = Excel::import($this->studyFile->tempName, [
            'setFirstRecordAsKeys' => false
        ]);
        $study = Study::getRecordByData($studyData);
        foreach ($this->experimentFiles as $number => $file) {
//            echo json_encode(['message' => count($this->experimentFiles)]);
            $cohortData = Excel::import($file->tempName, [
                'setFirstRecordAsKeys' => false
            ]);
            $cohort = Cohort::saveFromUploadedData($cohortData, $study->id, $studyData);
            
            $lifespanFile = $this->lifespanFiles[$number];
            $lifespanData = Excel::import($lifespanFile->tempName, [
                'setFirstRecordAsKeys' => false
            ]);
            Lifespan::saveMultipleFromData($lifespanData, $cohort->id);
        }
    }
    
    public static function getRowValue($row, $data)
    {
        foreach ($data as $item) {
            if (stripos($item['A'], $row) === 0) {
                return $item['B'];
            }
        }
        return null;
    }
}

# 9633030244