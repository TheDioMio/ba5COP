<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\LodgingSite $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="lodging-site-form">

    <?php $form = ActiveForm::begin(); ?>

    <fieldset class="cop-fields">
        <legend>Alojamento</legend>
        <?= $form->field($model, 'name')->textInput([
            'maxlength' => true,
            'placeholder' => 'Ex.: Bloco A'
        ])->label('Nome') ?>
    </fieldset>

    <fieldset class="cop-fields">
        <legend>Capacidade e observações</legend>
        <?= $form->field($model, 'capacity_total')->input('number', [
            'min' => 0,
            'step' => 1
        ])->label('Capacidade total') ?>

        <?= $form->field($model, 'capacity_available')->input('number', [
            'min' => 0,
            'step' => 1
        ])->label('Camas disponíveis') ?>

        <?= $form->field($model, 'notes')->textarea([
            'rows' => 3,
            'placeholder' => 'Observações do alojamento'
        ])->label('Observações') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>