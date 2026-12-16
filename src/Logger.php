<?php

declare(strict_types=1);

namespace RoadRunner\Logger;

use RoadRunner\AppLogger\DTO\V1\LogAttrs;
use RoadRunner\AppLogger\DTO\V1\LogEntry;
use RoadRunner\Logger\Exception\LoggerException;
use Spiral\Goridge\Exception\GoridgeException;
use Spiral\Goridge\RPC\Codec\ProtobufCodec;
use Spiral\Goridge\RPC\CodecInterface;
use Spiral\Goridge\RPC\Exception\CodecException;
use Spiral\Goridge\RPC\RPCInterface;

/**
 * @psalm-type TMessage = string|\Stringable
 * @psalm-type TContext = array<array-key, mixed>
 */
final class Logger
{
    private const JSON_FLAGS = \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_SUBSTITUTE;

    private readonly RPCInterface $rpc;
    private readonly CodecInterface $codec;

    public function __construct(RPCInterface $rpc)
    {
        $this->rpc = $rpc->withServicePrefix('app');
        $this->codec = new ProtobufCodec();
    }

    /**
     * Log an emergency message to the logs.
     *
     * @param TMessage $message
     * @param TContext $context
     */
    public function error(string|\Stringable $message, array $context = []): void
    {
        $this->send(LogLevel::Error, $message, $context);
    }

    /**
     * Log a warning message to the logs.
     *
     * @param TMessage $message
     * @param TContext $context
     */
    public function warning(string|\Stringable $message, array $context = []): void
    {
        $this->send(LogLevel::Warning, $message, $context);
    }

    /**
     * Log an informational message to the logs.
     *
     * @param TMessage $message
     * @param TContext $context
     */
    public function info(string|\Stringable $message, array $context = []): void
    {
        $this->send(LogLevel::Info, $message, $context);
    }

    /**
     * Log a debug message to the logs.
     *
     * @param TMessage $message
     * @param TContext $context
     */
    public function debug(string|\Stringable $message, array $context = []): void
    {
        $this->send(LogLevel::Debug, $message, $context);
    }

    /**
     * Log a message to the logs.
     *
     * @param TMessage $message
     * @param TContext $context
     */
    public function log(string|\Stringable $message, array $context = []): void
    {
        $this->send(LogLevel::Log, $message, $context);
    }

    /**
     * Replaces invalid UTF-8 sequences with U+FFFD: both the Protobuf and the JSON codec reject such strings.
     */
    private static function toUtf8(string $value): string
    {
        // A JSON round trip rather than mb_scrub(): ext-mbstring is not required, and its polyfill drops the bytes
        return \preg_match('//u', $value) === 1
            ? $value
            : (string) \json_decode(\json_encode($value, \JSON_THROW_ON_ERROR | self::JSON_FLAGS));
    }

    /**
     * @param TContext $context
     * @throws LoggerException
     */
    private function send(LogLevel $level, string|\Stringable $message, array $context = []): void
    {
        $message = self::toUtf8((string) $message);

        try {
            if ($context === []) {
                $this->rpc->call($level->name, $message);
            } else {
                $attrs = [];

                /** @var mixed $value */
                foreach ($context as $key => $value) {
                    try {
                        $attrs[] = new LogAttrs(data: [
                            'key' => self::toUtf8((string) $key),
                            'value' => $this->prepareValue($value),
                        ]);
                    } catch (\Throwable) {
                        // We can't log this value, so we just skip it.
                    }
                }

                $level = $level->name . 'WithContext';
                $this->rpc
                    ->withCodec($this->codec)
                    ->call(
                        $level,
                        new LogEntry([
                            'message' => $message,
                            'log_attrs' => $attrs,
                        ]),
                    );
            }
        } catch (GoridgeException|CodecException $e) {
            $this->handleError($e);
        }
    }

    /**
     * @throws LoggerException
     */
    private function handleError(GoridgeException|CodecException $e): never
    {
        $message = \str_replace(["\t", "\n"], ' ', $e->getMessage());

        throw new LoggerException($message, $e->getCode(), $e);
    }

    /**
     * @throws \Throwable
     */
    private function prepareValue(mixed $value): string
    {
        if (\is_string($value) || $value instanceof \Stringable) {
            return self::toUtf8((string) $value);
        }

        return \json_encode($value, \JSON_THROW_ON_ERROR | self::JSON_FLAGS);
    }
}
