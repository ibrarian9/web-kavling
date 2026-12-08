<?php

namespace App\Support;

use Illuminate\Http\Request;

class VerificationToken
{
    public static function make(string $scope, string|int $identifier): string
    {
        return substr(
            hash_hmac('sha256', "{$scope}:{$identifier}", (string) config('app.key')),
            0,
            16
        );
    }

    public static function cashflowIdentifier(?string $viewMode, mixed $projectId, mixed $unitId, ?string $month): string
    {
        return implode('|', [
            'vm=' . ($viewMode ?: 'global'),
            'p=' . ($projectId !== null && $projectId !== '' ? (string) $projectId : ''),
            'u=' . ($unitId !== null && $unitId !== '' ? (string) $unitId : ''),
            'm=' . ($month !== null && $month !== '' ? (string) $month : ''),
        ]);
    }

    public static function verifyOrAbort(Request $request, string $scope, string|int $identifier): void
    {
        $provided = (string) $request->query('t', '');
        $expected = self::make($scope, $identifier);

        if ($provided === '' || !hash_equals($expected, $provided)) {
            abort(404, 'Kode verifikasi dokumen tidak valid.');
        }
    }
}

