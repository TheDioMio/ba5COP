<?php

namespace common\assets;

use yii\web\AssetBundle;
use yii\web\View;

class CopMapReadOnlyAsset extends AssetBundle
{
    public $sourcePath = '@common/web';

    public function init()
    {
        parent::init();
        // Publicar o script separadamente para atualizar também instalações com imagens em cache.
        [$file, $url] = \Yii::$app->assetManager->publish('@common/web/js/cop-map-readonly.js');
        $this->js = [$url . '?v=' . filemtime($file)];
    }

    public $depends = [
        LeafletAsset::class,
    ];

    public $jsOptions = [
        'position' => View::POS_END,
    ];
}