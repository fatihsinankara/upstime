<?php

namespace App\Http\Controllers\Status;

use App\Http\Controllers\Controller;
use App\Services\StatusPage\StatusPageQuery;
use Illuminate\Http\Response;

/** Flat shields.io-like SVG badge: "<name> | up 99.98%". */
class BadgeController extends Controller
{
    private const COLORS = [
        'up' => '#16a34a',
        'degraded' => '#d97706',
        'down' => '#dc2626',
        'maintenance' => '#2563eb',
        'muted' => '#64748b',
    ];

    public function __invoke(string $monitor, StatusPageQuery $query): Response
    {
        $monitor = $query->findPublicMonitor($monitor) ?? abort(404);

        $status = $monitor->publicStatus();
        $uptime = $query->uptime($monitor);

        $label = $monitor->name;
        $value = trim($status->value.' '.($uptime === null ? '' : $this->percent($uptime)));

        return response($this->svg($label, $value, self::COLORS[$status->color()]), 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=60, s-maxage=60',
        ]);
    }

    private function percent(float $uptime): string
    {
        $uptime = floor($uptime * 100) / 100;

        return ($uptime >= 100 ? '100' : number_format($uptime, 2, '.', '')).'%';
    }

    private function svg(string $label, string $value, string $color): string
    {
        $lw = $this->textWidth($label) + 12;
        $vw = $this->textWidth($value) + 12;
        $w = $lw + $vw;
        $e = fn (string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $lx = $lw / 2;
        $vx = $lw + $vw / 2;

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$w}" height="20" role="img" aria-label="{$e($label)}: {$e($value)}">
<title>{$e($label)}: {$e($value)}</title>
<clipPath id="r"><rect width="{$w}" height="20" rx="3" fill="#fff"/></clipPath>
<g clip-path="url(#r)"><rect width="{$lw}" height="20" fill="#555"/><rect x="{$lw}" width="{$vw}" height="20" fill="{$color}"/></g>
<g fill="#fff" text-anchor="middle" font-family="Verdana,Geneva,DejaVu Sans,sans-serif" font-size="11">
<text x="{$lx}" y="14">{$e($label)}</text><text x="{$vx}" y="14">{$e($value)}</text>
</g>
</svg>
SVG;
    }

    /** Rough Verdana 11px width estimate. */
    private function textWidth(string $text): int
    {
        $width = 0.0;
        foreach (mb_str_split($text) as $char) {
            $width += match (true) {
                str_contains('iIl.,:;|!\'', $char) => 3.5,
                str_contains('fjrt() ', $char) => 4.5,
                str_contains('mwMW%', $char) => 10.5,
                ctype_upper($char) => 8,
                default => 7,
            };
        }

        return (int) ceil($width);
    }
}
