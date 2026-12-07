<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    public function log(
        string $action,
        ?Team $team = null,
        ?User $user = null,
        ?Model $subject = null,
        ?string $description = null,
        array $properties = [],
        ?string $category = null,
    ): AuditLog {
        $request = app()->bound('request')
            ? request()
            : null;

        return AuditLog::create([
            'user_id' => $user?->id ?? auth()->id(),
            'team_id' => $team?->id,
            'action' => $action,
            'category' => $category,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $this->sanitizeProperties($properties),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    private function sanitizeProperties(array $properties): array
    {
        $sensitiveFragments = [
            'password',
            'passwd',
            'token',
            'secret',
            'apikey',
            'authorization',
            'cookie',
            'credential',
            'privatekey',
            'signingkey',
        ];

        foreach ($properties as $key => $value) {
            $normalizedKey = strtolower(
                preg_replace('/[^a-z0-9]/i', '', (string) $key) ?? ''
            );

            $isSensitive = false;

            foreach ($sensitiveFragments as $fragment) {
                if (str_contains($normalizedKey, $fragment)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                unset($properties[$key]);

                continue;
            }

            if (is_array($value)) {
                $properties[$key] = $this->sanitizeProperties($value);
            }
        }

        return $properties;
    }
}
