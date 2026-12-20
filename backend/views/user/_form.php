<?php

use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\User $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="user-form">

    <?php $form = ActiveForm::begin(); ?>

    <fieldset class="cop-fields">
        <legend>Dados de acesso</legend>
        <?= $form->field($model, 'email')->textInput()->label('Email') ?>
        <?= $form->field($model, 'username')->textInput()->label('Utilizador') ?>

        <?= $form->field($model, 'password')
            ->passwordInput()->label('Palavra-passe') ?>
    </fieldset>

    <fieldset class="cop-fields">
        <legend>Perfil e estado</legend>
        <?= $form->field($model, 'role_name')
            ->dropDownList(
                ArrayHelper::map($roles, 'name', 'description'),
                ['prompt' => 'Selecione o perfil']
            )->label('Perfil') ?>

        <?= $form->field($model, 'status')->dropDownList([10 => 'Ativo', 9 => 'Inativo'])->label('Estado') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
