<?php
declare(strict_types=1);

namespace Inventory\Policy;

use Authorization\IdentityInterface;
use Inventory\Model\Table\StocksTable;

final class StocksTablePolicy
{
    public function canReserve(IdentityInterface $user, StocksTable $stocks): bool
    {
        return is_int($user['tenant_id'] ?? null) && $user['tenant_id'] > 0
            && ($user['stock_reserve'] ?? false) === true;
    }
}
