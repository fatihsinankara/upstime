<?php

namespace Tests\Unit\Monitoring;

use App\Monitoring\Support\ExpectedStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ExpectedStatusTest extends TestCase
{
    /**
     * @return array<string, array{0: string|null, 1: int, 2: bool}>
     */
    public static function cases(): array
    {
        return [
            'single match' => ['200', 200, true],
            'single miss' => ['200', 201, false],
            'range inside' => ['200-299', 204, true],
            'range edge' => ['200-299', 299, true],
            'range outside' => ['200-299', 301, false],
            'reversed range' => ['299-200', 250, true],
            'list match' => ['200,301,302', 302, true],
            'list miss' => ['200,301,302', 404, false],
            'list with spaces' => [' 200 , 301 ', 301, true],
            'mixed list and range' => ['200-204,301', 301, true],
            'wildcard' => ['3xx', 308, true],
            'wildcard miss' => ['3xx', 200, false],
            'empty defaults to 2xx' => ['', 201, true],
            'null defaults to 2xx' => [null, 500, false],
            'garbage defaults to 2xx' => ['abc', 200, true],
        ];
    }

    #[DataProvider('cases')]
    public function test_it_matches_status_codes(?string $definition, int $code, bool $expected): void
    {
        $this->assertSame($expected, ExpectedStatus::parse($definition)->matches($code));
    }

    public function test_it_renders_the_definition(): void
    {
        $this->assertSame('200,301', (string) ExpectedStatus::parse('200,301'));
        $this->assertSame('200-299', (string) ExpectedStatus::parse(''));
    }
}
