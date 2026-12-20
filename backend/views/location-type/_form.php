<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\LocationType $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="location-type-form">

    <?php $form = ActiveForm::begin(); ?>

    <fieldset class="cop-fields">
        <legend>Dados do registo</legend>
        <?= $form->field($model, 'description')->textInput(['maxlength' => true])->label('Descrição') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
