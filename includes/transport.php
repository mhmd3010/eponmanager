<?php

/**
 * EPONManager transport module:
 * - EponTransport interface
 * - EponReadOnlyTransport (strict allow-listed command guard)
 * - EponSessionReader (prompt detection & async log stripping)
 * - EponTelnetTransport (native fsockopen(), zero external dependencies)
 * - EponFakeTransport (fixture/test double)
 */

if (!defined('EPON_MANAGER_VERSION')) {
    return;
}

interface EponTransport
{
    public function exec(string $cmd): string;
    public function close(): void;
}

final class EponSessionReader
{
    public const PROMPT_REGEX = '/^[\w\-]+(\(config[^)]*\))?#\s*$/m';
    private const ASYNC_LOG_REGEX = '/^\d{4}\/\d{2}\/\d{2}\s+\d{2}:\d{2}:\d{2}\b/';
    private const PROMPT_LINE_REGEX = '/^[\w\-]+(\(config[^)]*\))?#\s*$/';

    public function hasPrompt(string $buffer): bool
    {
        return preg_match(self::PROMPT_REGEX, str_replace(["\r\n", "\r"], "\n", $buffer)) === 1;
    }

    /**
     * @param callable(): (?string) $readChunk
     */
    public function readUntilPrompt(callable $readChunk, float $timeoutSec = 15.0): string
    {
        $buffer = '';
        $deadline = microtime(true) + $timeoutSec;

        while (true) {
            $chunk = $readChunk();
            if ($chunk === null) {
                throw new RuntimeException('Connection closed before OLT prompt returned.');
            }
            if ($chunk !== '') {
                $buffer .= $chunk;
                if ($this->hasPrompt($buffer)) {
                    return $buffer;
                }
            }
            if (microtime(true) >= $deadline) {
                throw new RuntimeException('Timed out waiting for OLT prompt.');
            }
        }
    }

    public function cleanOutput(string $raw): string
    {
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $raw));
        $kept = [];

        foreach ($lines as $line) {
            if (preg_match(self::ASYNC_LOG_REGEX, $line) === 1 || preg_match(self::PROMPT_LINE_REGEX, $line) === 1) {
                continue;
            }
            $kept[] = $line;
        }

        return trim(implode("\n", $kept), "\n");
    }
}

final class EponReadOnlyTransport implements EponTransport
{
    private const ALLOW_PATTERNS = [
        '/^terminal length 0$/',
        '/^configure terminal$/',
        '/^show version$/',
        '/^show sys running-time$/',
        '/^show sys mem$/',
        '/^show onu status all$/',
        '/^show onu basic-info all$/',
        '/^show onu opm-diag all$/',
        '/^show onu auth-info all$/',
        '/^show onu status [0-9a-f]{4}:[0-9a-f]{4}:[0-9a-f]{4}$/',
        '/^show pon basic-info$/',
        '/^show pon mac-address-table$/',
        '/^show vlan$/',
        '/^show vlan all$/',
        '/^show vlan (?:[1-9]\d{0,2}|[1-3]\d{3}|40[0-8]\d|409[0-4])$/',
        '/^show interface gigabitethernet 0\/[1-8]$/',
        '/^show interface epon 0\/[1-8]$/',
        '/^interface epon 0\/[1-4]$/',
        '/^show onu (?:[1-9]|[1-9]\d|1\d{2}|2[0-4]\d|25[0-5]) rtt$/',
        '/^show onu (?:[1-9]|[1-9]\d|1\d{2}|2[0-4]\d|25[0-5]) ctc opm_diag$/',
        '/^show onu (?:[1-9]|[1-9]\d|1\d{2}|2[0-4]\d|25[0-5]) ctc eth 1 vlan$/',
        '/^show onu (?:[1-9]|[1-9]\d|1\d{2}|2[0-4]\d|25[0-5]) mac-address-table$/',
        '/^exit$/',
    ];

    public function __construct(private readonly EponTransport $inner)
    {
    }

    public function exec(string $cmd): string
    {
        $normalized = trim($cmd);
        if (!$this->isAllowed($normalized)) {
            throw new InvalidArgumentException("Command not allowed in read-only path: {$cmd}");
        }
        return $this->inner->exec($normalized);
    }

    public function close(): void
    {
        $this->inner->close();
    }

    public function isAllowed(string $cmd): bool
    {
        foreach (self::ALLOW_PATTERNS as $pattern) {
            if (preg_match($pattern, $cmd) === 1) {
                return true;
            }
        }
        return false;
    }
}

