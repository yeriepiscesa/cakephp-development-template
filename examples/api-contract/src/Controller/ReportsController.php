<?php
declare(strict_types=1);

namespace Orders\Controller;

use Cake\Controller\Attribute\Enum\RequestToDtoSource;
use Cake\Controller\Attribute\RequestToDto;
use Orders\Domain\Dto\Request\ReportQuery;
use Orders\Domain\Dto\Response\OrderReport;
use Orders\Policy\OrdersTablePolicy;
use Orders\Service\OrderFacade;

final class ReportsController extends AppController
{
    public function summary(
        #[RequestToDto(source: RequestToDtoSource::Query)] ReportQuery $query,
        OrderFacade $orders,
        OrdersTablePolicy $policy,
    ): void {
        $this->getRequest()->allowMethod('get');
        if ($query->status === null) {
            $orders->authorizeReport($this->actor);
            $this->sendError(422, 'Status wajib diisi dengan nilai yang dikenal.', ['code' => 'INVALID_STATUS']);

            return;
        }

        $count = $orders->countByStatus($query->status, $policy, $this->actor);
        $this->sendJson(['data' => new OrderReport($query->status, $count)]);
    }
}
