<?php

declare(strict_types=1);

namespace RoadRunner\Logger\Exception;

/**
 * The message was not delivered to RoadRunner: the server rejected it, the connection failed,
 * or the payload could not be encoded. The original exception is available as the previous one.
 */
final class LoggerException extends \RuntimeException {}
