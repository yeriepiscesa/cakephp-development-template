<?php
declare(strict_types=1);

namespace Orders\Service;

use Authorization\Exception\ForbiddenException;
use Authorization\IdentityInterface;
use Cake\Event\Event;
use Cake\Event\EventManagerInterface;
use Cake\Log\Log;
use Inventory\Service\InventoryFacade;
use LogicException;
use Orders\Domain\Enum\OrderStatus;
use Orders\Model\Table\OrdersTable;
use Orders\Policy\OrdersTablePolicy;
use Throwable;

final readonly class ApprovalFacade
{
    public function __construct(
        private OrdersTable $orders,
        private InventoryFacade $inventory,
        private EventManagerInterface $events,
    ) {
    }

    // true berarti sudah approved, termasuk retry. false berarti stok tidak cukup.
    public function approve(int $id, OrdersTablePolicy $policy, IdentityInterface $user): bool
    {
        if (!$user->can('approve', $this->orders)) {
            throw new ForbiddenException(message: 'Persetujuan tidak diizinkan.');
        }
        $connection = $this->orders->getConnection();
        if ($connection->inTransaction()) {
            throw new LogicException('Approval harus mengendalikan transaksi terluar.');
        }

        $changed = $connection->transactional(function () use ($id, $policy, $user): bool|null {
            $updated = $this->orders->updateAll(
                ['status' => OrderStatus::Approved->value],
                ['id' => $id, 'tenant_id' => $user['tenant_id'], 'status' => OrderStatus::Pending->value],
            );
            $order = $policy->scopeVisible($user, $this->orders->find())
                ->select(['sku', 'status'])->where(['id' => $id])->firstOrFail();
            if ($updated === 0) {
                // Sudah berhasil sebelumnya. Jangan ulangi reservasi atau event.
                if ($order->status === OrderStatus::Approved->value) {
                    return null;
                }

                throw new LogicException('Status pesanan di luar kontrak.');
            }

            // CakePHP melakukan rollback bila callback mengembalikan false atau melempar exception.
            return $this->inventory->reserveOne($order->sku, $user);
        });

        if ($changed === true) {
            try {
                $this->events->dispatch(new Event('Orders.Approved', $this, [
                    'orderId' => $id, 'tenantId' => $user['tenant_id'],
                ]));
            } catch (Throwable $error) {
                // Notifikasi best-effort. Perubahan data sudah di-commit.
                Log::error(sprintf('Orders.Approved gagal untuk order %d (%s)', $id, $error::class));
            }
        }

        return $changed !== false;
    }
}
