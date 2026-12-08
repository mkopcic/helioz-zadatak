<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Actions\LogActivityAction;
use Spatie\Activitylog\Models\Activity;

/**
 * Stores every activity (spatie/laravel-activitylog) and mirrors it to the application log (laravel.log).
 *
 * Registered as `activitylog.actions.log_activity`, so every change of a model that uses
 * `LogsActivity` passes through here, whether it came from the API or from the console.
 */
class ActivityLogService extends LogActivityAction
{
    protected function save(Model $activity): void
    {
        if (! $activity instanceof Activity) {
            parent::save($activity);

            return;
        }

        $activity->properties = ($activity->properties ?? new Collection)->put('source', $this->source());

        parent::save($activity);

        Log::info("Activity: {$activity->description}", [
            'log' => $activity->log_name,
            'event' => $activity->event,
            'subject' => class_basename((string) $activity->subject_type).'#'.$activity->subject_id,
            'changes' => $activity->attribute_changes?->all() ?? [],
            'properties' => $activity->properties->all(),
        ]);
    }

    /**
     * Where the change came from: an HTTP request (API or web) or the console (seeder, tinker, …).
     *
     * @return array{type: string, method?: string, path?: string, ip?: string|null}
     */
    private function source(): array
    {
        $request = request();

        if ($request->route() === null) {
            return ['type' => 'console'];
        }

        return [
            'type' => $request->is('api/*') ? 'api' : 'web',
            'method' => $request->method(),
            'path' => $request->path(),
            'ip' => $request->ip(),
        ];
    }
}
