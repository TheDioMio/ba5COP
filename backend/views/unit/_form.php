<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Unit $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="unit-form">

    <?php $form = ActiveForm::begin(); ?>

    <fieldset class="cop-fields">
        <legend>Dados do registo</legend>
        <?= $form->field($model, 'name')->textInput(['maxlength' => true])->label('Nome') ?>

        <?= $form->field($model, 'branch_id')->dropDownList(
            \common\models\Branch::dropDown(), ['prompt' => 'Selecionar…']
        )->label('Ramo') ?>

        <?= $form->field($model, 'created_at')->textInput()->label('Data de criação') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
