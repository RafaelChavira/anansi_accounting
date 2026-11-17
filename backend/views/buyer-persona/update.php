<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\BuyerPersona */
/* @var $traitOptions array */

$this->title = 'Editar: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Buyer persona', 'url' => ['index']];
$this->params['breadcrumbs'][] = Html::encode($model->name);
?>
<div class="buyer-persona-update">
    <?= $this->render('_form', ['model' => $model, 'traitOptions' => $traitOptions]) ?>
</div>
