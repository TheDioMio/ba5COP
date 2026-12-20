<?php

namespace common\models;

use Yii;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "entity".
 *
 * @property int $id
 * @property int $entity_type_id
 *
 * @property AuditLog[] $auditLogs
 * @property DecisionLog[] $decisionLogs
 * @property EntityUpdate[] $entityUpdates
 * @property Incident[] $incidents
 * @property Location[] $locations
 * @property Request[] $requests
 * @property Task[] $tasks
 */
class Entity extends \yii\db\ActiveRecord
{
    const LOCATION_ID = 1;
    const INCIDENT_ID = 2;
    const TASK_ID = 3;
    const REQUEST_ID = 4;

    const DECISION_ID = 5;


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'entity';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['entity_type_id'], 'required'],
            [['entity_type_id'], 'integer'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'entity_type_id' => 'Entity Type ID',
        ];
    }

    /**
     * Gets query for [[AuditLogs]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAuditLogs()
    {
        return $this->hasMany(AuditLog::class, ['entity_id' => 'id']);
    }

    /**
     * Gets query for [[DecisionLogs]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getDecisionLogs()
    {
        return $this->hasMany(DecisionLog::class, ['entity_id' => 'id']);
    }

    /**
     * Gets query for [[EntityUpdates]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEntityUpdates()
    {
        return $this->hasMany(EntityUpdate::class, ['entity_id' => 'id']);
    }

    /**
     * Gets query for [[Incidents]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIncidents()
    {
        return $this->hasMany(Incident::class, ['entity_id' => 'id']);
    }

    /**
     * Gets query for [[Locations]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLocations()
    {
        return $this->hasMany(Location::class, ['entity_id' => 'id']);
    }

    /**
     * Gets query for [[Requests]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRequests()
    {
        return $this->hasMany(Request::class, ['entity_id' => 'id']);
    }

    /**
     * Gets query for [[Tasks]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTasks()
    {
        return $this->hasMany(Task::class, ['entity_id' => 'id']);
    }

    /**
     * Gets query for [[EntityType]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEntityType()
    {
        return $this->hasOne(EntityType::class, ['id' => 'entity_type_id']);
    }

    /**
     * Lista de entidades para dropdown
     * [id => entity_id]
     */
    public static function dropDown(): array
    {
        $rows = self::find()
            ->select(['id', 'entity_type_id'])
            ->orderBy(['id' => SORT_ASC])
            ->asArray()
            ->all();

        return ArrayHelper::map($rows, 'id', 'id');
    }

    /**
     * Converte de id para nome contreto da entidade
     * [id => task/incident/request.title]
     */
    public function getEntityName()
    {
        if ($task = Task::find()->where(['entity_id' => $this->id])->one()) {
            return $task->title;
        }

        if ($incident = Incident::find()->where(['entity_id' => $this->id])->one()) {
            return $incident->title;
        }

        if ($request = Request::find()->where(['entity_id' => $this->id])->one()) {
            return $request->origin;
        }

        if ($location = Location::find()->where(['entity_id' => $this->id])->one()) {
            return $location->name;
        }

        if ($decision = DecisionLog::find()->where(['entity_id' => $this->id])->one()) {
            return $decision->reason;
        }

        return null;
    }


    /** Guarda a entidade e o registo associado na mesma transação. */
    public static function saveWithEntity(Location|Incident|Task|Request|DecisionLog $model): bool
    {
        $type = match (true) {
            $model instanceof Location => self::LOCATION_ID,
            $model instanceof Incident => self::INCIDENT_ID,
            $model instanceof Task => self::TASK_ID,
            $model instanceof Request => self::REQUEST_ID,
            $model instanceof DecisionLog => self::DECISION_ID,
        };
        $transaction = self::getDb()->beginTransaction();
        try {
            $entity = self::createEntity($type);
            if ($entity === null) {
                throw new \RuntimeException('Erro ao criar entidade.');
            }
            $model->entity_id = $entity->id;
            if (!$model->save()) {
                $transaction->rollBack();
                $model->entity_id = null;
                return false;
            }
            $transaction->commit();
            return true;
        } catch (\Throwable $error) {
            $transaction->rollBack();
            throw $error;
        }
    }

    /**
     * Atribui ID's de identidade automaticamente, dependendo de que entidade se trata.
     * EX: Nova REQUEST é criada (começado pelo ID 4XXXX), atribui o próximo ID disponível.
     * [id => task/incident/request.title]
     */

    private static function createEntity(int $entityType): ?self
    {
        $start = match ($entityType) {
            self::LOCATION_ID => 10000,
            self::INCIDENT_ID => 20000,
            self::TASK_ID => 30000,
            self::REQUEST_ID => 40000,
            self::DECISION_ID => 50000,
        };

        $end = $start + 9999;

        // Serializa a atribuição de números do mesmo tipo, mesmo com a faixa vazia.
        $db = self::getDb();
        $db->createCommand('SELECT id FROM {{%entity_type}} WHERE id = :type FOR UPDATE',
            [':type' => $entityType])->queryScalar();
        $max = $db->createCommand(
            'SELECT id FROM {{%entity}} WHERE id BETWEEN :start AND :end ORDER BY id DESC LIMIT 1 FOR UPDATE',
            [':start' => $start, ':end' => $end]
        )->queryScalar();
        if ((int) $max >= $end) {
            throw new \OverflowException('Intervalo de identificadores de entidade esgotado.');
        }

        $entity = new self();
        $entity->id = $max ? ((int)$max + 1) : $start;
        $entity->entity_type_id = $entityType;

        return $entity->save(false) ? $entity : null;
    }
}
