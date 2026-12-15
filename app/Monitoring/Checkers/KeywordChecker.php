<?php

namespace App\Monitoring\Checkers;

use App\Enums\KeywordMode;
use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\Support\Messages;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;

/** HTTP check that also asserts the body contains (or not) a keyword, case-insensitively. */
class KeywordChecker extends HttpChecker
{
    protected function evaluate(Monitor $monitor, Response $response, int $responseTimeMs): CheckResult
    {
        $result = parent::evaluate($monitor, $response, $responseTimeMs);

        if (! $result->isSuccessful() || blank($monitor->keyword)) {
            return $result;
        }

        $keyword = (string) $monitor->keyword;
        $found = Str::contains($response->body(), $keyword, ignoreCase: true);
        $mode = $monitor->keyword_mode ?? KeywordMode::Contains;

        return match (true) {
            $mode === KeywordMode::Contains && $found => $result->withStatus($result->status, Messages::get('keyword.found', ['keyword' => $keyword])),
            $mode === KeywordMode::Contains => $result->withStatus(MonitorStatus::Down, Messages::get('keyword.missing', ['keyword' => $keyword])),
            $found => $result->withStatus(MonitorStatus::Down, Messages::get('keyword.forbidden', ['keyword' => $keyword])),
            default => $result->withStatus($result->status, Messages::get('keyword.absent', ['keyword' => $keyword])),
        };
    }
}
