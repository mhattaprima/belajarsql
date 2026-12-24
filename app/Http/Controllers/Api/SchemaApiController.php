<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Sql\SchemaInspectorService;
use Illuminate\Http\JsonResponse;

class SchemaApiController extends Controller
{
    public function __construct(
        private readonly SchemaInspectorService $schemaInspector,
    ) {}

    public function __invoke(): JsonResponse
    {
        return response()->json([
            'tables' => $this->schemaInspector->inspect(),
        ]);
    }
}
