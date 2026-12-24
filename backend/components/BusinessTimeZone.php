<?php

namespace backend\components;

use Yii;

/**
 * Aplica la zona horaria del negocio del usuario a cada petición.
 *
 * El servidor corre en UTC; sin esto date(), new \DateTime() y el formatter registran y muestran
 * las fechas en UTC (6 horas adelante de la hora de México).
 */
class BusinessTimeZone
{
    const DEFAULT_TIME_ZONE = 'America/Mexico_City';

    /**
     * Manejador de yii\base\Application::EVENT_BEFORE_REQUEST
     */
    public static function apply()
    {
        $identity = Yii::$app->user->identity;
        $business = $identity !== null ? $identity->business : null;
        $timeZone = self::resolve($business !== null ? $business->timezone : null);

        Yii::$app->setTimeZone($timeZone);
        Yii::$app->formatter->timeZone = $timeZone;
        // Las fechas de la BD se guardan en la hora local del negocio
        Yii::$app->formatter->defaultTimeZone = $timeZone;
    }

    /**
     * @param string|null $timeZone
     * @return string la zona indicada si es válida, o la zona por defecto
     */
    public static function resolve($timeZone)
    {
        return in_array($timeZone, timezone_identifiers_list(\DateTimeZone::ALL_WITH_BC), true)
            ? $timeZone
            : self::DEFAULT_TIME_ZONE;
    }
}
