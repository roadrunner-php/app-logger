<?php

declare(strict_types=1);

namespace RoadRunner\Logger;

/**
 * Methods of the RoadRunner `app-logger` plugin. A case name is the RPC method name.
 *
 * @api
 */
enum LogLevel
{
    case Error;
    case Warning;
    case Info;
    case Debug;

    /**
     * Raw output to the standard error of the server, without a level.
     */
    case Log;
}
