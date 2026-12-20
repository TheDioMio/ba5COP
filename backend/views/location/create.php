<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Location $model */

$this->title = 'Criar localização';
$this->params['breadcrumbs'][] = ['label' => 'Localizações', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="location-create">

    <?= Html::a('<i class="fas fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>

    <?= $this->render('_form', [
        'model' => $model,
        'locationTypeArray' => $locationTypeArray,
    ]) ?>

</div>
