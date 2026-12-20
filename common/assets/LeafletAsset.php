<?php
namespace common\assets;

use yii\web\AssetBundle;

class LeafletAsset extends AssetBundle
{
    public $sourcePath = '@common/../node_modules/leaflet/dist';

    public $css = [
        'leaflet.css',
    ];

    public $js = [
        'leaflet.js',
    ];

    public $jsOptions = ['position' => \yii\web\View::POS_END];
}