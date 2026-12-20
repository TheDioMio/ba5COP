<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\DecisionLog $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="decision-log-form">

    <?php $form = ActiveForm::begin(); ?>

    <fieldset class="cop-fields">
        <legend>Decisão</legend>
        <?= $form->field($model, 'reason')->textInput(['maxlength' => true])->label('Motivo') ?>

        <?= $form->field($model, 'impact')->textInput(['maxlength' => true])->label('Impacto') ?>
    </fieldset>

    <fieldset class="cop-fields">
        <legend>Decisor e estado</legend>
        <?= $form->field($model, 'decided_by')
            ->dropDownList($usersArray, ['prompt' => '-- DECIDIDO POR --'])
            ->label('Decidido por') ?>

        <?= $form->field($model, 'status_type_id')
            ->dropDownList($statusArray, ['prompt' => 'Selecione o estado'])
            ->label('Estado') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
