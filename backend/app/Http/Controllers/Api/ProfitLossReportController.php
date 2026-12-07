<?php

namespace App\Http\Controllers\Api;

use App\Exports\ProfitLossExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProfitLossReportRequest;
use App\Services\ProfitLossService;
use Illuminate\Http\JsonResponse;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfitLossReportController extends Controller
{
    public function __construct(
        private readonly ProfitLossService $profitLossService
    ) {}

    public function index(ProfitLossReportRequest $request): JsonResponse
    {
        $report = $this->profitLossService->generate(
            $request->validated('start'),
            $request->validated('end'),
            $request->user()->id
        );

        return response()->json([
            'data' => $report,
        ]);
    }

    public function export(ProfitLossReportRequest $request): BinaryFileResponse
    {
        $report = $this->profitLossService->generate(
            $request->validated('start'),
            $request->validated('end'),
            $request->user()->id
        );

        $filename = "profit-loss-{$report['period']['start']}-to-{$report['period']['end']}.xlsx";

        return Excel::download(new ProfitLossExport($report), $filename);
    }
}
