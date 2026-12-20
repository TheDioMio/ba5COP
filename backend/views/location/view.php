<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\Location $model */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Localizações', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="location-view">

    <p>
        <?= Html::a('<i class="fas fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Eliminar este registo? Esta ação não pode ser anulada.',
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            ['label' => 'Tipo de localização', 'value' => $model->locationType->description ?? '—'],
            'name',
            'geometry:ntext',
            ['label' => 'Estado', 'value' => $model->statusType->description ?? '—'],
            'updated_at',
            ['label' => 'Entidade', 'value' => $model->entity->entityName ?? '—'],
        ],
    ]) ?>

</div>
