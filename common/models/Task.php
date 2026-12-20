<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "task".
 *
 * @property int $id
 * @property int $location_id
 * @property int $incident_id
 * @property string $title
 * @property string $description
 * @property int $priority_id
 * @property int $status_type_id
 * @property int $assigned_to
 * @property int $created_by
 * @property string $created_at
 * @property string $due_at
 * @property int $entity_id
 *
 * @property User $createdBy
 * @property Entity $entity
 * @property Incident $incident
 * @property Location $location
 * @property Priority $priority
 * @property StatusType $statusType
 */
class Task extends \yii\db\ActiveRecord {
    const MAX_PRIORITY = 1;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'task';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['block_reason'], 'default', 'value' => null],
            [['location_id', 'incident_id', 'title', 'description', 'priority_id', 'status_type_id', 'assigned_to', 'created_by', 'due_at', 'entity_id'], 'required'],
            [['location_id', 'incident_id', 'priority_id', 'status_type_id', 'assigned_to', 'created_by', 'entity_id'], 'integer'],
            ['due_at', 'date', 'format' => 'php:Y-m-d'],
            ['due_at', 'compare',
                'compareValue' => substr($this->created_at ?: date('Y-m-d'), 0, 10),
                'operator' => '>=',
                'type' => 'string',
                'message' => 'A data limite não pode ser anterior à criação da tarefa.',
            ],
            [['title'], 'string', 'max' => 20],
            [['description', 'block_reason'], 'string', 'max' => 120],
            [['entity_id'], 'exist', 'skipOnError' => true, 'targetClass' => Entity::class, 'targetAttribute' => ['entity_id' => 'id']],
            [['incident_id'], 'exist', 'skipOnError' => true, 'targetClass' => Incident::class, 'targetAttribute' => ['incident_id' => 'id']],
            [['location_id'], 'exist', 'skipOnError' => true, 'targetClass' => Location::class, 'targetAttribute' => ['location_id' => 'id']],
            [['priority_id'], 'exist', 'skipOnError' => true, 'targetClass' => Priority::class, 'targetAttribute' => ['priority_id' => 'id']],
            [['status_type_id'], 'exist', 'skipOnError' => true, 'targetClass' => StatusType::class, 'targetAttribute' => ['status_type_id' => 'id']],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
            [['assigned_to'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['assigned_to' => 'id']],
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
            'incident_id' => 'ID do Incidente',
            'title' => 'Título',
            'description' => 'Descrição',
            'priority_id' => 'ID da Prioridade',
            'status_type_id' => 'ID do Status',
            'block_reason' => 'Bloqueio',
            'assigned_to' => 'Entregue a',
            'created_by' => 'Criado por',
            'created_at' => 'Criado às',
            'due_at' => 'Deadline',
            'entity_id' => 'ID da Entidade',
        ];
    }


    /**
     * Gets query for [[AssignedTo]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAssignedTo()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_to']);
    }

    /**
     * Gets query for [[CreatedBy]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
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
     * Gets query for [[Incident]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIncident()
    {
        return $this->hasOne(Incident::class, ['id' => 'incident_id']);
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
     * Gets query for [[StatusType]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getStatusType()
    {
        return $this->hasOne(StatusType::class, ['id' => 'status_type_id']);
    }

    /**
     * Devolve o número total de tarefas CRÍTICAS, independentemente do estado.
     */
    public static function getCriticalTasks() {
        $criticalTasks = self::find()
            ->where(['priority_id' => self::MAX_PRIORITY])
            ->asArray()
            ->all();

        return $criticalTasks;
    }

    /**
     * Devolve a query que é usada por dataproviders, neste caso todas as tarefas CRÍTICAS ativas
     */
    public static function findActiveCritical() {
        return self::find()
            ->where(['priority_id' => self::MAX_PRIORITY])
            ->andWhere([
                'status_type_id' => [
                    StatusType::STATUS_TASK_NEW,
                    StatusType::STATUS_TASK_DOING,
                ]
            ])
            ->with(['priority', 'statusType', 'incident', 'location', 'createdBy']);
    }

    /**
     * Devolve o array total das tarefas CRÍTICAS ATIVAS
     */
    public static function getActiveCriticalTasks() {
        $criticalTasks =  self::find()
            ->where(['priority_id' => self::MAX_PRIORITY])
            ->andWhere([
                'status_type_id' => [
                    StatusType::STATUS_TASK_NEW,
                    StatusType::STATUS_TASK_DOING,
                ]
            ])
            ->asArray()
            ->with(['priority', 'statusType', 'incident', 'location', 'createdBy'])
            ->all();

        return $criticalTasks;
    }

    /**
     * Devolve o array total das tarefas CRÍTICAS FECHADAS
     */
    public static function getClosedCriticalTasks() {
        $criticalTasks =  self::find()
            ->with(['statusType', 'assignedTo'])
            ->where(['priority_id' => self::MAX_PRIORITY])
            ->andWhere(['status_type_id' => [StatusType::STATUS_TASK_DONE]])
            ->asArray()
            ->with(['priority', 'statusType', 'incident', 'location', 'createdBy'])
            ->all();

        return $criticalTasks;
    }

    /**
     * Devolve o array total das últimas 10 tarefas
     */
    public static function getLatest10Tasks($statusTypeId = null)
    {
        $query = self::find()
            ->with(['priority', 'assignedTo', 'statusType'])
            ->orderBy(['priority_id' => SORT_ASC])
            ->limit(10);

        if ($statusTypeId !== null) {
            $query->andWhere(['status_type_id' => $statusTypeId]);
        }

        return $query->all();
    }


    /**
     * Este metodo atualiza as tabelas auditLog para ter um histórico automático de mudanças.
     * No caso, depois de uma ação CR(Create, Update), atualiza isso no auditLog.
     */
    public function afterSave($insert, $changedAttributes) {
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
        $entityID = $this->entity_id;
        $userID = Yii::$app->user->id;
        $action = 'DELETE';

        AuditLog::logAction($action, $entityID, $userID);
    }

    public static function getActiveCriticalTasksAt(string $datetime): int
    {
        return (int) self::find()
            ->where(['priority_id' => Priority::PRIORITY_CRITICAL])
            ->andWhere(['<=', 'created_at', $datetime])
            ->andWhere([
                'status_type_id' => [
                    StatusType::STATUS_TASK_NEW,
                    StatusType::STATUS_TASK_DOING,
                ],
            ])
            ->count();
    }
}
