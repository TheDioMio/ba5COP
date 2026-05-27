<?php

use yii\helpers\Html;

/** @var yii\web\View $this */

$this->title = 'Ação proibida';
?>

<div class="frontend-error-wrapper">

    <div class="frontend-error-card">

        <div class="frontend-error-icon">
            <i class="fas fa-ban"></i>
        </div>

        <div class="frontend-error-content">

            <span class="frontend-error-eyebrow">
                Acesso negado
            </span>

            <p class="frontend-error-description">
                Não tem permissões para aceder ou executar esta ação.
            </p>

            <div class="frontend-error-details">

                <div class="frontend-error-detail-item">
                    <i class="fas fa-circle-info"></i>
                    <span>A sua conta pode não ter permissões suficientes.</span>
                </div>

                <div class="frontend-error-detail-item">
                    <i class="fas fa-user-shield"></i>
                    <span>Caso considere ser um erro, contacte o administrador do sistema.</span>
                </div>

            </div>

            <div class="frontend-error-actions">

                <?= Html::button('<i class="fas fa-arrow-left"></i> Voltar', [
                    'class' => 'btn frontend-error-btn-secondary',
                    'onclick' => 'history.back();',
                ]) ?>

                <?= Html::a('<i class="fas fa-house"></i> Página inicial', ['site/index'], [
                    'class' => 'btn frontend-error-btn-primary',
                ]) ?>

            </div>

        </div>

    </div>

</div>