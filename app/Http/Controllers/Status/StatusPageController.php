<?php

namespace App\Http\Controllers\Status;

use App\Http\Controllers\Controller;
use App\Services\StatusPage\StatusPageQuery;
use Illuminate\View\View;

class StatusPageController extends Controller
{
    public function __invoke(StatusPageQuery $query): View
    {
        return view('status.index', [
            'overview' => $query->overview(),
            'refreshSeconds' => (int) config('upstime.status_page.refresh_seconds', 60),
        ]);
    }
}
