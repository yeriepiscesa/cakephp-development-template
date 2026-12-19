<?php
declare(strict_types=1);

namespace Inventory\Model\Table;

use Cake\ORM\Table;

final class StocksTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('stocks');
    }
}
