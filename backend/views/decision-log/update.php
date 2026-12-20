<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\DecisionLog $model */

$this->title = 'Registo de decisões';
?>
<div class="decision-log-update container-fluid">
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
                'statusArray' => $statusArray,
            ]) ?>
        </div>
    </div>
</div>

