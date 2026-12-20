<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\AuditLog $model */

$this->title = 'Atualizar Registo #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Auditoria', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="audit-log-update container-fluid">
    <div class="card card-outline card-success shadow-sm">
        <div class="card-header">
            <div class="card-tools">
                <?= Html::a('<i class="fas fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            </div>
        </div>
        <div class="card-body">
            <?= $this->render('_form', [
                'model' => $model,
                'usersArray' => $usersArray,
                'entitiesArray' => $entitiesArray,
            ]) ?>
        </div>
    </div>
</div>