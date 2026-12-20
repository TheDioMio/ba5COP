<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\LodgingEntry $model */

$this->title = 'Catalogar Entrada';
$this->params['breadcrumbs'][] = ['label' => 'Entradas em alojamentos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="lodging-entry-create container-fluid">
    <div class="card card-outline card-success shadow-sm">
        <div class="card-header">
            <div class="card-tools">
                <?= Html::a('<i class="fas fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            </div>
        </div>
        <div class="card-body">
            <?= $this->render('_form', [
                'model' => $model,
                'unitArray' => $unitArray,
            ]) ?>
        </div>
    </div>
</div>