<?php
declare(strict_types=1);

namespace Orders\Model\Table;

use Cake\ORM\Table;

final class OrdersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('orders');
    }
}
