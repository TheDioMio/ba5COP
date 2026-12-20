<?php

namespace frontend\assets;

use yii\web\AssetBundle;

class DashboardAsset extends AssetBundle
{
    public $basePath = '@frontend/web';
    public $baseUrl = '@web';

    public function init()
    {
        parent::init();
        $this->css = ['css/dashboard.css?v=' . filemtime($this->basePath . '/css/dashboard.css')];
        $this->js = ['js/dashboard.js?v=' . filemtime($this->basePath . '/js/dashboard.js')];
    }

    public $depends = [
        'frontend\assets\AppAsset',
    ];
}