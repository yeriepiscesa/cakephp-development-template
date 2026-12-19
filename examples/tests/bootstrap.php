<?php
declare(strict_types=1);

use Authorization\AuthorizationService;
use Authorization\IdentityDecorator;
use Authorization\Middleware\AuthorizationMiddleware;
use Authorization\Policy\OrmResolver;
use Cake\Cache\Cache;
use Cake\Controller\ControllerFactory;
use Cake\Core\BasePlugin;
use Cake\Core\Configure;
use Cake\Core\Container;
use Cake\Core\Plugin;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\ConnectionManager;
use Cake\Event\EventManager;
use Cake\Event\EventManagerInterface;
use Cake\Http\ServerRequest;
use Cake\ORM\Locator\TableContainer;
use Cake\Routing\Router;
use Inventory\InventoryPlugin;
use Orders\OrdersPlugin;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/vendor/cakephp/cakephp/config/bootstrap.php';

Configure::write('App.namespace', 'App');
Configure::write('App.encoding', 'UTF-8');
Configure::write('App.fullBaseUrl', 'https://example.test');
Configure::write('App.paths.templates', []);
Configure::write('App.paths.locales', []);
Configure::write('debug', true);
Cache::setConfig('_cake_translations_', ['className' => 'Array']);
$plugins = Plugin::getCollection();
$plugins->add(new BasePlugin(['name' => 'Cities', 'path' => dirname(__DIR__) . '/basic-crud/']));
$plugins->add(new OrdersPlugin(['path' => dirname(__DIR__) . '/simple-service/']));
$plugins->add(new InventoryPlugin(['path' => dirname(__DIR__) . '/cross-plugin/']));

function services(): Container
{
    $container = new Container();
    $container->delegate(new TableContainer());
    $container->addShared(EventManagerInterface::class, EventManager::instance());
    foreach (Plugin::getCollection() as $plugin) {
        $plugin->services($container);
    }

    return $container;
}

(require dirname(__DIR__) . '/routes.php')(Router::createRouteBuilder('/'));

ConnectionManager::setConfig('default', [
    'className' => Connection::class,
    'driver' => Sqlite::class,
    'database' => ':memory:',
]);
$db = ConnectionManager::get('default');
$db->execute('CREATE TABLE cities (id INTEGER PRIMARY KEY, tenant_id INTEGER NOT NULL, name VARCHAR(120) NOT NULL)');
$db->execute("INSERT INTO cities VALUES (1, 1, 'Bandung'), (2, 2, 'Banjar'), (3, 1, 'Garut')");
$db->execute('CREATE TABLE orders (id INTEGER PRIMARY KEY, tenant_id INTEGER NOT NULL, status TEXT NOT NULL, sku TEXT NOT NULL)');
$db->execute("INSERT INTO orders VALUES (1, 1, 'pending', 'A'), (2, 2, 'pending', 'A'), (3, 1, 'pending', 'B')");

$db->execute('CREATE TABLE stocks (tenant_id INTEGER NOT NULL, sku TEXT NOT NULL, available INTEGER NOT NULL CHECK(available >= 0), PRIMARY KEY (tenant_id, sku))');
$db->execute("INSERT INTO stocks VALUES (1, 'A', 1), (1, 'B', 0), (2, 'A', 5)");

function actor(array $overrides = []): IdentityDecorator
{
    return new IdentityDecorator(new AuthorizationService(new OrmResolver()), $overrides + [
        'tenant_id' => 1, 'cities_read' => true, 'cities_write' => true,
        'orders_read' => true, 'orders_approve' => true, 'stock_reserve' => true,
    ]);
}

// Simulasikan request setelah autentikasi dan parsing body oleh middleware aplikasi.
function dispatch(string $method, string $url, ?IdentityDecorator $user, array $data = []): array
{
    $container = services();
    $request = (new ServerRequest(['url' => $url, 'environment' => ['REQUEST_METHOD' => $method]]))
        ->withHeader('Accept', 'application/json')
        ->withParsedBody($data)
        ->withAttribute('identity', $user?->getOriginalData());
    $request = $request->withAttribute('params', Router::parseRequest($request));
    Router::setRequest($request);
    $handler = new class ($container) implements RequestHandlerInterface {
        public function __construct(private Container $container)
        {
        }

        public function handle(ServerRequestInterface $request): ResponseInterface
        {
            $factory = new ControllerFactory($this->container);

            return $factory->invoke($factory->create($request));
        }
    };
    $middleware = new AuthorizationMiddleware(new AuthorizationService(new OrmResolver()));
    $response = $middleware->process($request, $handler);
    if (!str_starts_with($response->getHeaderLine('Content-Type'), 'application/json')) {
        throw new RuntimeException('Respons JSON diharapkan.');
    }

    return [$response->getStatusCode(), json_decode((string)$response->getBody(), true, flags: JSON_THROW_ON_ERROR)];
}
