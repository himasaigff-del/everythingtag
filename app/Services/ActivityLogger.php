<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /**
     * Create an activity log row.
     *
     * @param  string  $action
     * @param  \Illuminate\Database\Eloquent\Model|null  $model
     * @param  array|null  $changes
     * @param  string|null $meta
     * @return \App\Models\ActivityLog
     */
    public static function log(string $action, $model = null, array $changes = null, string $meta = null)
    {
        $user = Auth::user();

        return ActivityLog::create([
            'user_id'    => $user ? $user->id : null,
            'action'     => $action,
            'model_type' => $model ? get_class($model) : null,
            'model_id'   => $model ? $model->getKey() : null,
            'changes'    => $changes,
            'ip_address' => Request::ip(),
            'user_agent' => Request::header('User-Agent'),
            'meta'       => $meta,
        ]);
    }
}
