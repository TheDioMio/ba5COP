<?php

namespace backend\controllers;

use common\models\LodgingSite;
use common\models\LodgingEntry;
use app\models\LodgingEntrySearch;
use common\models\Unit;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * LodgingEntryController implements the CRUD actions for LodgingEntry model.
 */
class LodgingEntryController extends Controller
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
                            'roles' => ['lodging.manage'],
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                        'checkout' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function beforeAction($action) {
        if (in_array($action->id, ['view', 'update'])) {
            $this->redirect(['site/error-page', 'type' => 'action-unavailable']);
            return false;
        }

        return parent::beforeAction($action);
    }

    /**
     * Lists all LodgingEntry models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new LodgingEntrySearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single LodgingEntry model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id) {
        $model = $this->findModel($id);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new LodgingEntry model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate($lodging_site_id) {
        if (!LodgingSite::find()->where(['id' => $lodging_site_id])->exists()) {
            throw new NotFoundHttpException('Alojamento inexistente.');
        }
        $model = new LodgingEntry();
        $model->lodging_site_id = $lodging_site_id;
        $model->checkin_at = date('Y-m-d');
        $unitArray = Unit::dropDown();

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->lodging_site_id = $lodging_site_id;
            $model->checkout_at = null;
            $saved = Yii::$app->db->transaction(function () use ($model) {
                $site = $this->lockSite($model->lodging_site_id);
                $model->populateRelation('lodgingSite', $site);
                if (!$model->save()) {
                    return false;
                }
                $site->capacity_available -= $model->people_count;
                $this->saveCapacity($site);
                return true;
            });
            if ($saved) {
                Yii::$app->session->setFlash('success', 'Registo criado.');
                return $this->redirect(['lodging-site/view', 'id' => $model->lodging_site_id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'unitArray' => $unitArray,
        ]);
    }

    /**
     * Updates an existing LodgingEntry model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $unitArray = Unit::dropDown();

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['lodging-site/view', 'id' => $model->lodging_site_id]);
        }

        return $this->render('update', [
            'model' => $model,
            'unitArray' => $unitArray,
        ]);
    }

    /**
     * Apaga um registo entry existente.
     * Caso seja apagado com sucesso, redireciona para a página de view do lodging-site em questão.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        return $this->releaseEntry($id, true);
    }

    /**
     * Finds the LodgingEntry model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return LodgingEntry the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = LodgingEntry::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }


    /**
     * Faz o checkout de uma entrada no Lodging-entry.
     * Esta função é invocada a partir do view de cada lodging-site.
     */
    public function actionCheckout($id)
    {
        return $this->releaseEntry($id, false);
    }

    private function lockSite($id): LodgingSite
    {
        $site = LodgingSite::findBySql('SELECT * FROM {{%lodging_site}} WHERE id = :id FOR UPDATE', [':id' => $id])->one();
        if (!$site) {
            throw new NotFoundHttpException('Alojamento inexistente.');
        }
        return $site;
    }

    private function saveCapacity(LodgingSite $site): void
    {
        if (!$site->save(false, ['capacity_available'])) {
            throw new \RuntimeException('Erro ao atualizar capacidade disponível.');
        }
    }

    private function releaseEntry($id, bool $delete)
    {
        $siteId = Yii::$app->db->transaction(function () use ($id, $delete) {
            $entry = LodgingEntry::findBySql('SELECT * FROM {{%lodging_entry}} WHERE id = :id FOR UPDATE', [':id' => $id])->one();
            if (!$entry) {
                throw new NotFoundHttpException('Entrada inexistente.');
            }
            if ($entry->checkout_at === null) {
                $site = $this->lockSite($entry->lodging_site_id);
                $site->capacity_available = min($site->capacity_total, $site->capacity_available + $entry->people_count);
                if (!$delete) {
                    $entry->checkout_at = date('Y-m-d H:i:s');
                    if (!$entry->save(false, ['checkout_at'])) {
                        throw new \RuntimeException('Erro ao guardar checkout.');
                    }
                    Yii::$app->session->setFlash('success', 'Saída registada.');
                }
            } elseif (!$delete) {
                Yii::$app->session->setFlash('warning', 'A saída já foi registada.');
            }
            if ($delete && $entry->delete() !== 1) {
                throw new \RuntimeException('Erro ao apagar entrada.');
            }
            // Libertar as vagas apenas depois de encerrar ou remover a entrada.
            if (isset($site)) {
                $this->saveCapacity($site);
            }
            return $entry->lodging_site_id;
        });

        if ($delete) {
            Yii::$app->session->setFlash('success', 'Entrada eliminada.');
        }
        return $this->redirect(['lodging-site/view', 'id' => $siteId]);
    }
}
