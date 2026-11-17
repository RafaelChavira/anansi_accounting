<?php

use common\models\BuyerPersona;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $personas common\models\BuyerPersona[] */

$this->title = 'Buyer persona';
$this->params['breadcrumbs'][] = $this->title;

$count = count($personas);
$canCreate = Yii::$app->user->can('recipe_create');
$canUpdate = Yii::$app->user->can('recipe_update');
$canDelete = Yii::$app->user->can('recipe_delete');
?>
<div class="buyer-persona-index">

    <?php if (Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success"><?= Html::encode(Yii::$app->session->getFlash('success')) ?></div>
    <?php endif; ?>

    <div class="alert alert-info">
        <i class="bx bx-info-circle"></i>
        Define a tus <strong>buyer persona</strong> (subsegmentos de mercado): los tipos de cliente que tiene tu
        restaurante. Lo ideal es definir de <strong><?= BuyerPersona::RECOMMENDED_MIN ?> a <?= BuyerPersona::RECOMMENDED_MAX ?></strong>
        (es una recomendación, no un límite). Después, en cada receta puedes marcar sus características
        (<em>Clasificación sensorial / emocional</em>) y así saber qué recetas atienden a cada perfil cuando cambies la carta.
        <?php if ($count > 0 && $count < BuyerPersona::RECOMMENDED_MIN): ?>
            <br><strong>Llevas <?= $count ?>; te recomendamos llegar al menos a <?= BuyerPersona::RECOMMENDED_MIN ?>.</strong>
        <?php elseif ($count > BuyerPersona::RECOMMENDED_MAX): ?>
            <br><strong>Llevas <?= $count ?>; más de <?= BuyerPersona::RECOMMENDED_MAX ?> suele ser difícil de atender bien.</strong>
        <?php endif; ?>
    </div>

    <?php if ($canCreate): ?>
        <p><a class="btn btn-primary" href="<?= Url::to(['create']) ?>"><i class="bx bx-plus"></i> Nuevo buyer persona</a></p>
    <?php endif; ?>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th style="width:18%">Buyer persona<br><small class="text-muted fw-normal">¿Cómo los llaman?</small></th>
                    <th>Descripción<br><small class="text-muted fw-normal">¿Cómo son?</small></th>
                    <th style="width:22%">Emociones / gustos<br><small class="text-muted fw-normal">¿Qué buscan?</small></th>
                    <th style="width:18%">Observaciones</th>
                    <th style="width:110px"></th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$personas): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Aún no has definido ningún buyer persona.</td></tr>
                <?php endif; ?>
                <?php foreach ($personas as $p): ?>
                    <tr>
                        <td><strong><?= Html::a(Html::encode($p->name), ['view', 'id' => $p->id]) ?></strong></td>
                        <td><?= nl2br(Html::encode((string)$p->description)) ?></td>
                        <td>
                            <?php foreach ($p->tasteTraits as $t): ?>
                                <span class="badge bg-label-primary me-1 mb-1"><?= Html::encode($t->name) ?></span>
                            <?php endforeach; ?>
                        </td>
                        <td><?= nl2br(Html::encode((string)$p->observations)) ?></td>
                        <td class="text-end">
                            <?= Html::a('<i class="bx bx-show"></i>', ['view', 'id' => $p->id], ['title' => 'Ver recetas que lo atienden', 'class' => 'me-2']) ?>
                            <?php if ($canUpdate): ?>
                                <?= Html::a('<i class="bx bx-edit"></i>', ['update', 'id' => $p->id], ['title' => 'Editar', 'class' => 'text-warning me-2']) ?>
                            <?php endif; ?>
                            <?php if ($canDelete): ?>
                                <?= Html::a('<i class="bx bx-trash"></i>', ['delete', 'id' => $p->id], [
                                    'title' => 'Eliminar',
                                    'class' => 'text-danger',
                                    'data-method' => 'post',
                                    'data-confirm' => '¿Eliminar este buyer persona?',
                                ]) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
