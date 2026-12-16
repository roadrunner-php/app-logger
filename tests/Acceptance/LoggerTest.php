<?php

declare(strict_types=1);

namespace RoadRunner\Logger\Tests\Acceptance;

use RoadRunner\Logger\Exception\LoggerException;
use RoadRunner\Logger\Logger;
use Spiral\Goridge\RPC\RPC;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Lifecycle\AfterClass;
use Testo\Test;

/**
 * Runs against a real RoadRunner server: set `RR_BINARY` to the path of the `rr` binary.
 */
#[Test]
final class LoggerTest
{
    private static ?Server $server = null;

    public static function levels(): iterable
    {
        yield 'error' => ['error', 'ERROR'];
        yield 'warning' => ['warning', 'WARN'];
        yield 'info' => ['info', 'INFO'];
        yield 'debug' => ['debug', 'DEBUG'];
    }

    #[AfterClass]
    public static function stopServer(): void
    {
        self::$server?->stop();
        self::$server = null;
    }

    #[DataProvider('levels')]
    public function writesMessageWithLevel(string $method, string $level): void
    {
        $message = "plain $method";

        $this->logger()->{$method}($message);

        $record = self::$server->record($message);
        Assert::same(\strtoupper($record['level']), $level);
        Assert::same($record['logger'], 'app');
    }

    #[DataProvider('levels')]
    public function writesContextAsAttributes(string $method, string $level): void
    {
        $message = "context $method";

        $this->logger()->{$method}($message, ['user' => 42, 'name' => 'Дорога', 'roles' => ['admin']]);

        $record = self::$server->record($message);
        Assert::same(\strtoupper($record['level']), $level);
        Assert::same($record['user'], '42');
        Assert::same($record['name'], 'Дорога');
        Assert::same($record['roles'], '["admin"]');
    }

    public function writesInvalidUtf8WithReplacement(): void
    {
        $logger = $this->logger();

        $logger->info("plain caf\xE9");
        $logger->info("context caf\xE9", ['name' => "\xE9"]);

        Assert::same(self::$server->record("plain caf\u{FFFD}")['logger'], 'app');
        Assert::same(self::$server->record("context caf\u{FFFD}")['name'], "\u{FFFD}");
    }

    public function logWritesRawLineToStderr(): void
    {
        $logger = $this->logger();

        $logger->log('raw line');
        $logger->log('raw context', ['a' => 1, 'b' => 'two']);

        Assert::same(self::$server->stderrLine('raw line'), 'raw line');
        Assert::same(self::$server->stderrLine('raw context'), 'raw context a:1,b:two');
    }

    public function unavailableServerCausesLoggerException(): never
    {
        // Needs no server, but goridge retries a refused connection for over 20 seconds on Windows
        $this->binary();
        $logger = new Logger(RPC::create(Server::freeAddress()));
        Expect::exception(LoggerException::class);

        $logger->info('lost');
    }

    private function logger(): Logger
    {
        self::$server ??= new Server($this->binary());

        return new Logger(RPC::create(self::$server->address));
    }

    /**
     * @return non-empty-string
     */
    private function binary(): string
    {
        return \getenv('RR_BINARY') ?: throw new SkipTest('RR_BINARY is not set');
    }
}
