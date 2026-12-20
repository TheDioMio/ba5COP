<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\LodgingEntry $model */

$this->title = 'Editar entrada · ' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Entradas em alojamentos', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="lodging-entry-update">

    <?= Html::a('<i class="fas fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>

    <?= $this->render('_form', [
        'model' => $model,
        'unitArray' => $unitArray,
    ]) ?>

</div>
