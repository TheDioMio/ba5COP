<?php

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\LoginForm $model */
/** @var string $area */

[$file, $url] = Yii::$app->assetManager->publish('@common/web/css/login.css');
$this->registerCssFile($url . '?v=' . filemtime($file), [
    'depends' => [\yii\bootstrap5\BootstrapAsset::class],
]);
?>
<section class="cop-login" aria-labelledby="cop-login-title">
    <div class="cop-login-panel">
        <header>
            <?= Html::img('@web/img/BA5_Brasao.png', ['alt' => 'Base Aérea N.º 5', 'height' => 68]) ?>
            <div>
                <span>COP · BA5</span>
                <h1 id="cop-login-title"><?= Html::encode($area) ?></h1>
            </div>
        </header>
        <?php if (Yii::$app->session->hasFlash('error')): ?>
            <div class="alert alert-danger" role="alert">
                <?= Html::encode(Yii::$app->session->getFlash('error')) ?>
            </div>
        <?php endif; ?>
        <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>
        <?= $form->field($model, 'username')->textInput([
            'autofocus' => true, 'autocomplete' => 'username',
        ])->label('Utilizador') ?>
        <?= $form->field($model, 'password')->passwordInput([
            'autocomplete' => 'current-password',
        ])->label('Palavra-passe') ?>
        <?= $form->field($model, 'rememberMe')->checkbox(['label' => 'Manter sessão iniciada']) ?>
        <?= Html::submitButton('Entrar', ['class' => 'btn btn-primary w-100', 'name' => 'login-button']) ?>
        <?php ActiveForm::end(); ?>
    </div>
</section>
