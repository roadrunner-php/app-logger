<?php

declare(strict_types=1);

namespace RoadRunner\Logger\Tests;

use Mockery as m;
use RoadRunner\Logger\Exception\LoggerException;
use RoadRunner\Logger\Logger;
use RoadRunner\Logger\LogLevel;
use RoadRunner\Logger\Tests\Stub\ThrowingJsonValue;
use RoadRunner\Logger\Tests\Stub\ThrowingValue;
use Spiral\Goridge\Exception\TransportException;
use Spiral\Goridge\RPC\Codec\ProtobufCodec;
use Spiral\Goridge\RPC\Exception\CodecException;
use Spiral\Goridge\RPC\Exception\RPCException;
use Spiral\Goridge\RPC\Exception\ServiceException;
use Spiral\Goridge\RPC\RPCInterface;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class LoggerTest
{
    private Logger $logger;
    private RpcMock $rpc;

    public static function contextValues(): iterable
    {
        yield 'string' => ['bar', 'bar'];
        yield 'stringable' => [new class implements \Stringable {
            #[\Override]
            public function __toString(): string
            {
                return 'stringable';
            }
        }, 'stringable'];
        yield 'int' => [42, '42'];
        yield 'float' => [1.5, '1.5'];
        yield 'bool' => [true, 'true'];
        yield 'null' => [null, 'null'];
        yield 'list' => [[1, 'two'], '[1,"two"]'];
        yield 'map' => [['a' => ['b' => 1]], '{"a":{"b":1}}'];
        yield 'invalid UTF-8' => ["/caf\xE9 ж", "/caf\u{FFFD} ж"];
        yield 'invalid UTF-8 in a stringable' => [new class implements \Stringable {
            #[\Override]
            public function __toString(): string
            {
                return "caf\xE9";
            }
        }, "caf\u{FFFD}"];
        yield 'invalid UTF-8 in a map' => [['a' => "caf\xE9"], "{\"a\":\"caf\u{FFFD}\"}"];
        yield 'slashes and unicode' => [['path' => '/var/log', 'name' => 'Дорога'], '{"path":"/var/log","name":"Дорога"}'];
    }

    public static function unencodableValues(): iterable
    {
        $cycle = ['a' => 1];
        $cycle['self'] = &$cycle;

        yield 'NAN' => [\NAN, 'NAN'];
        yield 'infinity' => [-\INF, '-INF'];
        yield 'NAN in an array' => [['nan' => \NAN, 'ok' => 1], '{"nan":0,"ok":1}'];
        yield 'resource' => [\fopen('php://memory', 'r'), '[resource (stream)]'];
        yield 'reference cycle' => [$cycle, '{"a":1,"self":null}'];
        yield 'throwing stringable' => [new ThrowingValue("caf\xE9"), '[' . ThrowingValue::class . ": caf\u{FFFD}]"];
        yield 'throwing JSON value' => [new ThrowingJsonValue('broken'), '[' . ThrowingJsonValue::class . ': broken]'];
    }

    public static function levels(): iterable
    {
        yield 'error' => ['error'];
        yield 'warning' => ['warning'];
        yield 'info' => ['info'];
        yield 'debug' => ['debug'];
        yield 'log' => ['log'];
    }

    public static function deliveryFailures(): iterable
    {
        yield 'connection' => [new TransportException('Not delivered', 7)];
        yield 'protocol' => [new RPCException('Not delivered', 7)];
        yield 'codec' => [new CodecException('Not delivered', 7)];
    }

    public function testErrorCall(): void
    {
        $this->rpc->assertCalled(LogLevel::Error, 'foo');
        $this->logger->error('foo');
    }

    public function testErrorCallWithContext(): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Error, [
                'message' => 'some message',
                'logAttrs' => [
                    [
                        'key' => 'foo',
                        'value' => 'bar',
                    ],
                ],
            ]);

        $this->logger->error('some message', ['foo' => 'bar']);
    }

    public function testWarningCall(): void
    {
        $this->rpc->assertCalled(LogLevel::Warning, 'foo');
        $this->logger->warning('foo');
    }

    public function testWarningCallWithContext(): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Warning, [
                'message' => 'some message',
                'logAttrs' => [
                    [
                        'key' => 'foo',
                        'value' => 'bar',
                    ],
                ],
            ]);

        $this->logger->warning('some message', ['foo' => 'bar']);
    }

    public function testInfoCall(): void
    {
        $this->rpc->assertCalled(LogLevel::Info, 'foo');
        $this->logger->info('foo');
    }

    public function testInfoCallWithContext(): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Info, [
                'message' => 'some message',
                'logAttrs' => [
                    [
                        'key' => 'foo',
                        'value' => 'bar',
                    ],
                ],
            ]);

        $this->logger->info('some message', ['foo' => 'bar']);
    }

    public function testDebugCall(): void
    {
        $this->rpc->assertCalled(LogLevel::Debug, 'foo');
        $this->logger->debug('foo');
    }

    public function testDebugCallWithContext(): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Debug, [
                'message' => 'some message',
                'logAttrs' => [
                    [
                        'key' => 'foo',
                        'value' => 'bar',
                    ],
                ],
            ]);

        $this->logger->debug('some message', ['foo' => 'bar']);
    }

    public function testLogCall(): void
    {
        $this->rpc->assertCalled(LogLevel::Log, 'foo');
        $this->logger->log('foo');
    }

    public function testLogCallWithContext(): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Log, [
                'message' => 'some message',
                'logAttrs' => [
                    [
                        'key' => 'foo',
                        'value' => 'bar',
                    ],
                ],
            ]);

        $this->logger->log('some message', ['foo' => 'bar']);
    }

    #[DataProvider('contextValues')]
    public function testContextValueIsSentAsString(mixed $value, string $expected): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Info, [
                'message' => 'some message',
                'logAttrs' => [
                    ['key' => 'foo', 'value' => $expected],
                ],
            ]);

        $this->logger->info('some message', ['foo' => $value]);
    }

    public function testContextKeepsOrderOfAttributes(): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Debug, [
                'message' => 'some message',
                'logAttrs' => [
                    ['key' => 'first', 'value' => '1'],
                    ['key' => 'second', 'value' => 'two'],
                ],
            ]);

        $this->logger->debug('some message', ['first' => 1, 'second' => 'two']);
    }

    public function testListContextUsesIndexesAsKeys(): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Info, [
                'message' => 'some message',
                'logAttrs' => [
                    ['key' => '0', 'value' => 'first'],
                    ['key' => '1', 'value' => 'second'],
                ],
            ]);

        $this->logger->info('some message', ['first', 'second']);
    }

    public function testInvalidUtf8InMessageIsReplaced(): void
    {
        $this->rpc->assertCalled(LogLevel::Info, "caf\u{FFFD}");
        $this->logger->info("caf\xE9");
    }

    public function testInvalidUtf8InMessageAndKeyIsReplaced(): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Info, [
                'message' => "caf\u{FFFD}",
                'logAttrs' => [
                    ['key' => "k\u{FFFD}", 'value' => 'bar'],
                ],
            ]);

        $this->logger->info("caf\xE9", ["k\xE9" => 'bar']);
    }

    #[DataProvider('unencodableValues')]
    public function testContextValueThatCannotBeEncodedIsReplaced(mixed $value, string $expected): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Warning, [
                'message' => 'some message',
                'logAttrs' => [
                    ['key' => 'broken', 'value' => $expected],
                    ['key' => 'kept', 'value' => 'yes'],
                ],
            ]);

        $this->logger->warning('some message', ['broken' => $value, 'kept' => 'yes']);
    }

    public function testStringableMessage(): void
    {
        $message = new class implements \Stringable {
            #[\Override]
            public function __toString(): string
            {
                return 'stringable';
            }
        };

        $this->rpc->assertCalled(LogLevel::Error, 'stringable');
        $this->logger->error($message);

        $this->rpc->assertCalled(LogLevel::Info, 'stringable');
        $this->logger->info($message);
    }

    public function testStringableMessageWithContext(): void
    {
        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->assertCalledWithContext(LogLevel::Log, [
                'message' => 'stringable',
                'logAttrs' => [
                    ['key' => 'foo', 'value' => 'bar'],
                ],
            ]);

        $this->logger->log(new class implements \Stringable {
            #[\Override]
            public function __toString(): string
            {
                return 'stringable';
            }
        }, ['foo' => 'bar']);
    }

    #[DataProvider('levels')]
    public function testServiceExceptionIsWrappedIntoLoggerException(string $method): void
    {
        $previous = new ServiceException("Something\twent\nwrong", 42);
        Expect::exception(LoggerException::class, same: true)
            ->withMessage('Something went wrong')
            ->withCode(42)
            ->withPrevious($previous);

        $this->rpc->callShouldThrowException($previous);
        $this->logger->{$method}('foo');
    }

    #[DataProvider('levels')]
    public function testServiceExceptionWithContextIsWrappedIntoLoggerException(string $method): void
    {
        $previous = new ServiceException('Something went wrong', 42);
        Expect::exception(LoggerException::class, same: true)
            ->withMessage('Something went wrong')
            ->withCode(42)
            ->withPrevious($previous);

        $this->rpc
            ->assertDefinedCodec(ProtobufCodec::class)
            ->callShouldThrowException($previous);
        $this->logger->{$method}('foo', ['foo' => 'bar']);
    }

    #[DataProvider('deliveryFailures')]
    public function testDeliveryFailureIsWrappedIntoLoggerException(\Throwable $previous): void
    {
        Expect::exception(LoggerException::class, same: true)
            ->withMessage('Not delivered')
            ->withCode(7)
            ->withPrevious($previous);

        $this->rpc->callShouldThrowException($previous);
        $this->logger->info('foo');
    }

    #[BeforeTest]
    protected function setUp(): void
    {
        $this->rpc = new RpcMock($rpc = m::mock(RPCInterface::class));

        $this->rpc->assertServicePrefix('app');

        $this->logger = new Logger($rpc);
    }
}
