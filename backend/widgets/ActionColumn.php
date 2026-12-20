<?php

namespace backend\widgets;

use yii\helpers\Html;

class ActionColumn extends \yii\grid\ActionColumn
{
    protected function initDefaultButtons()
    {
        $actions = [
            'view' => ['Ver', 'eye', 'primary'],
            'update' => ['Editar', 'edit', 'primary'],
            'delete' => ['Eliminar', 'trash', 'danger'],
        ];
        foreach ($actions as $name => [$label, $icon, $color]) {
            if (isset($this->buttons[$name])) {
                continue;
            }

            $this->buttons[$name] = function ($url) use ($name, $label, $icon, $color) {
                $options = $this->buttonOptions + [
                    'title' => $label,
                    'aria-label' => $label,
                    'class' => 'btn btn-sm btn-outline-' . $color,
                    'data-pjax' => '0',
                ];
                if ($name === 'delete') {
                    $options['data-method'] = 'post';
                    $options['data-confirm'] = 'Eliminar este registo? Esta ação não pode ser anulada.';
                }
                return Html::a('<i class="fas fa-' . $icon . '" aria-hidden="true"></i>', $url, $options);
            };
        }
    }
}
