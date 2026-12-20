<?php

namespace frontend\assets;

use yii\web\AssetBundle;

class FontAwesomeAsset extends AssetBundle
{
    public $sourcePath = '@common/../node_modules/@fortawesome/fontawesome-free';
    public $css = ['css/all.min.css'];
    public $publishOptions = ['only' => ['css/all.min.css', 'webfonts/*']];
}
