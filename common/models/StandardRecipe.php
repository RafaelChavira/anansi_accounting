<?php

namespace common\models;

use rico\yii2images\behaviors\ImageBehave;
use rico\yii2images\models\Image;
use Yii;
use yii\db\ActiveQuery;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\web\UploadedFile;

/**
 * This is the model class for table "standard_recipe".
 *
 * @property int $id
 * @property int $business_id
 * @property string|null $flowchart
 * @property string|null $equipment
 * @property string|null $allergies
 * @property string|null $steps
 * @property string $type
 *
 * @property IngredientStandardRecipe[] $ingredientStandardRecipes
 * @property MainStepsPictures[] $mainStepsPictures
 * @property MenuStandardRecipe[] $menuStandardRecipes
 * @property Business $business
 * @property StandardRecipeSubStandardRecipe[] $standardRecipeSubStandardRecipes
 * @property StandardRecipeSubStandardRecipe[] $standardRecipeSubStandardRecipes0
 * @property string $title [varchar(255)]
 * @property string $time_of_preparation [varchar(255)]
 * @property float $yield [float]
 * @property string $yield_um [varchar(255)]
 * @property float $portions [varchar(255)]
 * @property string $lifetime [varchar(255)]
 * @property-read mixed $higherPrice
 * @property-read mixed $lastPrice
 * @property-read mixed $subStandardRecipes
 * @property-read mixed $subRecipeLastPrice
 * @property-read \yii\db\ActiveQuery $ingredients
 * @property-read mixed $recipeHigherPrice
 * @property-read mixed $formattedType
 * @property-read mixed $ingredientRelations
 * @property-read mixed $recipeAvgPrice
 * @property-read mixed $subRecipeHigherPrice
 * @property-read mixed $avgPrice
 * @property-read mixed $subRecipeAvgPrice
 * @property-read mixed $recipeLastPrice
 * @property-read RecipeStep[] $recipeSteps
 * @property bool $in_construction [tinyint(1)]
 * @property string $type_of_recipe [varchar(255)]
 * @property float $price [float]
 * @property int $convoy_id [int]
 * @property string $other_specs
 * @property float $sales [float]
 * @property-read null|string $mainImageUrl
 * @property-read string $name
 * @property-read array $recipeImagesId
 * @property-read null|array $mainImageId
 * @property-read float $costPercent
 * @property-read array $recipeImagesUrl
 * @property-read mixed $convoy
 * @property bool $in_menu [tinyint(1)]
 * @property float $custom_cost [float]
 * @property-read mixed $cost
 * @property float $custom_price [float]
 * @property string $um
 * @property bool $is_food
 */
class StandardRecipe extends \yii\db\ActiveRecord
{
    const STANDARD_RECIPE_TYPE_MAIN = 'main';
    const STANDARD_RECIPE_TYPE_SUB = 'sub';

    public $mainImage;
    public $stepsImages;


