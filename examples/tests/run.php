<?php
declare(strict_types=1);

use Authorization\Exception\ForbiddenException as PolicyDenied;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\Event\EventManager;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Exception\UnauthorizedException;
use Cake\Log\Log;
use Crud\Error\Exception\ValidationException;
use Inventory\Service\InventoryFacade;
use Orders\Domain\Enum\OrderStatus;

require __DIR__ . '/bootstrap.php';

$passed = 0;
function check(bool $ok, string $label): void
{
    global $passed;
    if (!$ok) {
        throw new RuntimeException("Gagal: $label");
    }
    $passed++;
    echo "OK  $label\n";
}

function rejects(string $type, int $status, callable $call, string $label): void
{
    try {
        $call();
    } catch (Throwable $error) {
        if (!$error instanceof $type || $error->getCode() !== $status) {
            throw $error;
        }
        check(true, $label);

        return;
    }
    throw new RuntimeException("Tidak ada exception: $label");
}

function scalarValue(string $sql): mixed
{
    global $db;

    return $db->execute($sql)->fetch('num')[0];
}

// 1. CRUD. Bandung dan Banjar cocok dengan Ban, tetapi hanya satu boleh terlihat.
[$status, $page] = dispatch('GET', '/cities?q=Ban', actor());
check($status === 200 && $page['data'] === [['id' => 1, 'name' => 'Bandung']]
    && $page['pagination']['total_count'] === 1, 'search dan total mengikuti scope');
[, $lookup] = dispatch('GET', '/cities/lookup?q=Ban', actor());
check($lookup['data'] === [1 => 'Bandung'], 'lookup hanya mengembalikan id dan nama dalam tenant');
rejects(BadRequestException::class, 400, fn() => dispatch('GET', '/cities/lookup?value_field=tenant_id', actor()),
    'lookup menolak perubahan kolom');
rejects(UnauthorizedException::class, 401, fn() => dispatch('GET', '/cities', null), 'tanpa identity');
rejects(ForbiddenException::class, 403, fn() => dispatch('GET', '/cities', actor(['cities_read' => false])),
    'izin baca ditolak');
rejects(ForbiddenException::class, 403, fn() => dispatch('DELETE', '/cities/1', actor(['cities_write' => false])),
    'izin tulis ditolak');
foreach (['GET', 'PATCH', 'DELETE'] as $method) {
    rejects(NotFoundException::class, 404, fn() => dispatch($method, '/cities/2', actor(), ['name' => 'Test']),
        "$method lintas tenant ditolak");
}
check(scalarValue('SELECT name FROM cities WHERE id = 2') === 'Banjar', 'kota tenant kedua tetap utuh');
rejects(ValidationException::class, 422, fn() => dispatch('POST', '/cities', actor(), ['name' => '']),
    'validasi nama kota');
[$status, $body] = dispatch('POST', '/cities', actor(), ['name' => 'Cimahi', 'tenant_id' => 2, 'id' => 9]);
$id = $body['data']['id'];
check($status === 201 && $id === 4 && scalarValue('SELECT tenant_id FROM cities WHERE id = 4') === 1,
    'add mengabaikan id dan tenant dari input');
dispatch('PATCH', "/cities/$id", actor(), ['name' => 'Cirebon', 'tenant_id' => 2]);
[, $city] = dispatch('GET', "/cities/$id", actor());
check($city['data'] === ['id' => 4, 'name' => 'Cirebon'], 'edit dan view tanpa field internal');
dispatch('DELETE', "/cities/$id", actor());
check(scalarValue('SELECT COUNT(*) FROM cities WHERE id = 4') === 0, 'delete');

// 2. Action injection, facade dan policy.
check(dispatch('GET', '/orders/pending', actor())[1]['count'] === 2, 'jumlah pending tenant pertama');
check(dispatch('GET', '/orders/pending', actor(['tenant_id' => 2]))[1]['count'] === 1, 'ganti identity');
rejects(PolicyDenied::class, 403, fn() => dispatch('GET', '/orders/pending', actor(['orders_read' => false])),
    'policy laporan');

