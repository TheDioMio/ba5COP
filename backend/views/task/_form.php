<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Task $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="task-form">

    <?php $form = ActiveForm::begin(); ?>

    <?php if (!($chooseIncident ?? false)): ?>
        <?= Html::error($model, 'incident_id', ['class' => 'text-danger']) ?>
    <?php endif; ?>
    <fieldset class="cop-fields">
        <legend>Tarefa</legend>
        <?php if ($chooseIncident ?? false): ?>
            <?= $form->field($model, 'incident_id')->dropDownList($incidentsArray, [
                'prompt' => '-- OCORRÊNCIA --',
            ])->label('Incidente') ?>
        <?php endif; ?>

        <?= $form->field($model, 'title')->textInput(['maxlength' => true])->label('Título') ?>

        <?= $form->field($model, 'description')->textInput(['maxlength' => true])->label('Descrição') ?>
    </fieldset>

    <fieldset class="cop-fields">
        <legend>Responsável e prazo</legend>
        <?= $form->field($model, 'priority_id')
            ->dropDownList($prioritiesArray, ['prompt' => '-- PRIORIDADE --'])
            ->label('Prioridade') ?>

        <?= $form->field($model, 'assigned_to')
            ->dropDownList($usersArray, ['prompt' => '-- ENTREGUE A --'])
            ->label('Entregue a') ?>

        <?= $form->field($model, 'due_at')->input('date', [
            'min' => $model->isNewRecord ? date('Y-m-d') : substr($model->created_at, 0, 10),
        ])->label('Prazo') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
