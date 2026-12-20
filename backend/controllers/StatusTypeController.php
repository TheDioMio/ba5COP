<?php

namespace backend\controllers;

use common\models\EntityType;
use common\models\StatusType;
use app\models\StatusTypeSearch;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * StatusTypeController implements the CRUD actions for StatusType model.
 */
class StatusTypeController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'denyCallback' => function () {
                        //se tiver acesso ao Backend redireciona para a home do back se não, redireciona para para o login
                        if (Yii::$app->user->can('login.backend')) {
                            return Yii::$app->response->redirect(['/site/index']);
                        }
                        return Yii::$app->response->redirect(['/site/login']);

                    },
                    'except' => ['error'],
                    'rules' => [
                        [
                            'allow' => true,
                            'roles' => ['sensibleEntity.manage'],
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function beforeAction($action) {
        if (in_array($action->id, ['view'])) {
            $this->redirect(['site/error-page', 'type' => 'action-unavailable']);
            return false;
        }

        return parent::beforeAction($action);
    }

    /**
     * Lists all StatusType models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new StatusTypeSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);
        $entityTypes = EntityType::dropDown();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'entityTypes' => $entityTypes,
        ]);
    }

    /**
     * Displays a single StatusType model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new StatusType model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new StatusType();
        $arrayEntityTypes = EntityType::dropDown();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                Yii::$app->session->setFlash('success', 'Registo criado.');
                return $this->redirect(['index']);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
            'arrayEntityTypes' => $arrayEntityTypes,
        ]);
    }

    /**
     * Updates an existing StatusType model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $arrayEntityTypes = EntityType::dropDown();

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Alterações guardadas.');
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
            'arrayEntityTypes' => $arrayEntityTypes,
        ]);
    }

    /**
     * Deletes an existing StatusType model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        if ($this->findModel($id)->delete() === 1) {
            Yii::$app->session->setFlash('success', 'Registo eliminado.');
        } else {
            Yii::$app->session->setFlash('warning', 'O registo não foi eliminado.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the StatusType model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return StatusType the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = StatusType::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
