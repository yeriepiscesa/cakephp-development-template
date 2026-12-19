<?php
declare(strict_types=1);

namespace Orders\Domain\Dto\Response;

use JsonSerializable;
use Orders\Domain\Enum\OrderStatus;

final readonly class OrderReport implements JsonSerializable
{
    public function __construct(public OrderStatus $status, public int $count)
    {
    }

    public function jsonSerialize(): array
    {
        return ['status' => $this->status->value, 'count' => $this->count];
    }
}
