<?php

use kartik\select2\Select2;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model common\models\BuyerPersona */
/* @var $traitOptions array */
?>
<div class="buyer-persona-form">
    <?php $form = ActiveForm::begin(['id' => 'form-buyer-persona']); ?>

    <div class="card">
        <div class="card-body">
            <div class="mb-3">
                <?= $form->field($model, 'name')->textInput(['maxlength' => true, 'placeholder' => 'Ej. Bajo presupuesto'])
                    ->hint('¿Cómo los llaman? El nombre que le pones a este tipo de cliente.') ?>
            </div>
            <div class="mb-3">
                <?= $form->field($model, 'description')->textarea(['rows' => 4])
                    ->hint('¿Cómo son? Qué les gusta, cuánto gastan, qué valoran.') ?>
            </div>
            <div class="mb-3">
                <?= $form->field($model, 'traitValues')->widget(Select2::class, [
                    'data' => $traitOptions,
                    'options' => [
                        'placeholder' => 'Elige lo que buscan o escribe uno nuevo...',
                        'multiple' => true,
                    ],
                    'pluginOptions' => [
                        'allowClear' => true,
                        'tags' => true,
                        'tokenSeparators' => [','],
                    ],
                ])->hint('¿Qué buscan? Son las mismas características con las que clasificas tus recetas. Si no existe, escríbela y se agrega.') ?>
            </div>
            <div class="mb-3">
                <?= $form->field($model, 'observations')->textarea(['rows' => 3]) ?>
            </div>
        </div>
        <div class="card-footer">
            <?= Html::submitButton('Guardar', ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>
