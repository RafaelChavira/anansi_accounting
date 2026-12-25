<?php

namespace common\models;

use backend\traits\ProviderManagerTrait;
use Yii;
use common\behaviors\NumberFormatterBehavior;

/**
 * This is the model class for table "movement".
 *
 * @property int $id
 * @property string $type
 * @property string|null $provider
 * @property string|null $payment_type
 * @property string|null $invoice
 * @property float|null $quantity
 * @property string|null $um
 * @property float|null $amount
 * @property float|null $tax
 * @property float|null $retention
 * @property float|null $unit_price
 * @property float|null $total
 * @property string|null $observations
 * @property int|null $ingredient_id
 * @property int $business_id
 * @property int|null $consumption_center_id
 * @property string $created_at
 * @property string|null $requisition_number
 * @property string|null $required_date
 * @property string $status
 * @property int|null $requested_by_user_id
 * @property int|null $fulfilled_by_user_id
 * @property int|null $parent_requisition_id
 * @property bool $is_without_requisition
 * @property string|null $client_timezone
 *
 * @property Business $business
 * @property IngredientStock $ingredient
 * @property ConsumptionCenter $consumptionCenter
 * @property User $requestedByUser
 * @property User $fulfilledByUser
 * @property Movement $parentRequisition
 * @property RequisitionItem[] $requisitionItems
 */
class Movement extends \yii\db\ActiveRecord
{
    use ProviderManagerTrait;
    
    /**
     * Propiedad temporal para almacenar el item específico cuando se expande una requisición
     * @var RequisitionItem|null
     */
    public $_expandedItem;
    
    const TYPE_INPUT = 'input';
    const TYPE_OUTPUT = 'output';
    const TYPE_ORDER = 'order';
    const TYPE_REQUISITION = 'requisition'; // Requisición para salidas

    // Estados de tiempo de requisición
    const TIME_STATUS_ON_TIME = 'on_time';           // Dentro de días/horarios permitidos
    const TIME_STATUS_OUT_OF_TIME = 'out_of_time';   // Fuera de días/horarios, sin motivo especial
    const TIME_STATUS_EXTEMPORANEOUS = 'extemporaneous'; // Fuera de días/horarios CON motivo justificado

    // Niveles de urgencia para requisiciones
    const URGENCY_VERY_URGENT = 'very_urgent';
    const URGENCY_NORMAL = 'normal';
    const URGENCY_LOW = 'low';

    // Tipos de pago genéricos (para compatibilidad)
    const PAYMENT_TYPE_CARD = 'card';
    const PAYMENT_TYPE_BANK_TRANSFERENCE = 'bank_transference';
    const PAYMENT_TYPE_CASH = 'cash';
    const PAYMENT_TYPE_OTHER = 'other';
    
