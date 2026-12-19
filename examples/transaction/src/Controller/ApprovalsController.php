<?php
declare(strict_types=1);

namespace Orders\Controller;

use Orders\Policy\OrdersTablePolicy;
use Orders\Service\ApprovalFacade;

final class ApprovalsController extends AppController
{
    public function approve(int $id, ApprovalFacade $approval, OrdersTablePolicy $policy): void
    {
        $this->getRequest()->allowMethod('post');
        if (!$approval->approve($id, $policy, $this->actor)) {
            $this->sendError(409, 'Stok tidak mencukupi.', ['code' => 'OUT_OF_STOCK']);

            return;
        }
        $this->sendJson(['orderId' => $id]);
    }
}
