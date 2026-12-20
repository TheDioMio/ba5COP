<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\Incident $model */

$this->title = $model->title;
$this->params['breadcrumbs'][] = ['label' => 'Incidentes', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="incident-view">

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
            ['label' => 'Localização', 'value' => $model->location->name ?? '—'],
            'title',
            'description',
            ['label' => 'Tipo de incidente', 'value' => $model->incidentType->description ?? '—'],
            ['label' => 'Prioridade', 'value' => $model->priority->description ?? '—'],
            ['label' => 'Estado', 'value' => $model->statusType->description ?? '—'],
            ['label' => 'Reportado por', 'value' => $model->reportedBy->username ?? '—'],
            ['label' => 'Entidade', 'value' => $model->entity->entityName ?? '—'],
        ],
    ]) ?>

</div>
