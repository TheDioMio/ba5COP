<?php

namespace backend\controllers;

use common\models\Entity;
use common\models\Priority;
use common\models\Request;
use app\models\RequestSearch;
use common\models\RequestType;
use common\models\StatusType;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * RequestController implements the CRUD actions for Request model.
 */
class RequestController extends Controller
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
                            'roles' => ['request.manage'],
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                        'accept-request' => ['POST'],
                        'start-review' => ['POST'],
                        'deny-request' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Request models.
     *
     * @return string
     */

    public function actionIndex()
    {
        // Por defeito, abre logo nos pendentes
        $estado = Yii::$app->request->get('estado', 'pending');

        $searchModelInternos = new RequestSearch();
        $searchModelInternos->fixedIsExternal = 0;
        $searchModelInternos->customFormName = 'RequestSearchInternos';

        $searchModelExternos = new RequestSearch();
        $searchModelExternos->fixedIsExternal = 1;
        $searchModelExternos->customFormName = 'RequestSearchExternos';

        $dataProviderInternos = $searchModelInternos->search(Yii::$app->request->queryParams);
        $dataProviderExternos = $searchModelExternos->search(Yii::$app->request->queryParams);

        // IDs dos estados
        $novoId = $this->getRequestStatusId('NOVO');
        $emAnaliseId = $this->getRequestStatusId('EM ANÁLISE');
        $aprovadoId = $this->getRequestStatusId('APROVADO');
        $rejeitadoId = $this->getRequestStatusId('REJEITADO');

        // Aplica filtro por grupo
        switch ($estado) {
            case 'approved':
                if ($aprovadoId !== null) {
                    $dataProviderInternos->query->andWhere(['status_type_id' => $aprovadoId]);
                    $dataProviderExternos->query->andWhere(['status_type_id' => $aprovadoId]);
                }
                break;

            case 'rejected':
                if ($rejeitadoId !== null) {
                    $dataProviderInternos->query->andWhere(['status_type_id' => $rejeitadoId]);
                    $dataProviderExternos->query->andWhere(['status_type_id' => $rejeitadoId]);
                }
                break;

            case 'pending':
            default:
                $pendingIds = array_filter([$novoId, $emAnaliseId]);

                if (!empty($pendingIds)) {
                    $dataProviderInternos->query->andWhere(['status_type_id' => $pendingIds]);
                    $dataProviderExternos->query->andWhere(['status_type_id' => $pendingIds]);
                }

                $estado = 'pending';
                break;
        }

        $priorityList = Priority::dropDown();
        $requestTypeList = RequestType::dropDown();

        return $this->render('index', [
            'searchModelInternos' => $searchModelInternos,
            'searchModelExternos' => $searchModelExternos,
            'dataProviderInternos' => $dataProviderInternos,
            'dataProviderExternos' => $dataProviderExternos,
            'priorityList' => $priorityList,
            'requestTypeList' => $requestTypeList,
            'estado' => $estado,
        ]);
    }

    public function actionView($id) {
        $model = $this->findModel($id);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new Request model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate() {
        $model = new Request();

        $prioritiesArray = Priority::dropDown();
        $statusArray = StatusType::getStatusDropdown(Entity::REQUEST_ID);
        $requestTypeArray = RequestType::dropDown();

        if ($this->request->isPost) {
            $model->load($this->request->post());

            if (Entity::saveWithEntity($model)) {
                Yii::$app->session->setFlash('success', 'Registo criado.');
                return $this->redirect(['index']);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
            'prioritiesArray' => $prioritiesArray,
            'statusArray' => $statusArray,
            'requestTypeArray' => $requestTypeArray,
        ]);
    }

    /**
     * Updates an existing Request model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $prioritiesArray = Priority::dropDown();
        $requestTypeArray = RequestType::dropDown();
        $statusArray = StatusType::getStatusDropdown(Entity::REQUEST_ID);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Alterações guardadas.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
            'prioritiesArray' => $prioritiesArray,
            'requestTypeArray' => $requestTypeArray,
            'statusArray' => $statusArray,
        ]);
    }

    /**
     * Deletes an existing Request model.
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
     * Finds the Request model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Request the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Request::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    private function getRequestStatusId($description)
    {
        return StatusType::find()
            ->select('id')
            ->where([
                'entity_type_id' => Entity::REQUEST_ID,
                'description' => $description,
            ])
            ->scalar();
    }

    public function actionStartReview($id)
    {
        return $this->changeStatus($id, StatusType::STATUS_REQUEST_IN_PROGRESS);
    }

    public function actionAcceptRequest($id)
    {
        return $this->changeStatus($id, StatusType::STATUS_REQUEST_APPROVED);
    }

    public function actionDenyRequest($id)
    {
        return $this->changeStatus($id, StatusType::STATUS_REQUEST_REJECTED);
    }

    private function changeStatus($id, int $status)
    {
        $model = $this->findModel($id);
        $current = (int)$model->status_type_id;
        if ($current === StatusType::STATUS_REQUEST_NEW ||
            ($current === StatusType::STATUS_REQUEST_IN_PROGRESS && $status !== $current)) {
            $model->status_type_id = $status;
            if (!$model->save(false, ['status_type_id', 'approved_at'])) {
                Yii::$app->session->setFlash('warning', 'O pedido mudou. Verifique o estado atual.');
            }
        }
        return $this->redirect(['view', 'id' => $model->id]);
    }
}
