<?php

namespace common\models;

use DateTime;
use Yii;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "incident".
 *
 * @property int $id
 * @property int $location_id
 * @property string $title
 * @property string $description
 * @property int $incident_type_id
 * @property int $priority_id
 * @property int $status_type_id
 * @property int $reported_by
 * @property int $entity_id
 *
 * @property Entity $entity
 * @property IncidentType $incidentType
 * @property Location $location
 * @property Priority $priority
 * @property User $reportedBy
 * @property StatusType $statusType
 * @property Task[] $tasks
 */
class Incident extends DashboardRecord
{



    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'incident';
    }

    // Colunas calculadas pela listagem, nunca gravadas na tabela incident.
    public $tasks_count;
    public $open_tasks_count;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['mitigate_by'], 'default', 'value' => null],
            [['location_id', 'title', 'description', 'incident_type_id', 'priority_id', 'status_type_id', 'reported_by', 'entity_id'], 'required'],
            [['location_id', 'incident_type_id', 'priority_id', 'status_type_id', 'reported_by', 'entity_id'], 'integer'],
            [['mitigate_by'], 'safe'],
            [['title'], 'string', 'max' => 25],
            [['description'], 'string', 'max' => 120],
            [['entity_id'], 'exist', 'skipOnError' => true, 'targetClass' => Entity::class, 'targetAttribute' => ['entity_id' => 'id']],
            [['incident_type_id'], 'exist', 'skipOnError' => true, 'targetClass' => IncidentType::class, 'targetAttribute' => ['incident_type_id' => 'id']],
            [['location_id'], 'exist', 'skipOnError' => true, 'targetClass' => Location::class, 'targetAttribute' => ['location_id' => 'id']],
            [['priority_id'], 'exist', 'skipOnError' => true, 'targetClass' => Priority::class, 'targetAttribute' => ['priority_id' => 'id']],
            [['status_type_id'], 'exist', 'skipOnError' => true, 'targetClass' => StatusType::class, 'targetAttribute' => ['status_type_id' => 'id']],
            [['reported_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['reported_by' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'location_id' => 'ID da Localização',
            'title' => 'Título',
            'description' => 'Descrição',
            'incident_type_id' => 'ID do Tipo do Incidente',
            'priority_id' => 'ID da Prioridade',
            'status_type_id' => 'ID do tipo de status',
            'mitigate_by' => 'Mitigar até',
            'reported_by' => 'Reportado por',
            'entity_id' => 'ID da Entidade',
        ];
    }

    /**
     * Gets query for [[Entity]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEntity()
    {
        return $this->hasOne(Entity::class, ['id' => 'entity_id']);
    }

    /**
     * Gets query for [[IncidentType]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIncidentType()
    {
        return $this->hasOne(IncidentType::class, ['id' => 'incident_type_id']);
    }

    /**
     * Gets query for [[Location]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLocation()
    {
        return $this->hasOne(Location::class, ['id' => 'location_id']);
    }

    /**
     * Gets query for [[Priority]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPriority()
    {
        return $this->hasOne(Priority::class, ['id' => 'priority_id']);
    }

    /**
     * Gets query for [[ReportedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getReportedBy()
    {
        return $this->hasOne(User::class, ['id' => 'reported_by']);
    }

    /**
     * Gets query for [[StatusType]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getStatusType()
    {
        return $this->hasOne(StatusType::class, ['id' => 'status_type_id']);
    }

    /**
     * Gets query for [[Tasks]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTasks()
    {
        return $this->hasMany(Task::class, ['incident_id' => 'id']);
    }

    /**
     * Lista de incidentes para dropdown
     * [id => title]
     */
    public static function dropDown(bool $activeOnly = false): array {
        $query = self::find();
        if ($activeOnly) {
            $query->andWhere(['!=', 'status_type_id', StatusType::STATUS_INCIDENT_RESOLVED]);
        }
        $rows = $query
            ->select(['id', 'title'])
            ->orderBy(['title' => SORT_ASC])
            ->asArray()
            ->all();

        return ArrayHelper::map($rows, 'id', 'title');
    }

    /**
     * Devolve o número total de incidentes de X tipo
     * EX. Número total de incidentes por fuga de água.
     *
     * Devolve -1 se não encontrar nada.
     */
    public static function incidentTotal($incidentType){
        if(Incident::find()->where(['incident_type_id' => $incidentType]) != null) {
            $incidentCount = Incident::find()
                ->where(['incident_type_id' => $incidentType])
                ->asArray()
                ->all();
            return $incidentCount;
        } else {
            return -1;
        }
    }

    /**
     * Devolve o número total de incidentes de X tipo PASSADOS
     * EX. Número total de incidentes por fuga de água que já foram concluídos
     *
     * Devolve -1 se não encontrar nada.
     */
    public static function incidentDoneTotal($incidentType){
        if(Incident::find()->where(['incident_type_id' => $incidentType]) != null) {
            $incidentCount = Incident::find()
                ->where(['incident_type_id' => $incidentType])
                ->andWhere(['status_type_id' => StatusType::STATUS_INCIDENT_RESOLVED])
                ->asArray()
                ->all();
            return $incidentCount;
        } else {
            return -1;
        }
    }

    /**
     * Devolve o número total de incidentes de X tipo ATIVOS
     * EX. Número total de incidentes por fuga de água que estão OPEN ou IN_PROGRESS
     *
     * Devolve -1 se não encontrar nada.
     */
    public static function incidentActiveTotal($incidentType = null){
        if($incidentType != null) {
            $incidentCount = Incident::find()
                ->where(['incident_type_id' => $incidentType])
                ->andWhere(['status_type_id' => [StatusType::STATUS_INCIDENT_OPEN, StatusType::STATUS_INCIDENT_IN_PROGRESS,]])
                ->asArray()
                ->all();
            return $incidentCount;
        } else  if ($incidentType == null){
            $incidentCount = Incident::find()
                ->where(['status_type_id' => [StatusType::STATUS_INCIDENT_OPEN, StatusType::STATUS_INCIDENT_IN_PROGRESS,]])
                ->asArray()
                ->all();
            return $incidentCount;
        } else {
            return -1;
        }
    }

    public static function findActiveByType($incidentType) {
        return self::find()
            ->where(['incident_type_id' => $incidentType])
            ->andWhere([
                'status_type_id' => [
                    StatusType::STATUS_INCIDENT_OPEN,
                    StatusType::STATUS_INCIDENT_IN_PROGRESS,
                ]
            ])
            ->with('location');
    }

    /** Cinco riscos de hoje, por prioridade, prazo e identificador. */
    public static function getToBeCompletedToday()
    {
        return self::find()
            ->where(['>=', 'mitigate_by', (new DateTime('today'))->format('Y-m-d H:i:s')])
            ->andWhere(['<', 'mitigate_by', (new DateTime('tomorrow'))->format('Y-m-d H:i:s')])
            ->andWhere(['!=', 'status_type_id', StatusType::STATUS_INCIDENT_RESOLVED])
            ->orderBy(['priority_id' => SORT_ASC, 'mitigate_by' => SORT_ASC, 'id' => SORT_ASC])
            ->limit(5)
            ->with(['tasks.assignedTo', 'statusType'])
            ->all();
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        if (!$insert && (int)$this->status_type_id === StatusType::STATUS_INCIDENT_RESOLVED
            && $this->getTasks()->andWhere(['!=', 'status_type_id', StatusType::STATUS_TASK_DONE])->exists()) {
            $this->addError('status_type_id', 'Não é possível terminar o incidente com tarefas abertas.');
            return false;
        }
        return true;
    }

    public function afterSave($insert, $changedAttributes) {
        if (!$insert && array_key_exists('location_id', $changedAttributes)) {
            Task::updateAll(['location_id' => $this->location_id], ['incident_id' => $this->id]);
        }
        parent::afterSave($insert, $changedAttributes);
        switch ($insert) {
            case (true):
                $action = 'CREATE';
                break;
            case (false):
                $action = 'UPDATE';
                break;
            default:
                $action = 'ERRO 101';
        }

        $entityID = $this->entity_id;
        $userID = Yii::$app->user->id;

        AuditLog::logAction($action, $entityID, $userID);
    }

    public function afterDelete() {
        parent::afterDelete();
        $entityID = $this->entity_id;
        $userID = Yii::$app->user->id;
        $action = 'DELETE';

        AuditLog::logAction($action, $entityID, $userID);
    }
}
