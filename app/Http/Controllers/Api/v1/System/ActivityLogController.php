<?php

namespace App\Http\Controllers\Api\v1\System;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\System\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ActivityLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('system.activity') || $request->user()?->hasRole('admin'), 403);

        $activities = QueryBuilder::for(ActivityLog::class)
            ->allowedFilters(
                AllowedFilter::exact('log_name'),
                AllowedFilter::exact('event'),
                AllowedFilter::exact('causer_id'),
                AllowedFilter::partial('description'),
            )
            ->allowedSorts('id', 'created_at')
            ->defaultSort('-id')
            ->paginate($request->integer('per_page', 20));

        return ActivityLogResource::collection($activities);
    }
}
