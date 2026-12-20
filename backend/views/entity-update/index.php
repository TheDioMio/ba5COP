<?php

use common\models\EntityUpdate;
use yii\helpers\Html;
use yii\helpers\Url;
use backend\widgets\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\EntityUpdateSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Atualizações de entidades';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="entity-update-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Criar atualização', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id',
            [
                'attribute' => 'entity_id',
                'label' => 'Entidade',
                'value' => 'entity.entityName',
                'filter' => \common\models\Entity::dropDown(),
            ],
            [
                'attribute' => 'created_by',
                'label' => 'Criado por',
                'value' => 'createdBy.username',
                'filter' => \common\models\User::find()->select('username')->indexBy('id')->orderBy('username')->column(),
            ],
            'created_at',
            'note',
            [
                'class' => ActionColumn::class,
                'urlCreator' => function ($action, EntityUpdate $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],
        ],
    ]); ?>


</div>
