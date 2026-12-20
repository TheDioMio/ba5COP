<?php

use common\models\Request;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Request $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="request-form">

    <?php $form = ActiveForm::begin(); ?>

    <fieldset class="cop-fields">
        <legend>Origem e detalhes</legend>
        <div class="mb-3">
            <label class="form-label fw-semibold">Pedido Externo à BA5?</label>

            <?= $form->field($model, 'is_external')->radioList(
                [Request::NOT_EXTERNAL_REQUEST => 'Não', Request::EXTERNAL_REQUEST => 'Sim'],
                [
                    'tag' => 'div',
                    'class' => 'btn-group w-100',
                    'item' => function ($index, $label, $name, $checked, $value) {

                        $id = 'external_'.$value;

                        $btnClass = $value == Request::EXTERNAL_REQUEST ? 'btn-outline-success' : 'btn-outline-danger';

                        return '
                        <input type="radio" class="btn-check" name="'.$name.'" id="'.$id.'" value="'.$value.'" '.($checked ? 'checked' : '').'>
                        <label class="btn '.$btnClass.' flex-fill" for="'.$id.'">'.$label.'</label>
                        ';
                    }
                ]
            )->label(false) ?>
        </div>

        <?= $form->field($model, 'origin')->textInput(['maxlength' => true])->label('Origem') ?>

        <?= $form->field($model, 'details')->textInput(['maxlength' => true])->label('Detalhes') ?>
    </fieldset>

    <fieldset class="cop-fields">
        <legend>Classificação e quantidade</legend>
        <?= $form->field($model, 'request_type_id')
            ->dropDownList($requestTypeArray, ['prompt' => '-- TIPO DE PEDIDO --'])
            ->label('Tipo de Pedido') ?>

        <?= $form->field($model, 'priority_id')
            ->dropDownList($prioritiesArray, ['prompt' => '-- PRIORIDADE --'])
            ->label('Prioridade') ?>

        <?= $form->field($model, 'status_type_id')
            ->dropDownList($statusArray, ['prompt' => 'Selecione o estado'])
            ->label('Estado') ?>

        <?= $form->field($model, 'quantity')->input('number', ['min' => 1])->label('Quantidade') ?>
    </fieldset>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
