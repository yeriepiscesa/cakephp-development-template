<?php
declare(strict_types=1);

use Cake\Routing\RouteBuilder;

return static function (RouteBuilder $routes): void {
    $cities = ['plugin' => 'Cities', 'controller' => 'Cities'];
    $routes->get('/cities', $cities + ['action' => 'index']);
    $routes->get('/cities/lookup', $cities + ['action' => 'lookup']);
    $routes->post('/cities', $cities + ['action' => 'add']);
    $routes->get('/cities/{id}', $cities + ['action' => 'view'])->setPass(['id'])->setPatterns(['id' => '\d+']);
    $routes->patch('/cities/{id}', $cities + ['action' => 'edit'])->setPass(['id'])->setPatterns(['id' => '\d+']);
    $routes->delete('/cities/{id}', $cities + ['action' => 'delete'])->setPass(['id'])->setPatterns(['id' => '\d+']);

    $routes->get('/orders/pending', ['plugin' => 'Orders', 'controller' => 'Orders', 'action' => 'pending']);
    $routes->get('/orders/report', ['plugin' => 'Orders', 'controller' => 'Reports', 'action' => 'summary']);
    $routes->post('/orders/{id}/approve', ['plugin' => 'Orders', 'controller' => 'Approvals', 'action' => 'approve'])
        ->setPass(['id'])->setPatterns(['id' => '[1-9][0-9]*']);
};
