<?php
declare(strict_types=1);

namespace Orders\Service;

use Authorization\Exception\ForbiddenException;
use Authorization\IdentityInterface;
use Orders\Domain\Enum\OrderStatus;
use Orders\Model\Table\OrdersTable;
use Orders\Policy\OrdersTablePolicy;

final readonly class OrderFacade
{
    public function __construct(private OrdersTable $orders)
    {
    }

    public function countByStatus(
        OrderStatus $status,
        OrdersTablePolicy $policy,
        IdentityInterface $user,
    ): int {
        $this->authorizeReport($user);

        return $policy->scopeVisible($user, $this->orders->find())
            ->where(['status' => $status->value])->count();
    }

    public function authorizeReport(IdentityInterface $user): void
    {
        if (!$user->can('report', $this->orders)) {
            throw new ForbiddenException(message: 'Laporan tidak diizinkan.');
        }
    }
}
