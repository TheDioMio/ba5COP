<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "lodging_entry".
 *
 * @property int $id
 * @property int $lodging_site_id
 * @property int $people_count
 * @property string $checkin_at
 * @property string $checkout_at
 * @property string|null $notes
 *
 * @property LodgingSite $lodgingSite
 */
class LodgingEntry extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'lodging_entry';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['notes'], 'default', 'value' => null],
            [['lodging_site_id', 'people_count', 'checkin_at', 'unit_id'], 'required'],
            [['lodging_site_id'], 'integer'],
            [['people_count'], 'integer', 'min' => 1],
            [['people_count'], 'validateCapacity'],  //regra de validar capacidade antes de os colocar lá.
            ['checkin_at', 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true,
                'max' => date('Y-m-d'), 'tooBig' => 'A entrada não pode ser futura.'],
            ['checkout_at', 'safe'],
            [['checkout_at'], 'default', 'value' => null],
            [['notes'], 'string', 'max' => 30],
            [['unit_id'], 'exist', 'skipOnError' => true, 'targetClass' => Unit::class, 'targetAttribute' => ['unit_id' => 'id']],
            [['lodging_site_id'], 'exist', 'skipOnError' => true, 'targetClass' => LodgingSite::class, 'targetAttribute' => ['lodging_site_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'lodging_site_id' => 'ID do Alojamento',
            'unit_id' => 'ID da Unidade',
            'people_count' => 'N.º de Pessoas',
            'checkin_at' => 'Data Checkin',
            'checkout_at' => 'Data Checkout',
            'notes' => 'OBS.',
        ];
    }

    /**
     * Gets query for [[Unit]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUnit()
    {
        return $this->hasOne(Unit::class, ['id' => 'unit_id']);
    }

    /**
     * Gets query for [[LodgingSite]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getLodgingSite()
    {
        return $this->hasOne(LodgingSite::class, ['id' => 'lodging_site_id']);
    }

    /**
     * Devolve o número total de camas OCUPADAS em todos os alojamentos.
     *
     */
    public static function getOverallOccupancy(){
        $takenBeds = self::find()
            ->where(['checkout_at' => null])
            ->sum('people_count');
        return $takenBeds;
    }

    /**
     * Devolve o número total de camas OCUPADAS por efetivo EXTERNO
     */
    public static function getExternalOccupancy() {
        $externalOccupancy = self::find()
            ->joinWith('unit')
            ->where(['lodging_entry.checkout_at' => null])
            ->andWhere(['!=', 'unit.branch_id', 1])
            ->sum('lodging_entry.people_count');

        return $externalOccupancy;
    }

    /**
     * Devolve o número de efetivos externos num X tempo
     */
    public static function getExternalOccupancyAt(string $datetime): int
    {
        $total = self::find()
            ->joinWith('unit')
            ->where(['<=', 'lodging_entry.checkin_at', $datetime])
            ->andWhere([
                'or',
                ['lodging_entry.checkout_at' => null],
                ['>', 'lodging_entry.checkout_at', $datetime],
            ])
            ->andWhere(['!=', 'unit.branch_id', 1])
            ->sum('lodging_entry.people_count');

        return (int) ($total ?? 0);
    }

    /**
     * Devolve a query que é usada por dataproviders, neste caso os efetivos EXTERNOS atuais
     */
    public static function findActiveExternalOccupancy() {
        return self::find()
            ->joinWith('unit')
            ->where(['lodging_entry.checkout_at' => null])
            ->andWhere(['!=', 'unit.branch_id', 1]);
    }


    /**
     * Validador personalizado para a capacidade do alojamento
     */
    public function validateCapacity($attribute, $params) {
        if (!$this->hasErrors()) {
            $site = $this->lodgingSite; // Relação com o LodgingSite

            if ($site) {
                $available = min($site->capacity_available, $site->capacity_total - $site->getOccupiedBeds());

                // Se for um UPDATE, temos de somar o valor que já estava ocupado por este registo
                // para não nos validarmos contra nós próprios
                if (!$this->isNewRecord) {
                    $oldAttributes = $this->getOldAttributes();
                    $available += $oldAttributes['people_count'];
                }

                if ($this->people_count > $available) {
                    $this->addError($attribute, "Capacidade excedida! Este alojamento só tem {$available} camas disponíveis.");
                }
            }
        }
    }

    public static function getTotalOccupancyAt(string $datetime): int
    {
        return (int) self::find()
            ->where(['<=', 'checkin_at', date('Y-m-d', strtotime($datetime))])
            ->andWhere([
                'or',
                ['checkout_at' => null],
                ['>', 'checkout_at', $datetime],
            ])
            ->sum('people_count');
    }

    public static function getExternalEntriesWithin24H(): int
    {
        return (int) self::find()
            ->joinWith('unit')
            ->where(['>=', 'checkin_at', date('Y-m-d H:i:s', strtotime('-24 hours'))])
            ->andWhere(['!=', 'unit.branch_id', 1])
            ->sum('people_count');
    }

    public static function getExternalExitsWithin24H(): int
    {
        return (int) self::find()
            ->joinWith('unit')
            ->where(['>=', 'checkout_at', date('Y-m-d H:i:s', strtotime('-24 hours'))])
            ->andWhere(['!=', 'unit.branch_id', 1])
            ->sum('people_count');
    }
}
