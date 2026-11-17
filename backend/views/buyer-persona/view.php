<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model common\models\BuyerPersona */
/* @var $matches array  [['id','title','traits'=>[]]] */
/* @var $uncovered string[] */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Buyer persona', 'url' => ['index']];
$this->params['breadcrumbs'][] = Html::encode($model->name);
?>
<div class="buyer-persona-view">

    <div class="card mb-3">
        <div class="card-body">
            <?php if ($model->description): ?>
                <p><?= nl2br(Html::encode($model->description)) ?></p>
            <?php endif; ?>
            <p class="mb-1"><strong>Busca:</strong>
                <?php foreach ($model->tasteTraits as $t): ?>
                    <span class="badge bg-label-primary me-1"><?= Html::encode($t->name) ?></span>
                <?php endforeach; ?>
                <?php if (!$model->tasteTraits): ?><span class="text-muted">No tiene emociones / gustos definidos.</span><?php endif; ?>
            </p>
            <?php if ($model->observations): ?>
                <p class="mb-0 mt-2"><strong>Observaciones:</strong> <?= nl2br(Html::encode($model->observations)) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($uncovered): ?>
        <div class="alert alert-warning">
            <i class="bx bx-error"></i>
            Ninguna receta cubre todavía:
            <?php foreach ($uncovered as $name): ?>
                <span class="badge bg-label-warning me-1"><?= Html::encode($name) ?></span>
            <?php endforeach; ?>
            Considera agregar o ajustar recetas en la próxima carta.
        </div>
    <?php endif; ?>

    <div class="card">
        <h5 class="card-header">Recetas que atienden a este perfil</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr><th>Receta</th><th>Coincide en</th><th class="text-center" style="width:120px">Coincidencias</th></tr>
                </thead>
                <tbody>
                <?php if (!$matches): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">
                        Ninguna receta está clasificada con estas características. Clasifícalas desde la receta
                        (sección <em>Clasificación sensorial / emocional</em>).
                    </td></tr>
                <?php endif; ?>
                <?php foreach ($matches as $m): ?>
                    <tr>
                        <td><?= Html::a(Html::encode($m['title']), ['/standard-recipe/view', 'id' => $m['id']]) ?></td>
                        <td>
                            <?php foreach ($m['traits'] as $name): ?>
                                <span class="badge bg-label-success me-1"><?= Html::encode($name) ?></span>
                            <?php endforeach; ?>
                        </td>
                        <td class="text-center"><?= count($m['traits']) ?> de <?= count($model->tasteTraits) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <p class="mt-3"><a class="btn btn-outline-secondary" href="<?= Url::to(['index']) ?>">Volver</a></p>
</div>
