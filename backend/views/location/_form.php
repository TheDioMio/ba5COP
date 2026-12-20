<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Location $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="location-form">

    <?php $form = ActiveForm::begin(); ?>

    <fieldset class="cop-fields">
        <legend>Localização</legend>
        <?= $form->field($model, 'location_type_id')
            ->dropDownList($locationTypeArray, ['prompt' => '-- TIPO DE LOCALIZAÇÃO--'])
            ->label('Tipo de Localização') ?>

        <?= $form->field($model, 'name')->textInput(['maxlength' => true])->label('Nome') ?>

        <?= $form->field($model, 'geometry')->textarea(['rows' => 6])->label('Geometria') ?>
    </fieldset>

    <fieldset class="cop-fields">
        <legend>Estado e registo</legend>
        <?= $form->field($model, 'status_type_id')->dropDownList(
            \common\models\StatusType::getStatusDropdown(\common\models\Entity::LOCATION_ID), ['prompt' => 'Selecionar…']
        )->label('Estado') ?>

        <?= $form->field($model, 'updated_at')->textInput()->label('Última atualização') ?>

        <?= $form->field($model, 'entity_id')->dropDownList(
            \common\models\Entity::dropDown(), ['prompt' => 'Selecionar…']
        )->label('Entidade') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
