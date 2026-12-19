<?php
declare(strict_types=1);

namespace Orders\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Query\SelectQuery;
use Orders\Model\Table\OrdersTable;

final class OrdersTablePolicy
{
    public function canReport(IdentityInterface $user, OrdersTable $orders): bool
    {
        return is_int($user['tenant_id'] ?? null) && $user['tenant_id'] > 0
            && ($user['orders_read'] ?? false) === true;
    }

    public function canApprove(IdentityInterface $user, OrdersTable $orders): bool
    {
        return $this->canReport($user, $orders) && ($user['orders_approve'] ?? false) === true;
    }

    public function scopeVisible(IdentityInterface $user, SelectQuery $query): SelectQuery
    {
        return $query->where(['tenant_id' => $user['tenant_id']]);
    }
}
