<?php
declare(strict_types=1);

namespace Orders\Domain\Enum;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
}
