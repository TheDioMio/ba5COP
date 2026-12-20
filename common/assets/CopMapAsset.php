<?php
namespace common\assets;

use yii\web\AssetBundle;

class CopMapAsset extends AssetBundle
{
    public $sourcePath = '@common/web';

    public function init()
    {
        parent::init();
        [$file, $url] = \Yii::$app->assetManager->publish('@common/web/js/cop-map.js');
        $this->js = [$url . '?v=' . filemtime($file)];
    }

    public $depends = [
        LeafletGeomanAsset::class,
    ];

    public $jsOptions = ['position' => \yii\web\View::POS_END];
}