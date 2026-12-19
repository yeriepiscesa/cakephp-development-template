<?php
declare(strict_types=1);

namespace Orders\Domain\Dto\Request;

use Orders\Domain\Enum\OrderStatus;

final readonly class ReportQuery
{
    private function __construct(public ?OrderStatus $status)
    {
    }

    public static function createFromArray(array $data): self
    {
        $value = $data['status'] ?? null;

        return new self(is_string($value) ? OrderStatus::tryFrom($value) : null);
    }
}
