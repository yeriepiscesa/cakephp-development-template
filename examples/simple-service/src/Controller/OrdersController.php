<?php
declare(strict_types=1);

namespace Orders\Controller;

use Orders\Domain\Enum\OrderStatus;
use Orders\Policy\OrdersTablePolicy;
use Orders\Service\OrderFacade;

final class OrdersController extends AppController
{
    public function pending(OrderFacade $orders, OrdersTablePolicy $policy): void
    {
        $this->getRequest()->allowMethod('get');
        $this->sendJson(['count' => $orders->countByStatus(OrderStatus::Pending, $policy, $this->actor)]);
    }
}
