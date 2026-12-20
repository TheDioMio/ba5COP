<?php

namespace common\assets;

use yii\web\AssetBundle;

class MeteoAsset extends AssetBundle
{
    public $sourcePath = '@common/web';

    public function init()
    {
        parent::init();
        [$file, $url] = \Yii::$app->assetManager->publish('@common/web/js/script-meteo.js');
        $this->js = [$url . '?v=' . filemtime($file)];
    }
}