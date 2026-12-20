<?php
namespace common\assets;

use yii\web\AssetBundle;
use yii\web\View;

class LeafletGeomanAsset extends AssetBundle
{
    public $sourcePath = '@common/../node_modules/@geoman-io/leaflet-geoman-free/dist';

    public $css = [
        'leaflet-geoman.css',
    ];

    public $js = [
        'leaflet-geoman.js',
    ];

    public $depends = [
        LeafletAsset::class,
    ];

    public $jsOptions = ['position' => View::POS_END];
}