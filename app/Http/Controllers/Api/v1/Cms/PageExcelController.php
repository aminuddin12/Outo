<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\ImportPublicPagesRequest;
use App\Http\Responses\ApiResponse;
use App\Support\Export\PublicPagesExport;
use App\Support\Import\PublicPagesImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PageExcelController extends Controller
{
    public function export(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        return Excel::download(new PublicPagesExport, 'public-pages.xlsx');
    }

    public function import(ImportPublicPagesRequest $request): JsonResponse
    {
        $file = $request->file('file');
        assert($file instanceof UploadedFile);

        Excel::import(new PublicPagesImport, $file);

        return ApiResponse::success(null, 'Public pages imported successfully.');
    }
}
