<?php

namespace common\models;

/** O estado anterior é lido sob bloqueio, na mesma transação que grava a alteração. */
abstract class DashboardRecord extends \yii\db\ActiveRecord
{
    public function transactions()
    {
        return [self::SCENARIO_DEFAULT => self::OP_ALL];
    }

    private function lockCurrentRow(): bool
    {
        $row = static::findBySql('SELECT * FROM ' . static::tableName() . ' WHERE id = :id FOR UPDATE',
            [':id' => $this->getOldPrimaryKey()])->one();
        $previous = $this->getOldAttributes();
        if (!$row || array_intersect_key($row->getOldAttributes(), $previous) != $previous) {
            $field = match (true) {
                $this instanceof LodgingSite => 'capacity_available',
                $this instanceof Task => 'incident_id',
                default => 'status_type_id',
            };
            $this->addError($field, 'O registo mudou. Atualize a página e tente novamente.');
            return false;
        }
        return true;
    }

    public function beforeSave($insert)
    {
        return parent::beforeSave($insert) && ($insert || $this->lockCurrentRow());
    }

    public function beforeDelete()
    {
        return parent::beforeDelete() && $this->lockCurrentRow();
    }

    public function afterSave($insert, $changedAttributes)
    {
        $after = $this->getOldAttributes();
        DashboardTrend::record($this, $insert ? [] : $changedAttributes + $after, $after);
        parent::afterSave($insert, $changedAttributes);
    }

    public function afterDelete()
    {
        DashboardTrend::record($this, $this->getAttributes(), []);
        parent::afterDelete();
    }
}