    const QUADRANTS = [
        "ALTAALTA" => "ESTRELLA",
        "ALTABAJA" => "VACA",
        "BAJABAJA" => "PERRO",
        "BAJAALTA" => "ENIGMA",
    ];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'standard_recipe';
    }

    public static function populateRecord($record, $row)
    {
        parent::populateRecord($record, $row);

        if (empty($record->custom_price)) {
            $record->custom_price = $record->price;
        }

        if (empty($record->custom_cost)) {
            $record->custom_cost = $record->cost;
        }

    }    public function behaviors()
    {
        return [
            'image' => [
                'class' => ImageBehave::class,
            ],
            'numberFormatter' => [
                'class' => \common\behaviors\NumberFormatterBehavior::class,
                'priceFields' => ['price', 'custom_cost'],
            ]
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['business_id', 'type', 'title', 'type_of_recipe', 'yield', 'yield_um', 'portions', 'um'], 'required'],
            [['title'], 'trim'], // Eliminar espacios al inicio y final
            [['business_id', 'convoy_id'], 'integer'],
            [['flowchart', 'equipment', 'steps', 'allergies', 'title', 'time_of_preparation', 'yield_um', 'lifetime', 'type_of_recipe', 'other_specs'], 'string'],
            [['type', 'um'], 'string', 'max' => 255],
            [['observation'], 'string'],
            [['type'], 'in', 'range' => [self::STANDARD_RECIPE_TYPE_MAIN, self::STANDARD_RECIPE_TYPE_SUB]],
            [['business_id'], 'exist', 'skipOnError' => true, 'targetClass' => Business::className(), 'targetAttribute' => ['business_id' => 'id']],
            [[
                'yield',
                'portions',
                'sales',
                'custom_cost',
                'custom_price'
            ], 'number'],
            [['price'], 'validatePrice'],
            [['in_construction', 'in_menu', 'is_food'], 'boolean'],
            [['mainImage', 'stepsImages'], 'safe'],
            ['title', 'unique', 'targetAttribute' => ['title', 'type', 'business_id'], 'message' => Yii::t('app', "This name is already taken")],

        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'business_id' => 'Business ID',
            'flowchart' => Yii::t('app', 'Flowchart'),
            'equipment' => Yii::t('app', 'Equipment'),
            'steps' => Yii::t('app', 'Steps or special cares'),
            'allergies' => Yii::t('app', 'Allergens'),
            'type' => Yii::t('app', 'Type'),
            'mainImage' => Yii::t('app', 'Recipe Image'),
            'stepsImages' => Yii::t('app', 'Steps images'),
            'type_of_recipe' => Yii::t('app', 'Type of Recipe'),
            'yield' => Yii::t('app', "Yield"),
            'yield_um' => Yii::t('app', 'Unit of measurement'),
            'price' => Yii::t('app', 'Price'),
            'convoy_id' => Yii::t('app', 'Convoy'),
            'other_specs' => Yii::t('app', 'Other specifications'),
            'sales' => Yii::t('app', 'Sales'),
            'in_menu' => Yii::t('app', 'In menu'),
            'title' => Yii::t('app', 'Title'),
            'time_of_preparation' => Yii::t('app', 'Time Of Preparation'),
            'um' => Yii::t('app', 'Unit of measurement'),
            'portions' => Yii::t('app', 'Porciones'),
            'lifetime' => Yii::t('app', 'Duración'),
            'observation' => Yii::t('app', 'Observaciones'),

        ];
    }


    /**
     * Guarda los campos pendientes para esta receta o subreceta
     * @param string[] $fields
     */
    public function savePendingFields($fields)
    {
        $modelType = ($this->type == self::STANDARD_RECIPE_TYPE_SUB) ? 'subrecipe' : 'recipe';
        \common\models\PendingField::deleteAll([
            'model_type' => $modelType,
            'model_id' => $this->id
        ]);
        $now = time();
        foreach ($fields as $field) {
            $pending = new \common\models\PendingField();
            $pending->model_type = $modelType;
            $pending->model_id = $this->id;
            $pending->field = $field;
            $pending->created_at = $now;
            $pending->updated_at = $now;
            $pending->save(false);
        }
    }

    /**
     * Devuelve un array de campos pendientes para esta receta
     * @return string[]
     */
    public function getPendingFields()
    {
        return \common\models\PendingField::find()
            ->select('field')
            ->where([
                'model_type' => 'recipe',
                'model_id' => $this->id
            ])->column();
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        // Guardar campos pendientes si vienen en la request
        $pendingFields = \Yii::$app->request->post('pending_fields', []);
        if (is_string($pendingFields)) {
            $pendingFields = json_decode($pendingFields, true);
        }
        if (is_array($pendingFields)) {
            $this->savePendingFields($pendingFields);
        }

        $this->uploadImages();
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($insert) {
            $this->in_menu = true;
        }

        // Auto-derive is_food from the recipe category for main recipes
        if ($this->type === self::STANDARD_RECIPE_TYPE_MAIN && !empty($this->type_of_recipe)) {
            $category = RecipeCategory::find()
                ->where([
                    'name' => $this->type_of_recipe,
                    'business_id' => $this->business_id,
                    'type' => RecipeCategory::TYPE_MAIN,
                ])
                ->one();
            if ($category && $category->is_food !== null) {
                $this->is_food = (bool)$category->is_food;
            }
        }
        
        // Convert comma to dot in decimal values and remove thousands separators
        if (is_string($this->price)) {
            // First handle numeric values with thousands separators like 10,000,000.90 or 10.000.000,90
            if (preg_match('/^\s*[0-9]{1,3}([,.][0-9]{3})+([,.][0-9]+)?\s*$/', $this->price)) {
            // Determine the decimal separator (last comma or period)
            $lastComma = strrpos($this->price, ',');
            $lastPeriod = strrpos($this->price, '.');
            
            // The decimal separator is the last occurrence of comma or period
            $decimalSeparator = ($lastComma > $lastPeriod) ? ',' : '.';
            $thousandSeparator = ($decimalSeparator == ',') ? '.' : ',';
            
            // Remove thousand separators and convert decimal separator to dot
            $this->price = str_replace($thousandSeparator, '', $this->price);
            if ($decimalSeparator == ',') {
                $this->price = str_replace(',', '.', $this->price);
            }
            } 
            // Simple comma to dot conversion for values like 1234,56
            else if (strpos($this->price, ',') !== false) {
            $this->price = str_replace(',', '.', $this->price);
            }
        }

        return true;
    }
    public function validatePrice($attribute, $params)
{
    $value = $this->$attribute;
    
    // Si ya es un número, validar directamente
    if (is_numeric($value)) {
        if ($value < 0 || $value > 999999.99) {
            $this->addError($attribute, 'El precio debe estar entre 0 y 999,999.99');
        }
        return;
    }
    
    // Si es string, intentar convertir
    if (is_string($value)) {
        // Detectar el formato y convertir
        if (preg_match('/^[0-9]{1,3}(,[0-9]{3})+(.[0-9]{1,2})?$/', $value)) {
            // Formato americano: 1,234.56
            $numericValue = str_replace(',', '', $value);
        } elseif (preg_match('/^[0-9]{1,3}(\.[0-9]{3})+(,[0-9]{1,2})?$/', $value)) {
            // Formato europeo: 1.234,56
            $numericValue = str_replace(['.', ','], ['', '.'], $value);
        } elseif (strpos($value, ',') !== false && strpos($value, '.') === false) {
            // Formato simple con coma: 1234,56
            $numericValue = str_replace(',', '.', $value);
        } else {
            $numericValue = $value;
        }
        
        if (!is_numeric($numericValue)) {
            $this->addError($attribute, 'El precio debe ser un número válido');
            return;
        }
        
        $numericValue = (float)$numericValue;
        if ($numericValue < 0 || $numericValue > 999999.99) {
            $this->addError($attribute, 'El precio debe estar entre 0 y 999,999.99');
            return;
        }
        
        // Almacenar el valor convertido
        $this->$attribute = $numericValue;
    } else {
        $this->addError($attribute, 'El precio debe ser un número');
    }
}

    /**
     * Gets query for [[IngredientStandardRecipes]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIngredients()
    {
        return $this->hasMany(IngredientStock::className(), ['id' => 'ingredient_id'])
            ->viaTable('ingredient_standard_recipe', ['standard_recipe_id' => 'id']);
    }

    /**
     * Clasificación sensorial / emocional de la receta (catálogo compartido con los buyer persona).
     */
    public function getTasteTraits()
    {
        return $this->hasMany(TasteTrait::class, ['id' => 'taste_trait_id'])
            ->viaTable('standard_recipe_taste_trait', ['standard_recipe_id' => 'id']);
    }

    /** Valores "t12" de las características guardadas, para precargar el Select2 de la receta. */
    public function currentTasteTraitValues()
    {
        if ($this->isNewRecord) {
            return [];
        }
        $ids = (new Query())->select('taste_trait_id')->from('standard_recipe_taste_trait')
            ->where(['standard_recipe_id' => $this->id])->column();
        return array_map(function ($id) {
            return 't' . $id;
        }, $ids);
    }

    /**
     * Reemplaza la clasificación de la receta por lo que mandó el Select2. Las características
     * nuevas que escribió el usuario se crean para el negocio de la receta.
     *
     * @param array|string|null $values Valores del Select2 ("t12" = existente, texto = nueva).
     */
    public function saveTasteTraits($values)
    {
        $ids = TasteTrait::resolveIds($values, $this->business_id);
        $db = static::getDb();
        $db->createCommand()->delete('standard_recipe_taste_trait', ['standard_recipe_id' => $this->id])->execute();
        foreach ($ids as $traitId) {
            $db->createCommand()->insert('standard_recipe_taste_trait', [
                'standard_recipe_id' => $this->id,
                'taste_trait_id' => $traitId,
            ])->execute();
        }
    }

    public function getIngredientRelations()
    {
        return $this->hasMany(IngredientStandardRecipe::class, ['standard_recipe_id' => 'id']);
    }
    public function getIngredientRelationsSub()
    {
        return $this->hasMany(IngredientStandardRecipe::class, ['standard_recipe_id' => 'id'])
            ->innerJoinWith('standardRecipe', function ($query) {
                $query->andWhere(['standard_recipe.type' => self::STANDARD_RECIPE_TYPE_SUB]);
            });
    }

    public function getSubStandardRecipes()
    {
        return StandardRecipe::find()
            ->innerJoin('standard_recipe_sub_standard_recipe', 'standard_recipe_sub_standard_recipe.sub_standard_recipe_id=standard_recipe.id')
            ->where(['standard_recipe_sub_standard_recipe.standard_recipe_id' => $this->id])
            ->andWhere(['type' => self::STANDARD_RECIPE_TYPE_SUB]);
    }

    /**
     * Gets the count of main and sub recipes that use this recipe as a sub-recipe
     *
     * @return array Array with keys 'main' and 'sub' containing the respective counts
     */
    public function getSubRecipeCount()
    {
        $mainCount = StandardRecipe::find()
            ->innerJoin('standard_recipe_sub_standard_recipe', 'standard_recipe_sub_standard_recipe.standard_recipe_id=standard_recipe.id')
            ->where(['standard_recipe_sub_standard_recipe.sub_standard_recipe_id' => $this->id])
            ->andWhere(['standard_recipe.type' => self::STANDARD_RECIPE_TYPE_MAIN])
            ->count();
        
        $subCount = StandardRecipe::find()
            ->innerJoin('standard_recipe_sub_standard_recipe', 'standard_recipe_sub_standard_recipe.standard_recipe_id=standard_recipe.id')
            ->where(['standard_recipe_sub_standard_recipe.sub_standard_recipe_id' => $this->id])
            ->andWhere(['standard_recipe.type' => self::STANDARD_RECIPE_TYPE_SUB])
            ->count();
        
        return [
            'main' => $mainCount,
            'sub' => $subCount
        ];
    }

    /**
     * Gets query for [[MainStepsPictures]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMainStepsPictures()
    {
        return $this->hasMany(MainStepsPicture::className(), ['standard_recipe_id' => 'id']);
    }

    /**
     * Gets query for [[Business]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getBusiness()
    {
        return $this->hasOne(Business::className(), ['id' => 'business_id']);
    }

    /**
     * @return ActiveQuery | RecipeStep[]
     */
    public function getRecipeSteps()
    {
        return $this->hasMany(RecipeStep::class, ['recipe_id' => 'id']);
    }

    public function addUpdateIngredient($ingredientId, $quantity = 1)
    {
        $isLinked = $this->getIngredientRelations()
            ->where([
                'ingredient_id' => $ingredientId,
            ])
            ->exists();

        if ($isLinked) {
            Yii::$app->db->createCommand()
                ->update(
                    'ingredient_standard_recipe',
                    [
                        'quantity' => $quantity
                    ],
                    [
                        'ingredient_id' => $ingredientId,
                        'standard_recipe_id' => $this->id
                    ]
                )
                ->execute();
        } else {
            $model = new IngredientStandardRecipe([
                'ingredient_id' => intval($ingredientId),
                'quantity' => floatval($quantity),
                'standard_recipe_id' => intval($this->id)
            ]);
            $model->save();
        }

        return $isLinked;
    }

    public function addUpdateSubRecipe($recipeId, $quantity)
    {
        $isLinked = $this->getSubStandardRecipes()
            ->andWhere(['standard_recipe.id' => $recipeId])
            ->exists();

        if ($isLinked) {
            Yii::$app->db->createCommand()
                ->update(
                    'standard_recipe_sub_standard_recipe',
                    [
                        'quantity' => $quantity
                    ],
                    [
                        'sub_standard_recipe_id' => $recipeId,
                        'standard_recipe_id' => $this->id
                    ]
                )
                ->execute();
        } else {
            Yii::$app->db->createCommand()
                ->insert(
                    'standard_recipe_sub_standard_recipe',
                    ['sub_standard_recipe_id' => $recipeId, 'quantity' => $quantity, 'standard_recipe_id' => $this->id],
                )
                ->execute();
        }

        return $isLinked;
    }

    /**
     * Returns all IDs of recipes that are ancestors of this recipe
     * (i.e., recipes that directly or indirectly contain this recipe as a sub-recipe).
     * Adding any of these as a sub-recipe would create a circular dependency.
     *
     * @return int[]
     */
    public function getAncestorIds(): array
    {
        $forbiddenIds = [$this->id];
        $queue = [$this->id];
        $visited = [];

        while (!empty($queue)) {
            $currentId = array_shift($queue);
            if (in_array($currentId, $visited, true)) {
                continue;
            }
            $visited[] = $currentId;

            $parentIds = (new \yii\db\Query())
                ->select('standard_recipe_id')
                ->from('standard_recipe_sub_standard_recipe')
                ->where(['sub_standard_recipe_id' => $currentId])
                ->column();

            foreach ($parentIds as $parentId) {
                if (!in_array($parentId, $forbiddenIds, true)) {
                    $forbiddenIds[] = (int)$parentId;
                }
                $queue[] = $parentId;
            }
        }

        return $forbiddenIds;
    }

    /**
     * Checks whether adding the given sub-recipe would create a circular dependency.
     *
     * @param int $subRecipeId
     * @return bool
     */
    public function wouldCreateCircularDependency(int $subRecipeId): bool
    {
        return in_array($subRecipeId, $this->getAncestorIds(), true);
    }

    public function removeIngredient($id)
    {
        Yii::$app->db->createCommand()
            ->delete(
                'ingredient_standard_recipe',
                ['ingredient_id' => $id, 'standard_recipe_id' => $this->id]
            )->execute();
    }

    public function removeSubRecipe($id)
    {
        Yii::$app->db->createCommand()
            ->delete(
                'standard_recipe_sub_standard_recipe',
                ['sub_standard_recipe_id' => $id, 'standard_recipe_id' => $this->id]
            )->execute();
    }

    public function getQuantityLinked($recipeId)
    {
        $data = (new Query())
            ->select("*")
            ->from("standard_recipe_sub_standard_recipe srssr")
            ->where(['srssr.standard_recipe_id' => $recipeId])
            ->andWhere(['srssr.sub_standard_recipe_id' => $this->id])
            ->one();
        return empty($data) ? 0 : $data['quantity'];
    }    public function getSubRecipeLastPrice()
    {
        $ingredients = $this->ingredientRelations;
        $lastPrices = ArrayHelper::getColumn($ingredients, function ($ingredient) {
            return $ingredient->lastUnitPrice * $ingredient->quantity;
        });

        $total = array_sum($lastPrices);

        // Si no hay porciones o es cero, retornar el total sin dividir
        if (empty($this->portions) || $this->portions == 0) {
            return $total;
        }

        return $total / $this->portions;
    }    public function getSubRecipeHigherPrice()
    {
        /** @var IngredientStandardRecipe[] $isr */
        $ingredients = $this->ingredientRelations;
        $lastPrices = ArrayHelper::getColumn($ingredients, function ($ingredient) {
            return $ingredient->higherUnitPrice * $ingredient->quantity;
        });

        $total = array_sum($lastPrices);
        
        // Si no hay porciones o es cero, retornar el total sin dividir
        if (empty($this->portions) || $this->portions == 0) {
            return $total;
        }

        return $total / $this->portions;

    }    public function getSubRecipeAvgPrice()
    {
        $ingredients = $this->ingredientRelations;
        $lastPrices = ArrayHelper::getColumn($ingredients, function ($ingredient) {
            return $ingredient->avgUnitPrice * $ingredient->quantity;
        });

        $total = array_sum($lastPrices);

        // Si no hay porciones o es cero, retornar el total sin dividir
        if (empty($this->portions) || $this->portions == 0) {
            return $total;
        }

        return $total / $this->portions;

    }

    public function getRecipeLastPrice()
    {
        $ingredients = $this->ingredientRelations;
        $lastPrices = ArrayHelper::getColumn($ingredients, function ($ingredient) {
            if ($ingredient->exclude_from_cost) {
                if ($ingredient->cost_percentage > 0) {
                    return $ingredient->lastUnitPrice * $ingredient->quantity * ($ingredient->cost_percentage / 100);
                }
                return 0;
            }
            return $ingredient->lastUnitPrice * $ingredient->quantity;
        });


        $subRecipes = $this->getSubStandardRecipes()->all();
        $lastPrices = array_merge($lastPrices, ArrayHelper::getColumn($subRecipes, function (StandardRecipe $subRecipe) {
            return $subRecipe->custom_cost * $subRecipe->getQuantityLinked($this->id);
        }));

        if (!empty($this->convoy_id)) {
            $lastPrices[] = $this->convoy->amount;
        }        $total = array_sum($lastPrices);
        
        // Si no hay porciones o el rendimiento es cero, retornar el total sin dividir
        if (empty($this->portions) || empty($this->yield) || $this->portions == 0 || $this->yield == 0) {
            return $total;
        }
        
        return $total / $this->portions / $this->yield;
    }

    public function getRecipeHigherPrice()
    {
        $ingredients = $this->getIngredients()->all();
        $higherPrices = ArrayHelper::getColumn($ingredients, 'higherUnitPrice');

        $subRecipes = $this->getSubStandardRecipes()->all();
        $higherPrices = array_merge($higherPrices, ArrayHelper::getColumn($subRecipes, 'subRecipeHigherPrice'));

        return array_sum($higherPrices);
    }

    public function getRecipeAvgPrice()
    {
        $ingredients = $this->getIngredients()->all();
        $avgPrices = ArrayHelper::getColumn($ingredients, 'avgUnitPrice');

        $subRecipes = $this->getSubStandardRecipes()->all();
        $avgPrices = array_merge($avgPrices, ArrayHelper::getColumn($subRecipes, 'subRecipeAvgPrice'));

        return array_sum($avgPrices);
    }

    public function getLastPrice()
    {
        if ($this->type == self::STANDARD_RECIPE_TYPE_MAIN) {
            return $this->getRecipeLastPrice();
        } else {
            return $this->getSubRecipeLastPrice();
        }
    }

    public function getHigherPrice()
    {
        if ($this->type == self::STANDARD_RECIPE_TYPE_MAIN) {
            return $this->getSubRecipeHigherPrice();
        } else {
            return $this->getSubRecipeHigherPrice();
        }
    }

    public function getAvgPrice()
    {
        if ($this->type == self::STANDARD_RECIPE_TYPE_MAIN) {
            return $this->getRecipeAvgPrice();
        } else {
            return $this->getSubRecipeAvgPrice();
        }
    }

    public function getFormattedType()
    {
        if ($this->type == self::STANDARD_RECIPE_TYPE_MAIN) {
            return Yii::t('app', 'Recipe');
        } else {
            return Yii::t('app', 'Sub Recipe');
        }
    }

    public function uploadImages()
    {
        $_mainImage = UploadedFile::getInstance($this, 'mainImage');
        if ($_mainImage) {
            $image = $this->attachImage($_mainImage->tempName, true);
            $this->setMainImage($image);
        }

        $_stepsImages = UploadedFile::getInstances($this, 'stepsImages');
        if ($_stepsImages) {
            foreach ($_stepsImages as $image) {
                $this->attachImage($image->tempName, false);
            }
        }
    }

    public function getRecipeImagesUrl()
    {
        /** @var Image[] $images */
        $images = $this->getImages();
        $urls = [];
        foreach ($images as $image) {
            if (($image->getPrimaryKey() != null || $image->getPrimaryKey() > 0) && $image->isMain == 0) {
                $urls[] = Yii::$app->request->hostInfo . $image->getUrl(400);
            }
        }

        return $urls;
    }

    public function getRecipeImagesId()
    {
        /** @var Image[] $images */
        $images = $this->getImages();
        $ids = [];
        foreach ($images as $image) {
            if (($image->getPrimaryKey() != null || $image->getPrimaryKey() > 0) && $image->isMain == 0) {
                $ids[] = ['key' => $image->id];
            }
        }

        return $ids;
    }
    public function getProcedureStepsImages()
{
    $images = [];
    foreach ($this->getRecipeSteps()->andWhere(['type' => \common\models\RecipeStep::STEP_TYPE_PROCEDURE])->all() as $step) {
        $img = $step->getImage();
        if ($img && strpos($img->getUrl(), 'no-image') === false) {
            $images[] = $img;
        }
    }
    return $images;
}

    public function getMainImageUrl()
    {
        /** @var Image[] $images */
        $image = $this->getImage();
        if (($image->getPrimaryKey() != null || $image->getPrimaryKey() > 0) && $image->isMain == 1) {
            return Yii::$app->request->hostInfo . $image->getUrl(400);
        }
        return null;
    }

    public function getMainImageId()
    {
        /** @var Image $image */
        $image = $this->getImage();

        return ($image) ? ['key' => $image->id] : null;
    }

    public function getCostPercent($custom = false)
    {
        $price = (float) $this->price;
        $customPrice = (float) $this->custom_price;

        if ($price == 0 || $customPrice == 0) {
            return 0.0;
        }

        if ($custom && $customPrice > 0) {
            return round(((float) $this->custom_cost / $customPrice), 2);
        }

        return round(($this->recipeLastPrice / $price), 2);
    }

    public function getCategory()
    {
        return $this->hasOne(RecipeCategory::class, ['name' => 'type_of_recipe']);
    }

    public function getName()
    {
        return $this->title;
    }

    public function getConvoy()
    {
        return $this->hasOne(Convoy::class, ['id' => 'convoy_id']);
    }

    public function getCost()
    {
        return $this->recipeLastPrice;
    }

    public function getSalesPercent($totalSales)
    {

        if (empty($totalSales)) {
            return 0;
        }

        return round($this->sales / $totalSales, 2);
    }

    public function getSalesAmount()
    {
        return $this->sales * $this->price;
    }

    public function getSalesAmountPercent($totalSalesAmount)
    {
        if (empty($totalSalesAmount)) {
            return 0;
        }

        return round($this->salesAmount / $totalSalesAmount, 2);
    }

    public function getCpr($totalSales = 0)
    {
        return $this->costPercent * $this->getSalesPercent($totalSales);
    }

    public function getPopularity($popularityAxis, $totalSales)
    {
        $salesPercent = $this->getSalesPercent($totalSales) * 100;
        if ($salesPercent >= $popularityAxis) {
            return 'ALTA';
        } else {
            return 'BAJA';
        }
    }

    public function getEffectiveness($costEffectivenessAxis, $totalSales)
    {
        $retributionMargin = $this->price - $this->cost;
        if ($retributionMargin >= $costEffectivenessAxis) {
            return 'ALTA';
        } else {
            return 'BAJA';
        }
    }

    public function getBcg($popularityAxis, $costEffectivenessAxis, $totalSales)
    {


        $popularity = $this->getPopularity($popularityAxis, $totalSales);
        $effectiveness = $this->getEffectiveness($costEffectivenessAxis, $totalSales);

        return self::QUADRANTS[$popularity . $effectiveness];
    }

    public function getIngredientsStandardRecipe()
    {
        return $this->hasMany(IngredientStandardRecipe::class, ['standard_recipe_id' => 'id']);
    }

    public function duplicate()
    {
        $newRecipe = new StandardRecipe();
        $newRecipe->attributes = $this->attributes;
        $newRecipe->title = $this->title;

        $splitText = explode(" ", $newRecipe->title);

        if (is_numeric(end($splitText))) {
            $iteration = intval(end($splitText)) + 1;
            array_pop($splitText);
            $newRecipe->title = implode(" ", $splitText);
        } else {
            $iteration = 1;
            $newRecipe->title .= " (Copia)";
        }

        while (StandardRecipe::find()->where(['title' => $newRecipe->title . " $iteration"])->exists()) {
            $iteration++;
        }

        $newRecipe->title .= " $iteration";

        $newRecipe->save();

        /// Copy ingredients
        $ingredients = (new Query())
            ->select(['ingredient_id', 'quantity', 'standard_recipe_id'])
            ->from("ingredient_standard_recipe")
            ->where(['standard_recipe_id' => $this->id])
            ->all();

        foreach ($ingredients as $ingredient) {
            $ingredient['standard_recipe_id'] = $newRecipe->id;
            Yii::$app->db->createCommand()
                ->insert('ingredient_standard_recipe', $ingredient)
                ->execute();
        }

        /// Copy sub recipes
        $subRecipes = (new Query())
            ->select(['sub_standard_recipe_id', 'quantity', 'standard_recipe_id'])
            ->from("standard_recipe_sub_standard_recipe")
            ->where(['standard_recipe_id' => $this->id])
            ->all();

        foreach ($subRecipes as $subRecipe) {
            $subRecipe['standard_recipe_id'] = $newRecipe->id;
            Yii::$app->db->createCommand()
                ->insert('standard_recipe_sub_standard_recipe', $subRecipe)
                ->execute();
        }


        // Copy main steps pictures
        $mainStepsPictures = (new Query())
            ->select(['standard_recipe_id', 'description'])
            ->from("main_steps_pictures")
            ->where(['standard_recipe_id' => $this->id])
            ->all();

        foreach ($mainStepsPictures as $mainStepsPicture) {
            $mainStepsPicture['standard_recipe_id'] = $newRecipe->id;
            Yii::$app->db->createCommand()
                ->insert('main_steps_pictures', $mainStepsPicture)
                ->execute();
        }


        return $newRecipe;
    }

}
