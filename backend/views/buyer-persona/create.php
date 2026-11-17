<?php

/* @var $this yii\web\View */
/* @var $model common\models\BuyerPersona */
/* @var $traitOptions array */

$this->title = 'Nuevo buyer persona';
$this->params['breadcrumbs'][] = ['label' => 'Buyer persona', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="buyer-persona-create">
    <?= $this->render('_form', ['model' => $model, 'traitOptions' => $traitOptions]) ?>
</div>
