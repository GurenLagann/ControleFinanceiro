<?php

namespace App\Traits;

use App\Models\AuditLog;

trait Auditable
{
    /**
     * Valores anteriores à atualização, guardados fora dos atributos do model.
     * Antes eram atribuídos via $model->auditOldValues, o que passava pelo
     * __set do Eloquent, virava atributo e era persistido (aninhando a cada edição).
     */
    private static ?\WeakMap $auditOldValuesMap = null;

    protected static function bootAuditable()
    {
        self::$auditOldValuesMap ??= new \WeakMap();

        // Log ao criar
        static::created(function ($model) {
            AuditLog::logCreate($model);
        });

        // Log ao atualizar
        static::updating(function ($model) {
            // Guardar valores antigos antes da atualização
            $original = $model->getOriginal();
            unset($original['auditOldValues']);
            self::$auditOldValuesMap[$model] = $original;
        });

        static::updated(function ($model) {
            $oldValues = self::$auditOldValuesMap[$model] ?? [];
            unset(self::$auditOldValuesMap[$model]);
            AuditLog::logUpdate($model, $oldValues);
        });

        // Log ao deletar
        static::deleted(function ($model) {
            AuditLog::logDelete($model);
        });
    }
}
