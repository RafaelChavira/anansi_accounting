<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Característica / gusto (Basto, Tradicional, Premium...). Catálogo único que usan los buyer
 * persona (lo que buscan) y las recetas (lo que ofrecen).
 *
 * business_id NULL = característica estándar, disponible para todos los negocios.
 *
 * @property int $id
 * @property int|null $business_id
 * @property string $name
 */
class TasteTrait extends ActiveRecord
{
    public static function tableName()
    {
        return 'taste_trait';
    }

    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    public function rules()
    {
        return [
            ['name', 'trim'],
            ['name', 'required'],
            ['name', 'string', 'max' => 100],
        ];
    }

    /**
     * Estándar + las del negocio, por nombre.
     * @return TasteTrait[]
     */
    public static function availableFor($businessId)
    {
        return static::find()
            ->where(['or', ['business_id' => null], ['business_id' => (int)$businessId]])
            ->orderBy('name ASC')
            ->all();
    }

    /**
     * Opciones para un Select2 de selección múltiple. El valor lleva prefijo "t" para
     * distinguir una característica existente ("t12") de una nueva que el usuario escribió.
     * @return array
     */
    public static function selectOptions($businessId)
    {
        $out = [];
        foreach (static::availableFor($businessId) as $t) {
            $out['t' . $t->id] = $t->name;
        }
        return $out;
    }

    /**
     * Convierte lo que manda el Select2 ("t12" existente, o texto nuevo) en ids de características
     * válidas para el negocio, creando las nuevas. Ignora ids ajenos.
     *
     * @param array|string|null $values
     * @return int[]
     */
    public static function resolveIds($values, $businessId)
    {
        $businessId = (int)$businessId;
        $ids = [];
        foreach ((array)$values as $value) {
            $value = trim((string)$value);
            if ($value === '') {
                continue;
            }
            if (preg_match('/^t(\d+)$/', $value, $m)) {
                $trait = static::find()
                    ->where(['id' => (int)$m[1]])
                    ->andWhere(['or', ['business_id' => null], ['business_id' => $businessId]])
                    ->one();
            } else {
                $name = mb_substr($value, 0, 100);
                // Si ya existe (sin importar mayúsculas), se reutiliza en vez de duplicar.
                $trait = static::find()
                    ->where(['LOWER(name)' => mb_strtolower($name)])
                    ->andWhere(['or', ['business_id' => null], ['business_id' => $businessId]])
                    ->one();
                if ($trait === null) {
                    $trait = new static(['name' => $name, 'business_id' => $businessId]);
                    if (!$trait->save()) {
                        $trait = null;
                    }
                }
            }
            if ($trait !== null) {
                $ids[(int)$trait->id] = (int)$trait->id;
            }
        }
        return array_values($ids);
    }
}
