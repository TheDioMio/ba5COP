<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Task $model */

$this->title = 'Gestão de Tarefas';
?>
<div class="task-create container-fluid">
    <div class="card card-outline card-success shadow-sm">
        <div class="card-header">
            <div class="card-tools">
                <?= Html::a('<i class="fas fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            </div>
        </div>
        <div class="card-body">
            <?= $this->render('_form', [
                'model' => $model,
                'chooseIncident' => $chooseIncident,
                'locationsArray' => $locationsArray,
                'incidentsArray' => $incidentsArray,
                'prioritiesArray' => $prioritiesArray,
                'statusArray' => $statusArray,
                'usersArray' => $usersArray,
            ]) ?>
        </div>
    </div>
</div>
