<?php

namespace App\Services\Analitics;

use App\Support\Export\AnaliticsCmsReportsExport;
use App\Support\Export\AnaliticsSystemReportsExport;
use App\Support\Export\AnaliticsTrackingRecordsExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AnaliticsExportService
{
    public function __construct(
        private readonly AnaliticsQueryService $queryService,
    ) {}

    public function exportCmsExcel(array $filters): BinaryFileResponse
    {
        $payload = $this->queryService->buildCmsReportsPayload($filters);
        $scope = (string) ($filters['scope'] ?? 'all_reports');
        $rows = $scope === 'pages_summary'
            ? $payload['pagesReports']
            : $payload['allReports'];

        $filename = 'cms-reports-'.$scope.'-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new AnaliticsCmsReportsExport($rows, $scope), $filename);
    }

    public function exportCmsPdf(array $filters): Response
    {
        $payload = $this->queryService->buildCmsReportsPayload($filters);
        $scope = (string) ($filters['scope'] ?? 'all_reports');
        $rows = $scope === 'pages_summary'
            ? $payload['pagesReports']
            : array_slice($payload['allReports'], 0, 200);

        $pdf = Pdf::loadView('exports.analitics-cms-reports', [
            'scope' => $scope,
            'kpis' => $payload['kpis'],
            'rows' => $rows,
            'filters' => $filters,
            'generatedAt' => now()->toDateTimeString(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('cms-reports-'.$scope.'-'.now()->format('Ymd-His').'.pdf');
    }

    public function exportSystemExcel(array $filters): BinaryFileResponse
    {
        $payload = $this->queryService->buildSystemReportsPayload($filters);
        $category = (string) ($filters['category'] ?? 'logs');
        $rows = match ($category) {
            'security' => $payload['securityLogs'],
            'user_actions' => $payload['userActionsLogs'],
            default => $payload['logs'],
        };

        $filename = 'system-reports-'.$category.'-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new AnaliticsSystemReportsExport($rows, $category), $filename);
    }

    public function exportSystemPdf(array $filters): Response
    {
        $payload = $this->queryService->buildSystemReportsPayload($filters);
        $category = (string) ($filters['category'] ?? 'logs');
        $rows = match ($category) {
            'security' => array_slice($payload['securityLogs'], 0, 200),
            'user_actions' => array_slice($payload['userActionsLogs'], 0, 200),
            default => array_slice($payload['logs'], 0, 200),
        };

        $pdf = Pdf::loadView('exports.analitics-system-reports', [
            'category' => $category,
            'kpis' => $payload['kpis'],
            'rows' => $rows,
            'userDirectory' => $payload['userDirectory'],
            'filters' => $filters,
            'generatedAt' => now()->toDateTimeString(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('system-reports-'.$category.'-'.now()->format('Ymd-His').'.pdf');
    }

    public function exportTrackingExcel(array $filters): BinaryFileResponse
    {
        $payload = $this->queryService->buildTrackingRecordsPayload($filters);
        $scope = (string) ($filters['scope'] ?? 'timeline');
        $rows = match ($scope) {
            'countries' => $payload['countryBreakdown'],
            'os' => $payload['osBreakdown'],
            'visit_time' => $payload['timeBreakdown'],
            'map_clusters' => $payload['mapPoints'],
            default => $payload['records'],
        };

        $filename = 'tracking-records-'.$scope.'-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new AnaliticsTrackingRecordsExport($rows, $scope), $filename);
    }

    public function exportTrackingPdf(array $filters): Response
    {
        $payload = $this->queryService->buildTrackingRecordsPayload($filters);
        $scope = (string) ($filters['scope'] ?? 'timeline');
        $rows = match ($scope) {
            'countries' => $payload['countryBreakdown'],
            'os' => $payload['osBreakdown'],
            'visit_time' => $payload['timeBreakdown'],
            'map_clusters' => $payload['mapPoints'],
            default => array_slice($payload['records'], 0, 200),
        };

        $pdf = Pdf::loadView('exports.analitics-tracking-records', [
            'scope' => $scope,
            'kpis' => $payload['kpis'],
            'rows' => $rows,
            'filters' => $filters,
            'generatedAt' => now()->toDateTimeString(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('tracking-records-'.$scope.'-'.now()->format('Ymd-His').'.pdf');
    }
}
