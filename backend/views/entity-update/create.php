<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\EntityUpdate $model */

$this->title = 'Criar atualização';
$this->params['breadcrumbs'][] = ['label' => 'Atualizações de entidades', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="entity-update-create">

    <?= Html::a('<i class="fas fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
