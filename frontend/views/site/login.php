<?php

/** @var common\models\LoginForm $model */

$this->title = 'Entrar · Painel operacional';
echo $this->render('@common/views/login', [
    'model' => $model,
    'area' => 'Painel operacional',
]);
