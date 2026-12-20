<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Entity $model */

$this->title = 'Editar entidade · ' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Entidades', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="entity-update">

    <?= Html::a('<i class="fas fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
