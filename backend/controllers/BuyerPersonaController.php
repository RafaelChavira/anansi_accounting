<?php

namespace backend\controllers;

use backend\helpers\RedisKeys;
use common\models\BuyerPersona;
use common\models\StandardRecipe;
use common\models\TasteTrait;
use Yii;
use yii\db\Query;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Buyer persona: subsegmentos de mercado del negocio (lo ideal son de 3 a 5, pero no hay tope)
 * con lo que buscan (características / gustos). Las mismas características se usan para
 * clasificar las recetas, y de ahí sale el cruce "qué recetas atienden a cada perfil".
 */
class BuyerPersonaController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['actions' => ['index', 'view'], 'allow' => true, 'roles' => ['recipe_list']],
                    ['actions' => ['create'], 'allow' => true, 'roles' => ['recipe_create']],
                    ['actions' => ['update'], 'allow' => true, 'roles' => ['recipe_update']],
                    ['actions' => ['delete'], 'allow' => true, 'roles' => ['recipe_delete']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['delete' => ['POST']],
            ],
        ];
    }

    public function actionIndex()
    {
        $businessId = (int)RedisKeys::getBusiness()->id;
        $personas = BuyerPersona::find()
            ->where(['business_id' => $businessId])
            ->with('tasteTraits')
            ->orderBy('id ASC')
            ->all();

        return $this->render('index', ['personas' => $personas]);
    }

    /**
     * Cruce: recetas que comparten características con el buyer persona, y las características
     * que ninguna receta del negocio cubre todavía.
     */
    public function actionView($id)
    {
        $businessId = (int)RedisKeys::getBusiness()->id;
        $model = $this->findModel($id, $businessId);

        $traitIds = [];
        $traitNames = [];
        foreach ($model->tasteTraits as $t) {
            $traitIds[] = (int)$t->id;
            $traitNames[(int)$t->id] = $t->name;
        }

        $matches = [];
        $covered = [];
        if ($traitIds) {
            $rows = (new Query())
                ->select(['r.id', 'r.title', 'rt.taste_trait_id'])
                ->from(['r' => 'standard_recipe'])
                ->innerJoin(['rt' => 'standard_recipe_taste_trait'], 'rt.standard_recipe_id = r.id')
                ->where([
                    'r.business_id' => $businessId,
                    'r.type' => StandardRecipe::STANDARD_RECIPE_TYPE_MAIN,
                    'r.in_construction' => 0,
                    'rt.taste_trait_id' => $traitIds,
                ])
                ->all();
            foreach ($rows as $row) {
                $rid = (int)$row['id'];
                if (!isset($matches[$rid])) {
                    $matches[$rid] = ['id' => $rid, 'title' => $row['title'], 'traits' => []];
                }
                $matches[$rid]['traits'][] = $traitNames[(int)$row['taste_trait_id']];
                $covered[(int)$row['taste_trait_id']] = true;
            }
            usort($matches, function ($a, $b) {
                return count($b['traits']) <=> count($a['traits']) ?: strcmp($a['title'], $b['title']);
            });
        }

        $uncovered = [];
        foreach ($traitNames as $tid => $name) {
            if (empty($covered[$tid])) {
                $uncovered[] = $name;
            }
        }

        return $this->render('view', [
            'model' => $model,
            'matches' => $matches,
            'uncovered' => $uncovered,
        ]);
    }

    public function actionCreate()
    {
        $businessId = (int)RedisKeys::getBusiness()->id;
        $model = new BuyerPersona();

        if ($model->load(Yii::$app->request->post())) {
            $model->business_id = $businessId;
            if ($model->saveWithTraits()) {
                Yii::$app->session->setFlash('success', 'Buyer persona guardado.');
                return $this->redirect(['index']);
            }
        }

        return $this->render('create', $this->formData($model, $businessId));
    }

    public function actionUpdate($id)
    {
        $businessId = (int)RedisKeys::getBusiness()->id;
        $model = $this->findModel($id, $businessId);

        if (Yii::$app->request->isPost) {
            $model->load(Yii::$app->request->post());
            $model->business_id = $businessId;
            if ($model->saveWithTraits()) {
                Yii::$app->session->setFlash('success', 'Buyer persona actualizado.');
                return $this->redirect(['index']);
            }
        } else {
            $model->traitValues = $model->currentTraitValues();
        }

        return $this->render('update', $this->formData($model, $businessId));
    }

    public function actionDelete($id)
    {
        $businessId = (int)RedisKeys::getBusiness()->id;
        $this->findModel($id, $businessId)->delete();
        Yii::$app->session->setFlash('success', 'Buyer persona eliminado.');
        return $this->redirect(['index']);
    }

    /**
     * Solo buyer persona del negocio del usuario.
     */
    protected function findModel($id, $businessId)
    {
        $model = BuyerPersona::findOne(['id' => (int)$id, 'business_id' => $businessId]);
        if ($model === null) {
            throw new NotFoundHttpException('El buyer persona no existe.');
        }
        return $model;
    }

    protected function formData(BuyerPersona $model, $businessId)
    {
        return [
            'model' => $model,
            'traitOptions' => TasteTrait::selectOptions($businessId),
        ];
    }
}
