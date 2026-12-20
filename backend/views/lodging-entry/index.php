<?php

use common\models\LodgingEntry;
use yii\helpers\Html;
use yii\helpers\Url;
use backend\widgets\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\LodgingEntrySearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Entradas em alojamentos';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="lodging-entry-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Selecionar alojamento', ['lodging-site/index'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            [
                'attribute' => 'lodging_site_id',
                'label' => 'Alojamento',
                'value' => 'lodgingSite.name',
                'filter' => \common\models\LodgingSite::dropDown(),
            ],
            [
                'attribute' => 'unit_id',
                'label' => 'Unidade',
                'value' => 'unit.name',
                'filter' => \common\models\Unit::dropDown(),
            ],
            'people_count',
            'checkin_at',
            //'checkout_at',
            //'notes',
            [
                'class' => ActionColumn::class,
                'template' => '{delete}',
                'urlCreator' => function ($action, LodgingEntry $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],
        ],
    ]); ?>


</div>
