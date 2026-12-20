<?php

/** @var common\models\LoginForm $model */

$this->title = 'Entrar · Gestão do COP';
echo $this->render('@common/views/login', [
    'model' => $model,
    'area' => 'Gestão do COP',
]);
