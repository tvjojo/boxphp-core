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

// Test 6: JSON logger
echo "6. JSON logger\n";
try {
    $directory = sys_get_temp_dir() . '/boxphp-json-logger-' . bin2hex(random_bytes(4));
    $logger = new \BoxPHP\Core\Logger\JsonLogger($directory, 'security', 'debug', 'core-test');
    $logger->info('user authenticated {user}', ['user' => 7, 'password' => 'must-not-appear', 'nested' => ['api_key' => 'also-hidden']]);
    $files = glob($directory . '/security-*.jsonl');
    assert(count($files) === 1);
    $line = file_get_contents($files[0]);
    $entry = json_decode((string)$line, true, 512, JSON_THROW_ON_ERROR);
    assert($entry['level'] === 'info');
    assert($entry['message'] === 'user authenticated 7');
    assert($entry['context']['password'] === '[REDACTED]');
    assert($entry['context']['nested']['api_key'] === '[REDACTED]');
    array_map('unlink', $files);
    rmdir($directory);

    echo "   ✓ JSON logger tests passed\n";
    $passed++;
} catch (\Throwable $e) {
    echo "   ✗ Failed: " . $e->getMessage() . "\n";
    $failed++;
}

// Test 7: mail abstraction
echo "7. Mail abstraction\n";
try {
    $messages = [];
    $transport = new class($messages) implements \BoxPHP\Core\Mail\MailTransport {
        public function __construct(public array &$messages) {}
        public function send(\BoxPHP\Core\Mail\MailMessage $message): void
        {
            $this->messages[] = $message;
        }
    };
    $mailer = new \BoxPHP\Core\Mail\Mailer($transport, 'no-reply@example.test', 'BoxPHP');
    $mailer->send('user@example.test', 'Reset', 'Use the secure link.');
    assert(count($messages) === 1);
    assert($messages[0]->to === 'user@example.test');
    assert($messages[0]->replyTo === 'no-reply@example.test');

    $rejected = false;
    try {
        new \BoxPHP\Core\Mail\MailMessage("bad\r\n@example.test", 'Subject', 'Body');
    } catch (\InvalidArgumentException) {
        $rejected = true;
    }
    assert($rejected);

    echo "   ✓ Mail abstraction tests passed\n";
    $passed++;
} catch (\Throwable $e) {
    echo "   ✗ Failed: " . $e->getMessage() . "\n";
    $failed++;
}

// Test 8: scheduling
echo "8. Scheduling\n";
try {
    $expression = new \BoxPHP\Core\Scheduling\CronExpression('30 4 * * 1-5');
    assert($expression->isDue(new \DateTimeImmutable('2026-11-30 04:30:00')) === true);
    assert($expression->isDue(new \DateTimeImmutable('2026-11-30 04:31:00')) === false);
    assert($expression->isDue(new \DateTimeImmutable('2026-12-06 04:30:00')) === false);
    assert($expression->isDue(new \DateTimeImmutable('2026-12-07 04:30:00')) === true);

    $executed = [];
    $schedule = new \BoxPHP\Core\Scheduling\Schedule();
    $schedule->add('cleanup', '0 3 * * *', static function (\DateTimeInterface $now) use (&$executed): void {
        $executed[] = 'cleanup:' . $now->format('H:i');
    });
    assert($schedule->run(new \DateTimeImmutable('2026-11-30 03:00:00')) === 1);
    assert($schedule->run(new \DateTimeImmutable('2026-11-30 03:01:00')) === 0);
    assert($executed === ['cleanup:03:00']);

    $locked = new class implements \BoxPHP\Core\Scheduling\ScheduleLockStore {
        public bool $acquired = false;
        public function acquire(string $key, int $ttlSeconds): bool { return !$this->acquired; }
        public function release(string $key): void { $this->acquired = true; }
    };
    $locked->acquired = true;
    assert($schedule->run(new \DateTimeImmutable('2026-11-30 03:00:00'), $locked) === 0);

    echo "   ✓ Scheduling tests passed\n";
    $passed++;
} catch (\Throwable $e) {
    echo "   ✗ Failed: " . $e->getMessage() . "\n";
    $failed++;
}

// Test 9: broadcast abstraction
echo "9. Broadcast abstraction\n";
try {
    $driver = new \BoxPHP\Core\Broadcast\ArrayBroadcastDriver();
    $driver->publish('posts.7', ['type' => 'comment.created', 'id' => 12]);
    assert($driver->events()[0]['channel'] === 'posts.7');

    $received = null;
    $callback = new \BoxPHP\Core\Broadcast\CallbackBroadcastDriver(
        static function (string $channel, array $payload) use (&$received): void {
            $received = [$channel, $payload];
        }
    );
    $callback->publish('users.3', ['type' => 'mention.created']);
    assert($received === ['users.3', ['type' => 'mention.created']]);

    $rejected = false;
    try {
        $driver->publish("bad\r\nchannel", []);
    } catch (\InvalidArgumentException) {
        $rejected = true;
    }
    assert($rejected);

    echo "   ✓ Broadcast abstraction tests passed\n";
    $passed++;
} catch (\Throwable $e) {
    echo "   ✗ Failed: " . $e->getMessage() . "\n";
    $failed++;
}

echo "\n=== Results: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