final class EponTelnetTransport implements EponTransport
{
    /** @var resource|null */
    private $socket = null;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $username,
        private readonly string $password,
        private readonly ?string $enablePassword = null,
        private readonly EponSessionReader $reader = new EponSessionReader(),
        private readonly float $timeoutSec = 15.0
    ) {
    }

    public function exec(string $cmd): string
    {
        $sock = $this->connect();
        stream_set_blocking($sock, false);
        while (!feof($sock) && fread($sock, 4096) !== '') {
            // Drain stale async bytes before issuing next command
        }
        stream_set_blocking($sock, true);

        fwrite($sock, $cmd . "\n");
        return $this->reader->readUntilPrompt(fn (): ?string => $this->readChunk($sock), $this->timeoutSec);
    }

    public function close(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
        }
        $this->socket = null;
    }

    public static function stripIac(string $data): string
    {
        $clean = (string) preg_replace('/\xFF\xFA.*?\xFF\xF0/s', '', $data);
        $clean = (string) preg_replace('/\xFF[\xFB-\xFE]./s', '', $clean);
        return str_replace("\x00", '', $clean);
    }

    /** @return resource */
    private function connect()
    {
        if (is_resource($this->socket)) {
            return $this->socket;
        }

        $errno = 0;
        $errstr = '';
        $sock = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeoutSec);
        if (!is_resource($sock)) {
            throw new RuntimeException("Telnet connection failed for {$this->host}:{$this->port}: {$errstr}");
        }

        stream_set_timeout($sock, 2);
        $this->waitFor($sock, '/(Username|User\s*Name|Login|User)\s*:\s*$/i');
        fwrite($sock, $this->username . "\n");

        $this->waitFor($sock, '/Password\s*:\s*$/i');
        fwrite($sock, $this->password . "\n");

        $afterLogin = $this->waitFor($sock, '/[>#]\s*$/');
        if (str_ends_with(trim($afterLogin), '>')) {
            fwrite($sock, "enable\n");
            $en = $this->waitFor($sock, '/(Password:|#)\s*$/i');
            if (stripos($en, 'Password:') !== false) {
                fwrite($sock, ($this->enablePassword ?? '') . "\n");
                $this->waitFor($sock, '/#\s*$/');
            }
        }

        $this->socket = $sock;
        return $this->socket;
    }

    /** @param resource $sock */
    private function readChunk($sock): ?string
    {
        if (feof($sock)) {
            return null;
        }
        $chunk = fread($sock, 4096);
        if ($chunk === false) {
            return null;
        }
        if (preg_match_all('/\xFF([\xFB-\xFE])(.)/s', $chunk, $matches, PREG_SET_ORDER) > 0) {
            foreach ($matches as $m) {
                if ($m[1] === "\xFD") {
                    fwrite($sock, "\xFF\xFC" . $m[2]);
                } elseif ($m[1] === "\xFB") {
                    $reply = ($m[2] === "\x03" || $m[2] === "\x01") ? "\xFD" : "\xFE";
                    fwrite($sock, "\xFF" . $reply . $m[2]);
                }
            }
        }
        return self::stripIac($chunk);
    }

    /** @param resource $sock */
    private function waitFor($sock, string $regex): string
    {
        $buffer = '';
        $deadline = microtime(true) + $this->timeoutSec;
        while (microtime(true) < $deadline) {
            $chunk = $this->readChunk($sock);
            if ($chunk === null) {
                throw new RuntimeException('Telnet connection closed unexpectedly (saw: ' . substr(trim($buffer), -120) . ').');
            }
            $buffer .= $chunk;
            if (preg_match($regex, $buffer) === 1) {
                return $buffer;
            }
        }
        throw new RuntimeException("Timed out waiting for Telnet prompt ({$regex}; saw: " . substr(trim($buffer), -120) . ').');
    }
}

final class EponFakeTransport implements EponTransport
{
    /** @var list<string> */
    public array $commands = [];
    public bool $closed = false;

    /** @param array<string, string|list<string>|callable(string):string> $responses */
    public function __construct(private array $responses = [])
    {
    }

    public function exec(string $cmd): string
    {
        $this->commands[] = $cmd;
        $entry = $this->responses[$cmd] ?? "OLT#\n";
        if (is_callable($entry)) {
            return (string) $entry($cmd);
        }
        if (is_array($entry)) {
            $next = array_shift($entry) ?? "OLT#\n";
            $this->responses[$cmd] = $entry;
            return (string) $next;
        }
        return $entry;
    }

    public function close(): void
    {
        $this->closed = true;
    }
}
