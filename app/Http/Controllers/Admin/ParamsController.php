<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\ParameterService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParamsController extends Controller
{
    public function export(Request $request, ParameterService $parameters): StreamedResponse
    {
        AuditLog::record('export', 'Export de la configuration des paramètres (JSON)', [
            'module' => 'system_params',
            'category' => 'parametres',
            'properties' => ['count' => count($parameters->export())],
        ]);

        return response()->streamDownload(function () use ($parameters) {
            echo json_encode($parameters->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, 'params-export-'.now()->format('Ymd-His').'.json', [
            'Content-Type' => 'application/json',
        ]);
    }
}