    // Métodos de pago específicos del proveedor
    const PAYMENT_METHOD_CASH = 'cash';
    const PAYMENT_METHOD_TRANSFER = 'transfer';
    const PAYMENT_METHOD_CHECK = 'check';
    const PAYMENT_METHOD_CREDIT_CARD = 'credit_card';
    const PAYMENT_METHOD_DEBIT_CARD = 'debit_card';
    const PAYMENT_METHOD_OTHER = 'other';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'numberFormatter' => [
                'class' => NumberFormatterBehavior::class,
                'priceFields' => ['amount', 'unit_price', 'total'],
                'numberFields' => ['quantity', 'tax', 'retention'],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'movement';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {        return [            
            [['type', 'business_id', 'created_at'], 'required'],
            // ingredient_id y quantity son requeridos excepto para requisiciones (que usan RequisitionItem)
            [['ingredient_id', 'quantity'], 'required', 'when' => function($model) {
                return $model->type !== self::TYPE_REQUISITION;
            }],
            // amount es requerido solo para movimientos de entrada y órdenes
            [['amount'], 'required', 'when' => function($model) {
                return $model->type === self::TYPE_INPUT || $model->type === self::TYPE_ORDER;
            }, 'whenClient' => "function (attribute, value) {
                var type = $('#movement-type').val();
                return type === 'input' || type === 'order';
            }"],
            // required_date es requerido para requisiciones
            [['required_date'], 'required', 'when' => function($model) {
                return $model->type === self::TYPE_REQUISITION;
            }],
            // consumption_center_id es requerido para requisiciones
            [['consumption_center_id'], 'required', 'when' => function($model) {
                return $model->type === self::TYPE_REQUISITION;
            }],
            // Validación de observaciones para salidas sin requisición
            [['observations'], 'required', 'when' => function($model) {
                if ($model->type === self::TYPE_OUTPUT && $model->is_without_requisition) {
                    $config = RequisitionConfig::getForBusiness($model->business_id);
                    return $config->require_observations_without_requisition;
                }
                return false;
            }, 'whenClient' => "function (attribute, value) {
                var type = $('#movement-type').val();
                var isWithoutRequisition = $('#movement-is_without_requisition').is(':checked');
                return type === 'output' && isWithoutRequisition;
            }", 'message' => 'Las observaciones son obligatorias para salidas sin requisición'],
            [['quantity'], 'number', 'min' => 0.001, 'message' => 'La cantidad debe ser un número mayor a 0'],
            [['amount'], 'number', 'min' => 0, 'message' => 'El precio de compra debe ser un número válido'],
            [['tax', 'retention'], 'number', 'min' => 0, 'message' => 'Este campo debe ser un número válido'],
            [['unit_price', 'total'], 'number', 'min' => 0, 'message' => 'Este campo debe ser un número válido'],
            [['ingredient_id', 'business_id', 'consumption_center_id', 'requested_by_user_id', 'fulfilled_by_user_id', 'parent_requisition_id'], 'integer'],
            [['created_at', 'required_date'], 'safe'],
            [['is_without_requisition'], 'boolean'],
            [['type', 'provider', 'payment_type', 'invoice', 'um', 'observations', 'status', 'client_timezone'], 'string', 'max' => 255],
            [['requisition_number'], 'string', 'max' => 50],
            [['urgency'], 'string', 'max' => 20],
            [['urgency'], 'in', 'range' => array_keys(self::getUrgencyLevels()), 'skipOnEmpty' => true],
            [['urgency'], 'default', 'value' => self::URGENCY_NORMAL],
            [['status'], 'in', 'range' => ['pending', 'partially_fulfilled', 'fulfilled', 'cancelled']],
            [['business_id'], 'exist', 'skipOnError' => true, 'targetClass' => Business::className(), 'targetAttribute' => ['business_id' => 'id']],
            [['ingredient_id'], 'exist', 'skipOnError' => true, 'targetClass' => IngredientStock::className(), 'targetAttribute' => ['ingredient_id' => 'id']],
            [['consumption_center_id'], 'exist', 'skipOnError' => true, 'targetClass' => ConsumptionCenter::className(), 'targetAttribute' => ['consumption_center_id' => 'id']],
            [['requested_by_user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['requested_by_user_id' => 'id']],
            [['fulfilled_by_user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['fulfilled_by_user_id' => 'id']],
            [['parent_requisition_id'], 'exist', 'skipOnError' => true, 'targetClass' => Movement::className(), 'targetAttribute' => ['parent_requisition_id' => 'id']],
            [['type'], 'in', 'range' => array_keys(self::getFormattedTypes())],
            [['payment_type'], 'in', 'range' => array_keys(self::getFormattedPaymentMethods()), 'skipOnEmpty' => true],
            [['provider'], 'validateProvider'],
            [['consumption_center_id'], 'validateConsumptionCenter'],
            [['required_date'], 'validateRequiredDate'],
            [['quantity'], 'validateStockAvailability'],
            
            // Campos de requisiciones extemporáneas
            [['is_extemporaneous'], 'boolean'],
            [['extemporaneous_reason'], 'string'],
            [['extemporaneous_reason'], 'required', 'when' => function($model) {
                if ($model->type === self::TYPE_REQUISITION && $model->is_extemporaneous) {
                    $business = Business::findOne($model->business_id);
                    return $business && $business->require_extemporaneous_reason;
                }
                return false;
            }, 'message' => 'Debe proporcionar un motivo para esta requisición extemporánea']
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'type' => Yii::t('app', 'Type'),
            'provider' => Yii::t('app', 'Provider'),
            'payment_type' => Yii::t('app', 'Payment Type'),
            'invoice' => Yii::t('app', 'Invoice'),
            'quantity' => Yii::t('app', 'Quantity'),
            'um' => Yii::t('app', 'Um'),
            'amount' => Yii::t('app', 'Precio de compra'),
            'tax' => Yii::t('app', 'Tax'),
            'retention' => Yii::t('app', 'Retention'),
            'unit_price' => Yii::t('app', 'Unit Price'),
            'total' => Yii::t('app', 'Total'),
            'observations' => Yii::t('app', 'Observations'),
            'ingredient_id' => Yii::t('app', 'Resource'),
            'business_id' => Yii::t('app', 'Business ID'),
            'consumption_center_id' => Yii::t('app', 'Centro de Consumo'),
            'created_at' => Yii::t('app', 'Created At'),
            'requisition_number' => Yii::t('app', 'Número de Requisición'),
            'required_date' => Yii::t('app', 'Fecha Requerida'),
            'status' => Yii::t('app', 'Estado'),
            'requested_by_user_id' => Yii::t('app', 'Solicitado por'),
            'fulfilled_by_user_id' => Yii::t('app', 'Surtido por'),
            'parent_requisition_id' => Yii::t('app', 'Requisición Padre'),
            'is_without_requisition' => Yii::t('app', 'Sin Requisición'),
            'client_timezone' => Yii::t('app', 'Zona Horaria'),
        ];
    }

    public function beforeValidate()
    {
        if (!parent::beforeValidate()) {
            return false;
        }

        return true;
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($insert && empty($this->created_at)) {
            $this->created_at = date('Y-m-d H:i:s');
        }

        // Generar número de requisición automáticamente
        if ($insert && $this->type === self::TYPE_REQUISITION && empty($this->requisition_number)) {
            $this->requisition_number = $this->generateRequisitionNumber();
        }
        
        // Establecer usuario solicitante para requisiciones
        if ($insert && $this->type === self::TYPE_REQUISITION && empty($this->requested_by_user_id)) {
            $this->requested_by_user_id = Yii::$app->user->id;
        }
        
        // Establecer estado inicial para requisiciones
        if ($insert && $this->type === self::TYPE_REQUISITION && empty($this->status)) {
            $this->status = 'pending';
        }
        
        // Capturar zona horaria del cliente si está disponible en la sesión/request
        if ($insert && empty($this->client_timezone)) {
            $this->client_timezone = Yii::$app->request->post('client_timezone', 'UTC');
        }

        // Calcular unit_price automáticamente si es entrada y hay cantidad y amount
        if ($this->type == self::TYPE_INPUT && $this->quantity > 0 && $this->amount > 0) {
            $this->unit_price = round($this->amount / $this->quantity, 4); // 4 decimales para precisión
        }

        // Para salidas, calcular el costo total basado en el precio por porción
        if ($this->type == self::TYPE_OUTPUT && $this->quantity > 0 && $this->ingredient_id) {
            $ingredient = $this->ingredient;
            
            // Obtener el último precio de stock_prices
            $lastStockPrice = $ingredient->getStockPrices()
                ->orderBy(['date' => SORT_DESC, 'id' => SORT_DESC])
                ->one();
            
            if ($lastStockPrice && $ingredient->portions_per_unit > 0) {
                $pricePerPortion = null;
                
                // Prioridad 1: adjusted_price ya ES el precio por porción de uso
                // Ej: $25/porción (calculado al registrar la entrada)
                if (!empty($lastStockPrice->adjusted_price)) {
                    $pricePerPortion = $lastStockPrice->adjusted_price;
                }
                // Prioridad 2: Si hay unit_price, dividirlo entre porciones
                elseif (!empty($lastStockPrice->unit_price)) {
                    $pricePerPortion = $lastStockPrice->unit_price / $ingredient->portions_per_unit;
                }
                // Prioridad 3: Calcular desde price (fallback)
                else {
                    $pricePerPortion = $lastStockPrice->price / $ingredient->portions_per_unit;
                }
                
                // Guardar el precio por porción en unit_price para referencia
                $this->unit_price = round($pricePerPortion, 4);
                // Calcular total: precio por porción * cantidad de salida
                $this->total = round($this->unit_price * $this->quantity, 2);
            }
        }

        // Establecer la unidad de medida según el tipo de movimiento
        // NOTA: Las requisiciones NO tienen ingredient_id directo, tienen items múltiples
        if ($this->ingredient_id) {
            if ($this->type == self::TYPE_OUTPUT || $this->type == self::TYPE_REQUISITION) {
                // Para salidas y requisiciones, usar la unidad de cocina (portion_um)
                $this->um = $this->ingredient->portion_um;
            } else {
                // Para entradas y órdenes, usar la unidad de compra (um)
                $this->um = $this->ingredient->um;
            }
        }

        return true;
    }

    public function afterSave($insert, $changedAttributes)
    {
        if ($insert) {
            if ($this->type == self::TYPE_INPUT) {
                $this->applyInput();
            } elseif ($this->type == self::TYPE_OUTPUT) {
                $this->applyOutput();
            }

            $lastBalance = Balance::find()
                ->where(['business_id' => $this->business_id])
                ->orderBy(['date' => SORT_DESC, 'id' => SORT_DESC])
                ->one();

            if (empty($lastBalance)) {
                $lastBalance = new Balance([
                    'business_id' => $this->business_id,
                    'date' => date('Y-m-d'),
                    'current_balance' => 0,
                    'created_by' => Yii::$app->user->id
                ]);
            }

            $lastBalance->expense = $this->total;
            $lastBalance->save();

            $nextBalance = new Balance([
                'business_id' => $this->business_id,
                'date' => date('Y-m-d'),
                'current_balance' => $lastBalance->current_balance - $lastBalance->expense,
                'created_by' => Yii::$app->user->id,
                'expense' => 0
            ]);
            $nextBalance->save();
        }
        elseif (!empty($changedAttributes)) {
            $this->syncStockOnUpdate($changedAttributes);
        }

//        $this->saveProvider();


        parent::afterSave($insert, $changedAttributes);
    }

    /**
     * Al EDITAR una entrada/salida, corrige las existencias (y el precio de la entrada)
     * con la diferencia contra los valores anteriores. Antes solo se ajustaba al crear.
     * @param array $old Valores anteriores de los atributos modificados
     */
    private function syncStockOnUpdate(array $old)
    {
        if (!in_array($this->type, [self::TYPE_INPUT, self::TYPE_OUTPUT], true)) {
            return;
        }
        if (!array_key_exists('quantity', $old) && !array_key_exists('ingredient_id', $old) && !array_key_exists('unit_price', $old)) {
            return;
        }

        $oldQty = (float)(array_key_exists('quantity', $old) ? $old['quantity'] : $this->quantity);
        $oldIngredientId = array_key_exists('ingredient_id', $old) ? $old['ingredient_id'] : $this->ingredient_id;
        $newQty = (float)$this->quantity;

        // Efecto sobre existencias: entrada suma (cantidad x porciones), salida resta
        $effect = function ($ingredient, $qty) {
            if (!$ingredient) {
                return 0.0;
            }
            return $this->type === self::TYPE_INPUT
                ? $qty * (float)($ingredient->portions_per_unit ?: 1)
                : -$qty;
        };

        $oldIngredient = $oldIngredientId ? IngredientStock::findOne($oldIngredientId) : null;
        if ((int)$oldIngredientId === (int)$this->ingredient_id) {
            if ($oldIngredient && abs($newQty - $oldQty) > 0.0000001) {
                $oldIngredient->quantity = (float)$oldIngredient->quantity + $effect($oldIngredient, $newQty) - $effect($oldIngredient, $oldQty);
                $oldIngredient->save(false);
            }
        } else {
            // Cambió el insumo: quitar el efecto del anterior y aplicarlo al nuevo
            if ($oldIngredient) {
                $oldIngredient->quantity = (float)$oldIngredient->quantity - $effect($oldIngredient, $oldQty);
                $oldIngredient->save(false);
            }
            $newIngredient = $this->ingredient_id ? IngredientStock::findOne($this->ingredient_id) : null;
            if ($newIngredient) {
                $newIngredient->quantity = (float)$newIngredient->quantity + $effect($newIngredient, $newQty);
                $newIngredient->save(false);
            }
        }

        // Valoración: corregir el precio histórico generado por la entrada original
        if ($this->type === self::TYPE_INPUT && array_key_exists('unit_price', $old) && $oldIngredient && (int)$oldIngredientId === (int)$this->ingredient_id) {
            $oldUnitPrice = (float)$old['unit_price'];
            $day = date('Y-m-d', strtotime($this->created_at));
            $prices = StockPrice::find()->where(['stock_id' => $oldIngredient->id, 'date' => $day])->orderBy(['id' => SORT_DESC])->all();
            foreach ($prices as $sp) {
                if (abs((float)$sp->unit_price - $oldUnitPrice) < 0.0001) {
                    $sp->price = $this->unit_price;
                    $sp->unit_price = $this->unit_price;
                    if ($oldIngredient->yield && $oldIngredient->yield > 0) {
                        $sp->unit_price_yield = $this->unit_price / ($oldIngredient->yield / 100);
                    }
                    if ($this->unit_price && $oldIngredient->portions_per_unit > 0) {
                        $sp->adjusted_price = round($this->unit_price / $oldIngredient->portions_per_unit, 4);
                    }
                    $sp->save(false);
                    break;
                }
            }
        }
    }

    /**
     * Quién puede editar una requisición: administradores/propietarios/gerentes o quien la creó
     * (el jefe del centro de consumo). El almacenista solo surte, no edita lo solicitado.
     */
    public function canEditRequisition()
    {
        if (Yii::$app->user->isGuest) {
            return false;
        }
        $user = Yii::$app->user;
        if ($user->can('manage_account') || $user->can('admin') || $user->can('administrator')) {
            return true;
        }
        return !empty($this->requested_by_user_id) && (int)$this->requested_by_user_id === (int)$user->id;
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
     * Gets query for [[Ingredient]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIngredient()
    {
        return $this->hasOne(IngredientStock::className(), ['id' => 'ingredient_id']);
    }

    /**
     * Gets query for [[ConsumptionCenter]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getConsumptionCenter()
    {
        return $this->hasOne(ConsumptionCenter::className(), ['id' => 'consumption_center_id']);
    }

    /**
     * Gets query for [[RequisitionItems]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRequisitionItems()
    {
        return $this->hasMany(RequisitionItem::className(), ['requisition_id' => 'id']);
    }

    /**
     * Gets query for [[RequestedByUser]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRequestedByUser()
    {
        return $this->hasOne(User::className(), ['id' => 'requested_by_user_id']);
    }

    /**
     * Gets query for [[FulfilledByUser]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFulfilledByUser()
    {
        return $this->hasOne(User::className(), ['id' => 'fulfilled_by_user_id']);
    }

    /**
     * Gets query for [[ParentRequisition]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getParentRequisition()
    {
        return $this->hasOne(Movement::className(), ['id' => 'parent_requisition_id']);
    }

    /**
     * Gets query for [[ChildOutputs]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getChildOutputs()
    {
        return $this->hasMany(Movement::className(), ['parent_requisition_id' => 'id']);
    }

    public static function getFormattedTypes()
    {
        return [
            self::TYPE_INPUT => Yii::t('app', "Input"),
            self::TYPE_OUTPUT => Yii::t('app', "Output"),
            self::TYPE_ORDER => Yii::t('app', "Order"),
            self::TYPE_REQUISITION => Yii::t('app', "Requisición"),
        ];
    }    public static function getFormattedPaymentTypes()
    {
        return [
            self::PAYMENT_TYPE_CARD => Yii::t('app', "Card"),
            self::PAYMENT_TYPE_BANK_TRANSFERENCE => Yii::t('app', "Bank Transfer"),
            self::PAYMENT_TYPE_CASH => Yii::t('app', "Cash"),
            self::PAYMENT_TYPE_OTHER => Yii::t('app', "Otro"),
        ];
    }

    /**
     * Obtiene los métodos de pago específicos que acepta el sistema
     */
    public static function getFormattedPaymentMethods()
    {
        return [
            self::PAYMENT_METHOD_CASH => Yii::t('app', 'Efectivo'),
            self::PAYMENT_METHOD_TRANSFER => Yii::t('app', 'Transferencia'),
            self::PAYMENT_METHOD_CHECK => Yii::t('app', 'Cheque'),
            self::PAYMENT_METHOD_CREDIT_CARD => Yii::t('app', 'Tarjeta Crédito'),
            self::PAYMENT_METHOD_DEBIT_CARD => Yii::t('app', 'Tarjeta Débito'),
            self::PAYMENT_METHOD_OTHER => Yii::t('app', 'Otro')
        ];
    }

    /**
     * Obtiene los niveles de urgencia disponibles para requisiciones
     */
    public static function getUrgencyLevels()
    {
        return [
            self::URGENCY_VERY_URGENT => Yii::t('app', 'Muy urgente'),
            self::URGENCY_NORMAL => Yii::t('app', 'Normal'),
            self::URGENCY_LOW => Yii::t('app', 'Poco urgente'),
        ];
    }

    public function getFormattedType()
    {
        return self::getFormattedTypes()[$this->type];
    }    public function getFormattedPaymentType()
    {
        if (empty($this->payment_type)) {
            return '';
        }
        
        // Primero intentar con los métodos específicos
        $specificMethods = self::getFormattedPaymentMethods();
        if (isset($specificMethods[$this->payment_type])) {
            return $specificMethods[$this->payment_type];
        }
        
        // Si no existe, intentar con los tipos genéricos (para compatibilidad)
        $genericTypes = self::getFormattedPaymentTypes();
        if (isset($genericTypes[$this->payment_type])) {
            return $genericTypes[$this->payment_type];
        }
        
        // Si no existe en ninguno, devolver el valor tal como está
        return $this->payment_type;
    }

    private function applyInput()
    {
        $ingredient = $this->ingredient;
        $ingredient->quantity += $this->quantity * $ingredient->portions_per_unit;
        $ingredient->save(false); // false = omitir validación, solo actualizar el campo
        $ingredient->addPrice($this);
        $menus = Menu::findAll(['business_id' => $this->business_id]);
        foreach ($menus as $menu) {
            $menu->updatePrices();
        }
    }

    private function applyOutput()
    {
        $ingredient = $this->ingredient;
        $ingredient->quantity -= $this->quantity;
        $ingredient->save(false); // false = omitir validación, solo actualizar el campo
    }

    /**
     * Validar que el proveedor existe en la base de datos
     * Busca por business_name (valor actual) o por name (compatibilidad hacia atrás)
     */
    public function validateProvider($attribute, $params)
    {
        if (empty($this->$attribute)) {
            return;
        }
        
        // Solo validar para tipos que requieren proveedor (input y order)
        if ($this->type === self::TYPE_OUTPUT) {
            return;
        }
        
        // Para importaciones, permitir cualquier valor de proveedor
        // Si no existe, el sistema lo manejará como null
        // No forzamos que exista en la base de datos
        return;
        
        // Código comentado - validación original que causaba problemas en importación
        /*
        // Buscar proveedor por business_name (valor actual) o name (compatibilidad)
        $provider = Provider::find()
            ->where(['business_id' => $this->business_id])
            ->andWhere([
                'or',
                ['business_name' => $this->$attribute],
                ['name' => $this->$attribute]
            ])
            ->one();
            
        if (!$provider) {
            $this->addError($attribute, 'El proveedor seleccionado no existe o no pertenece a este negocio.');
        }
        */
    }

    /**
     * Obtener el proveedor asociado a este movimiento
     * Busca por business_name (valor actual) o name (compatibilidad hacia atrás)
     */
    public function getProviderModel()
    {
        if (empty($this->provider) || $this->type === self::TYPE_OUTPUT) {
            return null;
        }
        
        return Provider::find()
            ->where(['business_id' => $this->business_id])
            ->andWhere([
                'or',
                ['business_name' => $this->provider],
                ['name' => $this->provider]
            ])
            ->one();
    }

    /**
     * Validar que el centro de consumo sea requerido para movimientos de salida y requisiciones
     */
    public function validateConsumptionCenter($attribute, $params)
    {
        // Validar para movimientos de salida y requisiciones
        if (($this->type === self::TYPE_OUTPUT || $this->type === self::TYPE_REQUISITION) && empty($this->$attribute)) {
            $this->addError($attribute, 'El centro de consumo es requerido para movimientos de salida y requisiciones.');
        }
    }
    
    /**
     * Validar que la fecha requerida no exceda el máximo de días a futuro configurado
     */
    public function validateRequiredDate($attribute, $params)
    {
        if ($this->type !== self::TYPE_REQUISITION || empty($this->$attribute)) {
            return;
        }
        
        $config = RequisitionConfig::getForBusiness($this->business_id);
        $validation = $config->validateFutureDate($this->$attribute, $this->client_timezone);
        
        if (!$validation['valid']) {
            $this->addError($attribute, $validation['message']);
        }
    }
    
    /**
     * Valida que haya suficiente stock disponible para movimientos de salida
     * NOTA: Validación deshabilitada - se permite inventario negativo
     */
    public function validateStockAvailability($attribute, $params)
    {
        // Validación deshabilitada - permitir salidas incluso con stock insuficiente
        // El sistema permite inventario negativo para mayor flexibilidad operativa
        return;
        
        /* CÓDIGO COMENTADO - Validación original que bloqueaba salidas
        // Solo validar para movimientos de salida
        if ($this->type !== self::TYPE_OUTPUT) {
            return;
        }
        
        // Si no hay ingrediente o cantidad, no validar (otras reglas lo manejan)
        if (empty($this->ingredient_id) || empty($this->quantity)) {
            return;
        }
        
        // No validar durante validación AJAX, el JavaScript ya maneja esto
        // Solo validar en el submit final del formulario
        if (Yii::$app->request->isAjax && Yii::$app->request->post('ajax') === 'movement-form') {
            return;
        }
        
        // Obtener el ingrediente
        $ingredient = IngredientStock::findOne($this->ingredient_id);
        
        if (!$ingredient) {
            $this->addError($attribute, 'El ingrediente seleccionado no existe.');
            return;
        }
        
        // Verificar si hay suficiente cantidad disponible
        $availableQuantity = $ingredient->quantity ?? 0;
        
        if ($this->quantity > $availableQuantity) {
            $this->addError($attribute, 
                "No hay suficiente stock disponible. Cantidad disponible: {$availableQuantity} {$ingredient->portion_um}, Cantidad solicitada: {$this->quantity} {$ingredient->portion_um}"
            );
        }
        */
    }
    
    /**
     * Verificar si hay stock suficiente para una requisición o salida
     */
    public function checkStockAvailability()
    {
        if ($this->type !== self::TYPE_REQUISITION && $this->type !== self::TYPE_OUTPUT) {
            return ['available' => true, 'availableQuantity' => 0];
        }
        
        $ingredient = $this->ingredient;
        $availableQuantity = $ingredient->quantity ?? 0;
        
        return [
            'available' => $availableQuantity >= $this->quantity,
            'availableQuantity' => $availableQuantity,
            'requestedQuantity' => $this->quantity,
            'insufficientQuantity' => max(0, $this->quantity - $availableQuantity)
        ];
    }
    
    /**
     * Generar número único de requisición
     * Formato: REQ-YYYY-MM-DD-XXX (XXX = secuencial del día)
     */
    public function generateRequisitionNumber()
    {
        $timezone = $this->client_timezone ?: 'UTC';
        $date = new \DateTime('now', new \DateTimeZone($timezone));
        $dateStr = $date->format('Y-m-d');
        
        // Contar requisiciones del día actual
        $count = self::find()
            ->where(['type' => self::TYPE_REQUISITION, 'business_id' => $this->business_id])
            ->andWhere(['like', 'requisition_number', "REQ-{$dateStr}-%", false])
            ->count();
        
        $sequential = str_pad($count + 1, 3, '0', STR_PAD_LEFT);
        
        return "REQ-{$dateStr}-{$sequential}";
    }
    
    /**
     * Estado de surtido de la fila del listado. En una requisición parcialmente surtida, los
     * insumos sin saldo pendiente cuentan como surtidos y solo los que faltan siguen parciales.
     *
     * @return string|null
     */
    public function getRowFulfillmentStatus()
    {
        if ($this->status === 'partially_fulfilled'
            && $this->_expandedItem !== null
            && $this->_expandedItem->getPendingQuantity() <= 0
        ) {
            return 'fulfilled';
        }
        return $this->status;
    }

    /**
     * IMPORTANTE: Las requisiciones a futuro NO descuentan inventario
     * Solo las salidas (OUTPUT) descuentan inventario
     */
    public function isInventoryAffecting()
    {
        // Solo las entradas y salidas afectan el inventario
        // Las requisiciones y órdenes NO afectan el inventario
        return in_array($this->type, [self::TYPE_INPUT, self::TYPE_OUTPUT]);
    }
    
    /**
     * Obtiene la etiqueta legible del estado de tiempo de requisición
     * @return string
     */
    public function getTimeStatusLabel()
    {
        if ($this->type !== self::TYPE_REQUISITION) {
            return '';
        }
        
        switch ($this->requisition_time_status) {
            case self::TIME_STATUS_ON_TIME:
                return '<span class="badge bg-success"><i class="bx bx-check-circle"></i> En tiempo</span>';
            case self::TIME_STATUS_OUT_OF_TIME:
                return '<span class="badge bg-warning"><i class="bx bx-time"></i> Fuera de tiempo</span>';
            case self::TIME_STATUS_EXTEMPORANEOUS:
                return '<span class="badge bg-info"><i class="bx bx-bell"></i> Extemporánea</span>';
            default:
                return '<span class="badge bg-secondary">Sin clasificar</span>';
        }
    }
    
    /**
     * Obtiene el texto simple del estado de tiempo
     * @return string
     */
    public function getTimeStatusText()
    {
        if ($this->type !== self::TYPE_REQUISITION) {
            return '';
        }
        
        switch ($this->requisition_time_status) {
            case self::TIME_STATUS_ON_TIME:
                return 'En tiempo';
            case self::TIME_STATUS_OUT_OF_TIME:
                return 'Fuera de tiempo';
            case self::TIME_STATUS_EXTEMPORANEOUS:
                return 'Extemporánea';
            default:
                return 'Sin clasificar';
        }
    }


}
