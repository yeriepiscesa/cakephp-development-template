<?php
declare(strict_types=1);

namespace Inventory\Service;

use Authorization\Exception\ForbiddenException;
use Authorization\IdentityInterface;
use Inventory\Model\Table\StocksTable;

final readonly class InventoryFacade
{
    public function __construct(private StocksTable $stocks)
    {
    }

    // Satu pesanan pada contoh ini selalu membutuhkan satu unit.
    public function reserveOne(string $sku, IdentityInterface $user): bool
    {
        if (!$user->can('reserve', $this->stocks)) {
            throw new ForbiddenException(message: 'Reservasi stok tidak diizinkan.');
        }

        $update = $this->stocks->updateQuery();
        $affected = $update->set(['available' => $update->expr('available - 1')])
            ->where(['tenant_id' => $user['tenant_id'], 'sku' => $sku, 'available >' => 0])
            ->execute()->rowCount();

        return $affected === 1;
    }
}
