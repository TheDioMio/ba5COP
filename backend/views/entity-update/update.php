<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\EntityUpdate $model */

$this->title = 'Editar atualização · ' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Atualizações de entidades', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="entity-update-update">

    <?= Html::a('<i class="fas fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
