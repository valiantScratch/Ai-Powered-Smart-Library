<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Writes a row to the generic audit_logs table. Called from model
 * Observers (app/Observers/) rather than scattered through controllers,
 * so "who did what" logging can't be accidentally skipped when a new
 * code path is added.
 */
class AuditLogger
{
    public function log(string $action, ?Model $subject = null, ?string $description = null): AuditLog
    {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'ip_address' => Request::ip(),
        ]);
    }
}
