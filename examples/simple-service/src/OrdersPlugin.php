<?php
declare(strict_types=1);

namespace Orders;

use Cake\Core\BasePlugin;
use Cake\Core\ContainerInterface;
use Cake\Event\EventManagerInterface;
use Inventory\Service\InventoryFacade;
use Orders\Model\Table\OrdersTable;
use Orders\Policy\OrdersTablePolicy;
use Orders\Service\ApprovalFacade;
use Orders\Service\OrderFacade;

final class OrdersPlugin extends BasePlugin
{
    public function services(ContainerInterface $container): void
    {
        $container->add(OrdersTablePolicy::class);
        $container->add(OrderFacade::class)->addArgument(OrdersTable::class);
        $container->add(ApprovalFacade::class)
            ->addArgument(OrdersTable::class)
            ->addArgument(InventoryFacade::class)
            ->addArgument(EventManagerInterface::class);
    }
}
