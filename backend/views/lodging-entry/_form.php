<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\LodgingEntry $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="lodging-entry-form">

    <?php $form = ActiveForm::begin([
        'enableClientValidation' => true, // Garante que valida no browser
        'enableAjaxValidation' => false,
    ]); ?>

    <fieldset class="cop-fields">
        <legend>Ocupação</legend>
        <?= $form->field($model, 'lodging_site_id')->hiddenInput()->label(false) ?>

        <?php
        //mostrar ao user quanto espaço há antes de ele escrever
        $disponivel = $model->lodgingSite ? $model->lodgingSite->getAvailableBeds(false) : '—';
        ?>
        <div class="alert alert-info">
            Camas disponíveis neste alojamento: <strong><?= $disponivel ?></strong>
        </div>

        <?= $form->field($model, 'unit_id')
            ->dropDownList($unitArray, ['prompt' => '-- UNIDADE --'])
            ->label('Unidade') ?>

        <?= $form->field($model, 'people_count')->input('number', [
            'min' => 1,
            'max' => $disponivel
        ])->label('Número de pessoas') ?>
    </fieldset>

    <fieldset class="cop-fields">
        <legend>Entrada e observações</legend>
        <?= $form->field($model, 'checkin_at')->input('date', ['max' => date('Y-m-d')])->label('Data de entrada') ?>

        <?= $form->field($model, 'notes')->textInput(['maxlength' => true])->label('Observações') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
