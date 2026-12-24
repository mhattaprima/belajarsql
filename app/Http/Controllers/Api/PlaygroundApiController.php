<?php

namespace App\Http\Controllers\Api;

use App\Contracts\SandboxExecutorInterface;
use App\Contracts\SqlGuardInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\RunSqlRequest;
use Illuminate\Http\JsonResponse;

class PlaygroundApiController extends Controller
{
    public function __construct(
        private readonly SqlGuardInterface $guard,
        private readonly SandboxExecutorInterface $executor,
    ) {}

    public function run(RunSqlRequest $request): JsonResponse
    {
        $guardResult = $this->guard->inspect($request->string('sql')->toString(), 'read');

        if (! $guardResult->valid || $guardResult->normalizedSql === null) {
            return response()->json([
                'ok' => false,
                'error_type' => 'guard',
                'message' => $guardResult->errorMessage ?? 'Query tidak lolos pemeriksaan keamanan.',
            ], 422);
        }

        $execution = $this->executor->executeRead($guardResult->normalizedSql);

        return response()->json(
            $execution->toPlaygroundArray(),
            $execution->ok ? 200 : 422,
        );
    }
}
