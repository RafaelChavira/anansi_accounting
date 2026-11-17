<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Buyer persona / subsegmento de mercado del negocio.
 *
 * @property int $id
 * @property int $business_id
 * @property string $name               ¿Cómo los llaman?
 * @property string|null $description   ¿Cómo son?
 * @property string|null $observations
 *
 * @property TasteTrait[] $tasteTraits  Lo que buscan (emociones / gustos)
 */
class BuyerPersona extends ActiveRecord
{
    /** Recomendación (no es un límite): lo ideal es definir de 3 a 5. */
    const RECOMMENDED_MIN = 3;
    const RECOMMENDED_MAX = 5;

    /** @var array Valores del Select2 (ver TasteTrait::resolveIds). */
    public $traitValues = [];

    public static function tableName()
    {
        return 'buyer_persona';
    }

    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    public function rules()
    {
        return [
            [['name', 'description', 'observations'], 'trim'],
            ['name', 'required'],
            ['name', 'string', 'max' => 150],
            [['description', 'observations'], 'string'],
            ['traitValues', 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'name' => 'Buyer persona',
            'description' => 'Descripción',
            'observations' => 'Observaciones',
            'traitValues' => 'Emociones / gustos',
        ];
    }

    public function getTasteTraits()
    {
        return $this->hasMany(TasteTrait::class, ['id' => 'taste_trait_id'])
            ->viaTable('buyer_persona_taste_trait', ['buyer_persona_id' => 'id']);
    }

    /** Valores "t12" de las características ya guardadas, para precargar el Select2. */
    public function currentTraitValues()
    {
        $ids = (new \yii\db\Query())->select('taste_trait_id')->from('buyer_persona_taste_trait')
            ->where(['buyer_persona_id' => $this->id])->column();
        return array_map(function ($id) {
            return 't' . $id;
        }, $ids);
    }

    /**
     * Guarda el buyer persona y sus características en una transacción.
     */
    public function saveWithTraits()
    {
        $tx = static::getDb()->beginTransaction();
        try {
            if (!$this->save()) {
                $tx->rollBack();
                return false;
            }
            $ids = TasteTrait::resolveIds($this->traitValues, $this->business_id);
            static::getDb()->createCommand()->delete('buyer_persona_taste_trait', ['buyer_persona_id' => $this->id])->execute();
            foreach ($ids as $traitId) {
                static::getDb()->createCommand()->insert('buyer_persona_taste_trait', [
                    'buyer_persona_id' => $this->id,
                    'taste_trait_id' => $traitId,
                ])->execute();
            }
            $tx->commit();
            return true;
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
    }
}
