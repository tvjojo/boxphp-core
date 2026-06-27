<?php
/**
 * Core 包测试 - 修正版 v3
 */
require_once __DIR__ . '/../vendor/autoload.php';

use BoxPHP\Core\Config\ConfigRepository;
use BoxPHP\Core\Container\Container;
use BoxPHP\Core\Event\EventDispatcher;
use BoxPHP\Core\Event\Event;
use BoxPHP\Core\Logger\NullLogger;
use BoxPHP\Core\Middleware\Pipeline;

echo "=== BoxPHP Core Package Tests ===\n\n";
$passed = 0;
$failed = 0;

// Test 1: Config
echo "1. Config Repository\n";
try {
    $config = new ConfigRepository();
    $config->set('app.name', 'Test App');
    $config->set('app.version', '1.0.0');
    $config->set('nested.key.sub', 'deep');
    
    assert($config->get('app.name') === 'Test App');
    assert($config->get('app.version') === '1.0.0');
    assert($config->has('app.name') === true);
    assert($config->get('nonexistent', 'default') === 'default');
    assert($config->get('nested.key.sub') === 'deep');
    
    $config->forget('app.version');
    assert($config->has('app.version') === false);
    
    $all = $config->all();
    assert(is_array($all));
    
    echo "   ✓ All config tests passed\n";
    $passed++;
} catch (\Throwable $e) {
    echo "   ✗ Failed: " . $e->getMessage() . "\n";
    $failed++;
}

// Test 2: Container
echo "2. Container\n";
try {
    $container = new Container();
    $container->bind('test', fn() => 'Hello');
    $container->singleton('shared', fn() => new \stdClass());
    $container->instance('value', 'singleton_value');
    
    assert($container->make('test') === 'Hello');
    assert($container->make('shared') === $container->make('shared'));
    assert($container->make('value') === 'singleton_value');
    assert($container->has('test') === true);
    assert($container->has('nonexistent') === false);
    
    // Test makeWith - closure receives container and parameters array
    $container->bind('with_params', fn($c, $params) => "Hello {$params['name']}");
    assert($container->makeWith('with_params', ['name' => 'World']) === 'Hello World');
    
    echo "   ✓ All container tests passed\n";
    $passed++;
} catch (\Throwable $e) {
    echo "   ✗ Failed: " . $e->getMessage() . "\n";
    $failed++;
}

// Test 3: Event
echo "3. Event Dispatcher\n";
try {
    $events = new EventDispatcher();
    $called = false;
    
    $events->on('test.event', function () use (&$called) {
        $called = true;
    });
    
    $events->emit('test.event');
    assert($called === true);
    
    // Test with event object
    $receivedEvent = null;
    $events->on('data.event', function ($event) use (&$receivedEvent) {
        $receivedEvent = $event;
    });
    
    $event = new Event('data.event', ['key' => 'value']);
    $events->dispatch($event);
    assert($receivedEvent !== null);
    assert($receivedEvent->getName() === 'data.event');
    
    // Test stop propagation
    $events2 = new EventDispatcher();
    $secondCalled = false;
    $events2->on('stop.event', function (Event $event) {
        $event->stopPropagation();
    });
    $events2->on('stop.event', function () use (&$secondCalled) {
        $secondCalled = true;
    });
    $event = new Event('stop.event');
    $events2->dispatch($event);
    assert($secondCalled === false);
    
    echo "   ✓ All event tests passed\n";
    $passed++;
} catch (\Throwable $e) {
    echo "   ✗ Failed: " . $e->getMessage() . "\n";
    $failed++;
}

// Test 4: Logger
echo "4. Logger\n";
try {
    $logger = new NullLogger();
    $logger->info('test message');
    $logger->error('error message');
    $logger->debug('debug message');
    $logger->warning('warning message');
    
    echo "   ✓ NullLogger tests passed\n";
    $passed++;
} catch (\Throwable $e) {
    echo "   ✗ Failed: " . $e->getMessage() . "\n";
    $failed++;
}

// Test 5: Pipeline
echo "5. Middleware Pipeline\n";
try {
    $pipeline = new Pipeline();
    $pipeline->pipe(new class implements \BoxPHP\Core\Middleware\MiddlewareInterface {
        public function handle(mixed $request, callable $next): mixed {
            $request['processed'][] = 'middleware1';
            return $next($request);
        }
    });
    $pipeline->pipe(new class implements \BoxPHP\Core\Middleware\MiddlewareInterface {
        public function handle(mixed $request, callable $next): mixed {
            $request['processed'][] = 'middleware2';
            return $next($request);
        }
    });
    
    $result = $pipeline->run(['processed' => []], fn($req) => $req);
    assert($result['processed'] === ['middleware1', 'middleware2']);
    assert($pipeline->count() === 2);
    
    // Test clear
    $pipeline->clear();
    assert($pipeline->count() === 0);
    
    echo "   ✓ Pipeline tests passed\n";
    $passed++;
} catch (\Throwable $e) {
    echo "   ✗ Failed: " . $e->getMessage() . "\n";
    $failed++;
}

echo "\n=== Results: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
