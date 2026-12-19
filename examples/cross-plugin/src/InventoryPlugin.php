<?php
declare(strict_types=1);

namespace Inventory;

use Cake\Core\BasePlugin;
use Cake\Core\ContainerInterface;
use Inventory\Model\Table\StocksTable;
use Inventory\Service\InventoryFacade;

final class InventoryPlugin extends BasePlugin
{
    public function services(ContainerInterface $container): void
    {
        $container->add(InventoryFacade::class)->addArgument(StocksTable::class);
    }
}
