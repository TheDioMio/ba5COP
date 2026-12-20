<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\AuditLog $model */

$this->title = 'Registo de auditoria #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Auditoria', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="audit-log-view">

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
            ['label' => 'Utilizador', 'value' => $model->user->username ?? '—'],
            'action',
            ['label' => 'Entidade', 'value' => $model->entity->entityName ?? '—'],
            'occurred_at',
        ],
    ]) ?>

</div>
