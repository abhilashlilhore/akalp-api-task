<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\TopProductsReportRequest;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function topProducts(TopProductsReportRequest $request): JsonResponse
    {
        $data = $this->reportService->getTopSellingProducts(
            $request->validated('from'),
            $request->validated('to')
        );

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }
}
