<?php

declare(strict_types=1);

namespace RoadRunner\Logger\Tests\Acceptance;

/**
 * A RoadRunner server with RPC and logging only, running in its own temporary directory.
 */
final class Server
{
    private const TIMEOUT = 10.0;

    public readonly string $address;
    private readonly string $directory;

    /** @var resource|null */
    private mixed $process = null;

    /**
     * @param non-empty-string $binary
     */
    public function __construct(string $binary)
    {
        $this->directory = \str_replace('\\', '/', \sys_get_temp_dir()) . '/app-logger-' . \bin2hex(\random_bytes(6));
        \mkdir($this->directory);
        $this->address = self::freeAddress();

        \file_put_contents($this->directory . '/.rr.yaml', <<<YAML
            version: '3'
            rpc:
              listen: {$this->address}
            logs:
              channels:
                app:
                  mode: production
                  level: debug
                  output: {$this->directory}/app.log
            YAML);

        // Files rather than pipes: nobody reads the pipes while a test runs, and a full one blocks the server
        $process = \proc_open(
            [$binary, 'serve', '-c', '.rr.yaml'],
            [
                1 => ['file', $this->directory . '/stdout.log', 'w'],
                2 => ['file', $this->directory . '/stderr.log', 'w'],
            ],
            $pipes,
            $this->directory,
        );
        \is_resource($process) or throw new \RuntimeException("Failed to start `$binary`.");
        $this->process = $process;

        $this->waitFor(fn(): bool => $this->isListening(), 'the RPC port');
    }

    /**
     * An address nobody listens on.
     *
     * @return non-empty-string
     */
    public static function freeAddress(): string
    {
        $socket = \stream_socket_server('tcp://127.0.0.1:0') ?: throw new \RuntimeException('No free port.');
        $address = 'tcp://' . \stream_socket_get_name($socket, false);
        \fclose($socket);

        return $address;
    }

    /**
     * Waits for the record: RoadRunner writes the channel output asynchronously.
     *
     * @return array<string, mixed>
     */
    public function record(string $message): array
    {
        $record = null;
        $this->waitFor(function () use ($message, &$record): bool {
            foreach ($this->lines('app.log') as $line) {
                $decoded = \json_decode($line, true);
                if (\is_array($decoded) && ($decoded['msg'] ?? null) === $message) {
                    $record = $decoded;
                    return true;
                }
            }

            return false;
        }, "the record `$message`");

        return $record;
    }

    /**
     * Waits for a line that starts with the prefix and returns the whole line.
     */
    public function stderrLine(string $prefix): string
    {
        $found = '';
        $this->waitFor(function () use ($prefix, &$found): bool {
            foreach ($this->lines('stderr.log') as $line) {
                if (\str_starts_with($line, $prefix)) {
                    $found = $line;
                    return true;
                }
            }

            return false;
        }, "the stderr line `$prefix`");

        return $found;
    }

    public function stop(): void
    {
        if ($this->process === null) {
            return;
        }

        \proc_terminate($this->process);
        \proc_close($this->process);
        $this->process = null;

        \array_map(\unlink(...), [$this->directory . '/.rr.yaml', ...\glob($this->directory . '/*')]);
        \rmdir($this->directory);
    }

    private function isListening(): bool
    {
        $socket = @\stream_socket_client($this->address, timeout: 0.2);
        if ($socket === false) {
            return false;
        }
        \fclose($socket);

        return true;
    }

    /**
     * @return list<string>
     */
    private function lines(string $file): array
    {
        $path = $this->directory . '/' . $file;

        return \is_file($path) ? \file($path, \FILE_IGNORE_NEW_LINES) : [];
    }

    /**
     * @param \Closure(): bool $condition
     */
    private function waitFor(\Closure $condition, string $what): void
    {
        $deadline = \microtime(true) + self::TIMEOUT;
        while (!$condition()) {
            \microtime(true) < $deadline or throw new \RuntimeException(
                "Timed out waiting for $what. Server output:\n" . \implode("\n", $this->lines('stderr.log')),
            );
            \usleep(20_000);
        }
    }
}
