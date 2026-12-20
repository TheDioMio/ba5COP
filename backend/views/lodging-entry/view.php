<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\LodgingEntry $model */

$this->title = 'Entrada · ' . ($model->lodgingSite->name ?? $model->id);
$this->params['breadcrumbs'][] = ['label' => 'Entradas em alojamentos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="lodging-entry-view">

    <p>
        <?= Html::a('<i class="fas fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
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
            ['label' => 'Alojamento', 'value' => $model->lodgingSite->name ?? '—'],
            ['label' => 'Unidade', 'value' => $model->unit->name ?? '—'],
            'people_count',
            'checkin_at',
            'checkout_at',
            'notes',
        ],
    ]) ?>

</div>
