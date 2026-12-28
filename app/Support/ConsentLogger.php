<?php

namespace App\Support;

use App\Models\ConsentLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ConsentLogger
{
    public static function record(
        string $institutionId,
        ?int $guardianId,
        ?int $studentId,
        string $action,
        string $scope = 'minor_controls',
        array $details = [],
        ?Request $request = null,
    ): void {
        if (! Schema::hasTable('consent_logs')) {
            return;
        }

        ConsentLog::create([
            'institution_id' => $institutionId ?: 'demo-school',
            'guardian_id' => $guardianId,
            'student_id' => $studentId,
            'action' => $action,
            'scope' => $scope,
            'details' => $details,
            'ip_address' => $request?->ip(),
            'created_at' => now(),
        ]);
    }
}