// 3. Atribut RequestToDto di-resolve oleh ControllerFactory.
$spec = json_decode(file_get_contents(__DIR__ . '/../api-contract/openapi.json'), true, flags: JSON_THROW_ON_ERROR);
check(array_column(OrderStatus::cases(), 'value') === $spec['components']['schemas']['OrderStatus']['enum'],
    'enum dan OpenAPI sama');
[$code, $summary] = dispatch('GET', '/orders/report?status=pending', actor(), ['status' => 'approved']);
check($code === 200 && $summary === ['status' => 'success', 'data' => ['status' => 'pending', 'count' => 2]],
    'query menjadi DTO dan body diabaikan');
foreach (['', '?status=unknown', '?status[]=pending'] as $query) {
    [$code, $error] = dispatch('GET', '/orders/report' . $query, actor());
    check($code === 422 && $error['code'] === 'INVALID_STATUS', "input tidak sah /orders/report$query");
}

rejects(PolicyDenied::class, 403, fn() => dispatch('GET', '/orders/report', actor(['orders_read' => false])),
    'izin laporan diperiksa juga saat query invalid');

// 4. Izin Orders tidak memberikan izin Inventory.
$inventory = services()->get(InventoryFacade::class);
$restricted = actor(['stock_reserve' => false]);
rejects(PolicyDenied::class, 403, fn() => $inventory->reserveOne('A', $restricted),
    'panggilan langsung tetap memeriksa policy Inventory');
check(!$inventory->reserveOne('B', actor()), 'stok kosong tidak menjadi negatif');

// 5. Rollback, transisi atomik, retry dan event setelah commit.
$events = [];
EventManager::instance()->on('Orders.Approved', static function (EventInterface $event) use (&$events, $db): void {
    $events[] = [$event->getData('orderId'), $event->getData('tenantId'), $db->inTransaction()];
});
rejects(RecordNotFoundException::class, 404, fn() => dispatch('POST', '/orders/2/approve', actor()),
    'pesanan tenant lain tidak bisa diubah');
rejects(PolicyDenied::class, 403, fn() => dispatch('POST', '/orders/1/approve', $restricted),
    'penolakan Inventory membatalkan persetujuan');
check(scalarValue('SELECT status FROM orders WHERE id = 1') === 'pending', 'rollback saat exception');
[$code, $error] = dispatch('POST', '/orders/3/approve', actor());
check($code === 409 && $error['code'] === 'OUT_OF_STOCK'
    && scalarValue('SELECT status FROM orders WHERE id = 3') === 'pending' && $events === [],
    'rollback saat false tanpa event');
$first = dispatch('POST', '/orders/1/approve', actor());
$retry = dispatch('POST', '/orders/1/approve', actor());
check($first === [200, ['status' => 'success', 'orderId' => 1]] && $retry === $first,
    'retry menghasilkan respons yang sama');
check(scalarValue("SELECT available FROM stocks WHERE tenant_id = 1 AND sku = 'A'") === 0
    && scalarValue("SELECT available FROM stocks WHERE tenant_id = 2 AND sku = 'A'") === 5,
    'reservasi hanya untuk tenant pemilik');
check($events === [[1, 1, false]], 'satu event setelah transaksi selesai');
check(dispatch('GET', '/orders/report?status=approved', actor())[1]['data']['count'] === 1,
    'laporan mencerminkan hasil commit');

Log::setConfig('test', ['className' => 'Array']);
EventManager::instance()->on('Orders.Approved', static function (): void {
    throw new RuntimeException('Simulasi kegagalan notifikasi.');
});
$afterCommit = dispatch('POST', '/orders/2/approve', actor(['tenant_id' => 2]));
check($afterCommit[0] === 200 && scalarValue('SELECT status FROM orders WHERE id = 2') === 'approved'
    && count(Log::engine('test')->read()) === 1, 'listener gagal setelah commit, hasil tetap tersimpan dan tercatat');

echo "\n$passed pemeriksaan lulus.\n";
