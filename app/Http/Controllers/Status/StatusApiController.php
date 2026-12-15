<?php

namespace App\Http\Controllers\Status;

use App\Http\Controllers\Controller;
use App\Services\StatusPage\StatusPageQuery;
use Illuminate\Http\JsonResponse;

class StatusApiController extends Controller
{
    public function __invoke(StatusPageQuery $query): JsonResponse
    {
        return response()
            ->json($query->overview()->toApi())
            ->header('Cache-Control', 'public, max-age=30')
            ->header('Access-Control-Allow-Origin', '*');
    }
}
