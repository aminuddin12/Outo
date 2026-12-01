<?php

namespace App\Http\Controllers\Api\v1\Analitics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Analitics\ExportAnaliticsReportRequest;
use App\Services\Analitics\AnaliticsExportService;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AnaliticsExportController extends Controller
{
    public function __construct(
        private readonly AnaliticsExportService $exportService,
    ) {}

    public function cmsExcel(ExportAnaliticsReportRequest $request): BinaryFileResponse
    {
        return $this->exportService->exportCmsExcel($request->validated());
    }

    public function cmsPdf(ExportAnaliticsReportRequest $request): Response
    {
        return $this->exportService->exportCmsPdf($request->validated());
    }

    public function systemExcel(ExportAnaliticsReportRequest $request): BinaryFileResponse
    {
        return $this->exportService->exportSystemExcel($request->validated());
    }

    public function systemPdf(ExportAnaliticsReportRequest $request): Response
    {
        return $this->exportService->exportSystemPdf($request->validated());
    }

    public function trackingExcel(ExportAnaliticsReportRequest $request): BinaryFileResponse
    {
        return $this->exportService->exportTrackingExcel($request->validated());
    }

    public function trackingPdf(ExportAnaliticsReportRequest $request): Response
    {
        return $this->exportService->exportTrackingPdf($request->validated());
    }
}
