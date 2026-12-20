<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\EntityUpdate $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="entity-update-form">

    <?php $form = ActiveForm::begin(); ?>

    <fieldset class="cop-fields">
        <legend>Referência</legend>
        <?= $form->field($model, 'entity_id')->dropDownList(
            \common\models\Entity::dropDown(), ['prompt' => 'Selecionar…']
        )->label('Entidade') ?>

        <?= $form->field($model, 'created_by')->dropDownList(
            \common\models\User::find()->select('username')->indexBy('id')->orderBy('username')->column(), ['prompt' => 'Selecionar…']
        )->label('Criado por') ?>
    </fieldset>

    <fieldset class="cop-fields">
        <legend>Atualização</legend>
        <?= $form->field($model, 'created_at')->textInput()->label('Data de criação') ?>

        <?= $form->field($model, 'note')->textInput(['maxlength' => true])->label('Nota') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
