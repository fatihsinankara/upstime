<?php

namespace App\Monitoring\Support;

/**
 * Parses an expected HTTP status definition such as "200", "200-299",
 * "200,301,302", "2xx" or any comma separated mix of those.
 * An empty definition means any 2xx response.
 */
final class ExpectedStatus
{
    /**
     * @param  list<array{0: int, 1: int}>  $ranges
     */
    private function __construct(
        private readonly string $definition,
        private readonly array $ranges,
    ) {}

    public static function parse(?string $definition): self
    {
        $ranges = [];

        foreach (explode(',', (string) $definition) as $part) {
            $part = strtolower(trim($part));

            if (preg_match('/^([1-5])xx$/', $part, $m)) {
                $ranges[] = [(int) $m[1] * 100, (int) $m[1] * 100 + 99];
            } elseif (preg_match('/^(\d{3})\s*-\s*(\d{3})$/', $part, $m)) {
                $ranges[] = [min((int) $m[1], (int) $m[2]), max((int) $m[1], (int) $m[2])];
            } elseif (preg_match('/^\d{3}$/', $part)) {
                $ranges[] = [(int) $part, (int) $part];
            }
        }

        if ($ranges === []) {
            return new self('200-299', [[200, 299]]);
        }

        return new self(trim((string) $definition), $ranges);
    }

    public function matches(int $statusCode): bool
    {
        foreach ($this->ranges as [$min, $max]) {
            if ($statusCode >= $min && $statusCode <= $max) {
                return true;
            }
        }

        return false;
    }

    public function __toString(): string
    {
        return $this->definition;
    }
}
