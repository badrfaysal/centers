<?php

namespace App\Traits;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

trait LogsActivity
{
    public static bool $activityLoggingPaused = false;

    /**
     * Run a callback without emitting generic model audit rows (used when a semantic audit log like 'refund' or 'payment' is written explicitly).
     */
    public static function withoutActivityLogging(callable $callback)
    {
        $prev = static::$activityLoggingPaused;
        static::$activityLoggingPaused = true;
        try {
            return $callback();
        } finally {
            static::$activityLoggingPaused = $prev;
        }
    }

    public static function bootLogsActivity(): void
    {
        static::created(function ($model) {
            if (static::$activityLoggingPaused) {
                return;
            }
            $attrs = $model->filterCleanAuditAttributes($model->getAttributes());
            $model->logActivity('created', null, $attrs);
        });

        static::updated(function ($model) {
            if (static::$activityLoggingPaused || !$model->isDirty()) {
                return;
            }

            $dirty = $model->getDirty();
            $ignored = $model->getIgnoredAuditColumns();

            $oldDiff = [];
            $newDiff = [];

            foreach ($dirty as $key => $newVal) {
                if (in_array($key, $ignored, true)) {
                    continue;
                }

                $rawOld = $model->getRawOriginal($key);
                $normOld = static::normalizeAuditValue($key, $rawOld);
                $normNew = static::normalizeAuditValue($key, $newVal);

                // Ignore false-positive timezone/format diffs (e.g. Carbon ISO UTC vs Y-m-d)
                if ($normOld === $normNew || ((string) $normOld === (string) $normNew)) {
                    continue;
                }

                $oldDiff[$key] = $normOld;
                $newDiff[$key] = $normNew;
            }

            // Do not create noisy rows when nothing meaningful changed
            if (empty($newDiff)) {
                return;
            }

            // Preserve lightweight identity labels for readable summaries without polluting diffs
            foreach (['name', 'child_name', 'child_id', 'invoice_number', 'statement', 'specialist_name', 'session_date', 'start_time'] as $idKey) {
                if (isset($model->{$idKey}) && !array_key_exists($idKey, $newDiff)) {
                    $normId = static::normalizeAuditValue($idKey, $model->{$idKey});
                    $oldDiff[$idKey] = $normId;
                    $newDiff[$idKey] = $normId;
                }
            }

            $model->logActivity('updated', $oldDiff, $newDiff);
        });

        static::deleted(function ($model) {
            if (static::$activityLoggingPaused) {
                return;
            }
            $attrs = $model->filterCleanAuditAttributes($model->getAttributes());
            $model->logActivity('deleted', $attrs, null);
        });
    }

    protected function getIgnoredAuditColumns(): array
    {
        return [
            'id',
            'created_at',
            'updated_at',
            'deleted_at',
            'password',
            'remember_token',
            'email_verified_at',
            'invoice_consumed',
        ];
    }

    protected function filterCleanAuditAttributes(array $attributes): array
    {
        $ignored = $this->getIgnoredAuditColumns();
        $clean = [];
        foreach ($attributes as $k => $v) {
            if (in_array($k, $ignored, true)) {
                continue;
            }
            $clean[$k] = static::normalizeAuditValue($k, $v);
        }
        return $clean;
    }

    protected static function normalizeAuditValue(string $key, $value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            $tz = config('app.timezone', 'Africa/Cairo');
            $c = Carbon::instance($value)->timezone($tz);
            return str_ends_with($key, '_date') ? $c->format('Y-m-d') : $c->format('Y-m-d H:i');
        }

        if (is_string($value) && str_ends_with($key, '_date')) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}T/', $value)) {
                try {
                    return Carbon::parse($value)->timezone(config('app.timezone', 'Africa/Cairo'))->format('Y-m-d');
                } catch (\Throwable $e) {
                    return substr($value, 0, 10);
                }
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
                return substr($value, 0, 10);
            }
        }

        return $value;
    }

    protected function logActivity(string $action, $oldValues = null, $newValues = null): void
    {
        if (app()->runningInConsole() && !app()->runningUnitTests()) {
            return;
        }

        AuditLog::create([
            'user_id'    => Auth::id(),
            'action'     => $action,
            'model_type' => get_class($this),
            'model_id'   => $this->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
