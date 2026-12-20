<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Entity $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="entity-form">

    <?php $form = ActiveForm::begin(); ?>

    <fieldset class="cop-fields">
        <legend>Dados do registo</legend>
        <?= $form->field($model, 'entity_type_id')->dropDownList(
            \common\models\EntityType::dropDown(), ['prompt' => 'Selecionar…']
        )->label('Tipo de entidade') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
