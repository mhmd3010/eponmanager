<?php

/**
 * EPONManager driver module:
 * - EponVsolParser (status, basic-info, opm-diag, auth-info, mac-table, eth vlan, rtt, sys info)
 * - EponVsolDriver (supports both VSOL V1601E and V1600D / EPON-OLT firmware families)
 * - epon_driver_for_olt() factory
 */

if (!defined('EPON_MANAGER_VERSION')) {
    return;
}

final class EponVsolParser
{
    private const TYPE_SUFFIX_REGEX = '/((?:[1-8](?:GE|FE|POTS|CATV|WIFI)(?:\+[1-8](?:GE|FE|POTS|CATV|WIFI))*)|N\/A)$/';

    public function __construct(private readonly EponSessionReader $reader = new EponSessionReader())
    {
    }

    /** @return array{model: string, sw_version: string, hw_version: string, serial: string} */
    public function parseVersion(string $raw): array
    {
        $data = ['model' => '', 'sw_version' => '', 'hw_version' => '', 'serial' => ''];
        foreach ($this->lines($this->reader->cleanOutput($raw)) as $line) {
            if (preg_match('/^\s*OLT Serial Number:\s*(.+)$/i', $line, $m) === 1) {
                $data['serial'] = trim($m[1]);
            } elseif (preg_match('/^\s*OLT Device Model:\s*(.+)$/i', $line, $m) === 1) {
                $data['model'] = trim($m[1]);
            } elseif (preg_match('/^\s*Hardware Version:\s*(.+)$/i', $line, $m) === 1) {
                $data['hw_version'] = trim($m[1]);
            } elseif (preg_match('/^\s*Software Version:\s*(.+)$/i', $line, $m) === 1) {
                $data['sw_version'] = trim($m[1]);
            }
        }
        return $data;
    }

    /** @return array<string, array<string, mixed>> */
    public function parseStatusAll(string $raw): array
    {
        $lines = $this->lines($this->reader->cleanOutput($raw));
        $headerIdx = $this->findHeaderIndex($lines, 'ONU-ID', 'LastRegTime');
        $header = $lines[$headerIdx];

        $cols = [
            'status' => $this->colPos($header, 'Status'),
            'mac' => $this->colPos($header, 'MAC'),
            'dist' => $this->colPos($header, 'Distance'),
            'rtt' => $this->colPos($header, 'RTT'),
            'reg' => $this->colPos($header, 'LastRegTime'),
            'dereg' => $this->colPos($header, 'LastDeregTime'),
            'reason' => $this->colPos($header, 'LastDeregReason'),
            'alive' => $this->colPos($header, 'AliveTime'),
            'upgrade' => $this->colPos($header, 'Upgrade'),
        ];

        $rows = [];
        for ($i = $headerIdx + 1, $n = count($lines); $i < $n; $i++) {
            $line = $lines[$i];
            if (!str_starts_with($line, 'EPON')) {
                continue;
            }

            $key = trim($this->slice($line, 0, $cols['status']));
            ['pon' => $pon, 'onu_id' => $onuId] = $this->parseOnuId($key);
            $mac = strtolower(trim($this->slice($line, $cols['mac'], $cols['dist'])));

            $tail = trim(substr($line, $cols['reason']));
            if (preg_match('/^(.+?)\s+((?:\d+\s+)?\d+:\d{2}:\d{2})\s+\S+$/', $tail, $m) === 1) {
                $reason = $this->nullableField($m[1]);
                $aliveRaw = $m[2];
            } else {
                $reason = $this->nullableField($this->slice($line, $cols['reason'], $cols['alive']));
                $aliveRaw = trim($this->slice($line, $cols['alive'], $cols['upgrade']));
            }

            $rows[$key] = [
                'pon' => $pon,
                'onu_id' => $onuId,
                'status' => strtolower(trim($this->slice($line, $cols['status'], $cols['mac']))),
                'mac' => $mac,
                'mac_norm' => epon_normalize_mac($mac),
                'distance_m' => (int) trim($this->slice($line, $cols['dist'], $cols['rtt'])),
                'rtt_tq' => (int) trim($this->slice($line, $cols['rtt'], $cols['reg'])),
                'last_reg_at' => $this->nullableField($this->slice($line, $cols['reg'], $cols['dereg'])),
                'last_dereg_at' => $this->nullableField($this->slice($line, $cols['dereg'], $cols['reason'])),
                'last_dereg_reason' => $reason,
                'uptime_sec' => $this->parseAliveTime($aliveRaw),
            ];
        }

        return $rows;
    }

    /** @return array<string, array{vendor: ?string, model: ?string, hw_ver: ?string, sw_ver: ?string}> */
    public function parseBasicInfoAll(string $raw): array
    {
        $lines = $this->lines($this->reader->cleanOutput($raw));
        $headerIdx = $this->findHeaderIndex($lines, 'ONU-ID', 'VendorID');
        $header = $lines[$headerIdx];

        $cols = [
            'vendor' => $this->colPos($header, 'VendorID'),
            'model' => $this->colPos($header, 'Model'),
            'id' => $this->colPos($header, 'ID', $this->colPos($header, 'Model')),
            'hw' => $this->colPos($header, 'hwVer'),
        ];

        $rows = [];
        for ($i = $headerIdx + 1, $n = count($lines); $i < $n; $i++) {
            $line = $lines[$i];
            if (!str_starts_with($line, 'EPON')) {
                continue;
            }
            $key = trim($this->slice($line, 0, $cols['vendor']));
            $tail = trim(substr($line, $cols['hw']));
            $verParts = $tail === '' ? [] : (preg_split('/\s+/', $tail) ?: []);

            $rows[$key] = [
                'vendor' => $this->nullableField($this->slice($line, $cols['vendor'], $cols['model'])),
                'model' => $this->nullableField($this->slice($line, $cols['model'], $cols['id'])),
                'hw_ver' => isset($verParts[0]) && $verParts[0] !== '' ? $verParts[0] : null,
                'sw_ver' => isset($verParts[1]) && $verParts[1] !== '' ? $verParts[1] : null,
            ];
        }

        return $rows;
    }

    /** @return array<string, array{description: ?string, type: ?string}> */
    public function parseAuthInfoAll(string $raw): array
    {
        $lines = $this->lines($this->reader->cleanOutput($raw));
        $headerIdx = $this->findHeaderIndex($lines, 'ONU-ID', 'Description');
        $header = $lines[$headerIdx];
        $descStart = $this->colPos($header, 'Description');
        $authStart = $this->colPos($header, 'Authflag');

        $rows = [];
        for ($i = $headerIdx + 1, $n = count($lines); $i < $n; $i++) {
            $line = $lines[$i];
            if (!str_starts_with($line, 'EPON')) {
                continue;
            }
            $spacePos = strpos($line, ' ');
            $key = $spacePos === false ? trim($line) : substr($line, 0, $spacePos);
            [$desc, $type] = $this->splitDescriptionAndType(rtrim($this->slice($line, $descStart, $authStart)));
            $rows[$key] = ['description' => $desc, 'type' => $type];
        }

        return $rows;
    }

    /** @return array<string, list<string>> */
    public function parseMacAddressTable(string $raw): array
    {
        $map = [];
        foreach ($this->lines($this->reader->cleanOutput($raw)) as $line) {
            if (preg_match('/^\s*\d+\s+\d+\s+([0-9a-fA-F:]{17})\s+(EPON0\/\d+)\s+(\d+)\s+\d+/', $line, $m) !== 1) {
                continue;
            }
            $key = $m[2] . ':' . (int) $m[3];
            $mac = strtolower($m[1]);
            if (!isset($map[$key])) {
                $map[$key] = [];
            }
            if (!in_array($mac, $map[$key], true)) {
                $map[$key][] = $mac;
            }
        }
        return $map;
    }

    /** @return array{mode: string, pvid: ?int, pri: ?int} */
    public function parseEthVlan(string $raw): array
    {
        foreach ($this->lines($this->reader->cleanOutput($raw)) as $line) {
            if (preg_match('/^\s*\d+\s+(Tag|Transparent)\s+(\S+)\s+(\S+)/i', $line, $m) === 1) {
                if (strtolower($m[1]) === 'transparent') {
                    return ['mode' => 'transparent', 'pvid' => null, 'pri' => null];
                }
                return [
                    'mode' => 'tag',
                    'pvid' => is_numeric($m[2]) ? (int) $m[2] : null,
                    'pri' => is_numeric($m[3]) ? (int) $m[3] : null,
                ];
            }
        }
        throw new RuntimeException('Unable to parse ONU VLAN output.');
    }

    public function parseRtt(string $raw): ?int
    {
        $cleaned = $this->reader->cleanOutput($raw);
        if (preg_match('/RTT\s*(?:\(TQ\))?\s*[:=]\s*(\d+)/i', $cleaned, $m) === 1) {
            return (int) $m[1];
        }
        if (preg_match('/^\s*\d+\s+(\d+)\s*$/m', $cleaned, $m) === 1) {
            return (int) $m[1];
        }
        return null;
    }

    /** @return array{temp_c: ?float, volt_v: ?float, bias_ma: ?float, tx_dbm: ?float, rx_dbm: ?float} */
    public function parseLiveOpmDiag(string $raw): array
    {
        $cleaned = $this->reader->cleanOutput($raw);
        $result = ['temp_c' => null, 'volt_v' => null, 'bias_ma' => null, 'tx_dbm' => null, 'rx_dbm' => null];
        $patterns = [
            'temp_c' => ['/Temperature[^:]*:\s*(-?\d+(?:\.\d+)?)/i'],
            'volt_v' => ['/Voltage[^:]*:\s*(-?\d+(?:\.\d+)?)/i'],
            'bias_ma' => ['/Bias[^:]*:\s*(-?\d+(?:\.\d+)?)/i'],
            'tx_dbm' => ['/TX\s*Power[^:\n]*:[^\n]*\((-?\d+(?:\.\d+)?)\s*dBm\)/i', '/TX\s*Power[^:\n]*:\s*(-?\d+(?:\.\d+)?)/i'],
            'rx_dbm' => ['/RX\s*Power[^:\n]*:[^\n]*\((-?\d+(?:\.\d+)?)\s*dBm\)/i', '/RX\s*Power[^:\n]*:\s*(-?\d+(?:\.\d+)?)/i'],
        ];
        foreach ($patterns as $field => $regexes) {
            foreach ($regexes as $regex) {
                if (preg_match($regex, $cleaned, $m) === 1) {
                    $result[$field] = (float) $m[1];
                    break;
                }
            }
        }
        return $result;
    }

    /** @return array{model: string, sw_version: string, hw_version: string, serial: string, uptime: string, mem_usage_pct: ?int, mem_total_mb: ?int, mem_used_mb: ?int} */
    public function parseSystemInfo(string $verRaw, string $timeRaw, string $memRaw): array
    {
        $ver = $this->parseVersion($verRaw);
        $timeClean = $this->reader->cleanOutput($timeRaw);
        $memClean = $this->reader->cleanOutput($memRaw);

        $parts = [];
        if (preg_match('/(\d+)\s*Day/i', $timeClean, $m) === 1 && (int) $m[1] > 0) {
            $parts[] = ((int) $m[1]) . 'd';
        }
        if (preg_match('/(\d+)\s*Hour/i', $timeClean, $m) === 1 && ((int) $m[1] > 0 || $parts !== [])) {
            $parts[] = ((int) $m[1]) . 'h';
        }
        if (preg_match('/(\d+)\s*Min/i', $timeClean, $m) === 1 && ((int) $m[1] > 0 || $parts !== [])) {
            $parts[] = ((int) $m[1]) . 'm';
        }

        $totalKb = preg_match('/MemTotal:\s*(\d+)\s*kB/i', $memClean, $m) === 1 ? (int) $m[1] : null;
        $freeKb = preg_match('/MemFree:\s*(\d+)\s*kB/i', $memClean, $m) === 1 ? (int) $m[1] : null;
        $pct = preg_match('/Current Memory Usage:\s*(\d+)%/i', $memClean, $m) === 1 ? (int) $m[1] : null;
        if ($pct === null && $totalKb !== null && $totalKb > 0 && $freeKb !== null) {
            $pct = (int) round((($totalKb - $freeKb) / $totalKb) * 100);
        }

        return [
            'model' => $ver['model'],
            'sw_version' => $ver['sw_version'],
            'hw_version' => $ver['hw_version'],
            'serial' => $ver['serial'],
            'uptime' => $parts !== [] ? implode(' ', $parts) : 'N/A',
            'mem_usage_pct' => $pct,
            'mem_total_mb' => $totalKb !== null ? (int) round($totalKb / 1024) : null,
            'mem_used_mb' => ($totalKb !== null && $freeKb !== null) ? (int) round(($totalKb - $freeKb) / 1024) : null,
        ];
    }

    /** @return array{pon: int, onu_id: int} */
    public function parseOnuId(string $token): array
    {
        if (preg_match('/^EPON0\/(\d+):(\d+)$/', trim($token), $m) !== 1) {
            throw new RuntimeException("Invalid ONU-ID token: {$token}");
        }
        return ['pon' => (int) $m[1], 'onu_id' => (int) $m[2]];
    }

    public function parseAliveTime(string $value): int
    {
        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === 'N/A') {
            return 0;
        }
        $days = 0;
        $timePart = $trimmed;
        if (preg_match('/^(\d+)\s+(\d+:\d{2}:\d{2})$/', $trimmed, $m) === 1) {
            $days = (int) $m[1];
            $timePart = $m[2];
        }
        if (preg_match('/^(\d+):(\d{2}):(\d{2})$/', $timePart, $m) !== 1) {
            throw new RuntimeException("Invalid AliveTime format: {$value}");
        }
        return ($days * 86400) + ((int) $m[1] * 3600) + ((int) $m[2] * 60) + (int) $m[3];
    }

    /** @return array{0: ?string, 1: ?string} */
    private function splitDescriptionAndType(string $raw): array
    {
        if ($raw === '') {
            return [null, null];
        }
        if (preg_match('/^(.+?)\s+(N\/A|[1-8][A-Za-z0-9+]+)$/', $raw, $m) === 1) {
            return [$this->nullableField($m[1]), $this->nullableField($m[2])];
        }
        if (preg_match(self::TYPE_SUFFIX_REGEX, $raw, $m, PREG_OFFSET_CAPTURE) === 1) {
            return [$this->nullableField(substr($raw, 0, $m[1][1])), $this->nullableField($m[1][0])];
        }
        return [$this->nullableField($raw), null];
    }

    private function nullableField(string $value): ?string
    {
        $trimmed = trim($value);
        return ($trimmed === '' || $trimmed === 'N/A') ? null : $trimmed;
    }

    /** @return list<string> */
    private function lines(string $text): array
    {
        return $text === '' ? [] : explode("\n", $text);
    }

    /** @param list<string> $lines */
    private function findHeaderIndex(array $lines, string $firstCol, string $secondCol): int
    {
        foreach ($lines as $idx => $line) {
            if (str_contains($line, $firstCol) && str_contains($line, $secondCol)) {
                return $idx;
            }
        }
        throw new RuntimeException("Header containing '{$firstCol}' and '{$secondCol}' not found.");
    }

    private function colPos(string $header, string $needle, int $offset = 0): int
    {
        $pos = strpos($header, $needle, $offset);
        if ($pos === false) {
            throw new RuntimeException("Column '{$needle}' not found in header.");
        }
        return $pos;
    }

    private function slice(string $line, int $start, int $end): string
    {
        return $start >= strlen($line) ? '' : substr($line, $start, $end - $start);
    }
}

final class EponVsolDriver
{
    public function __construct(
        private readonly EponTransport $transport,
        private readonly EponVsolParser $parser = new EponVsolParser(),
        public readonly string $family = 'vsol_1601e'
    ) {
    }

    /** @return array{model: string, sw_version: string, hw_version: string, serial: string} */
    public function identify(): array
    {
        return $this->parser->parseVersion($this->transport->exec('show version'));
    }

    /** @return list<array<string, mixed>> */
    public function fetchSnapshot(): array
    {
        $this->transport->exec('terminal length 0');
        $this->transport->exec('configure terminal');
        try {
            $status = $this->parser->parseStatusAll($this->transport->exec('show onu status all'));
            $basic = $this->parser->parseBasicInfoAll($this->transport->exec('show onu basic-info all'));
            $auth = $this->parser->parseAuthInfoAll($this->transport->exec('show onu auth-info all'));

            $ponsSeen = [];
            foreach ($status as $row) {
                $ponsSeen[$row['pon']] = true;
            }
            $macTable = [];
            foreach (array_keys($ponsSeen) as $pon) {
                if ($pon < 1 || $pon > 4) {
                    continue;
                }
                $this->transport->exec(sprintf('interface epon 0/%d', $pon));
                try {
                    foreach ($this->parser->parseMacAddressTable($this->transport->exec('show pon mac-address-table')) as $k => $macs) {
                        $macTable[$k] = $macs;
                    }
                } finally {
                    $this->transport->exec('exit');
                }
            }
        } finally {
            $this->transport->exec('exit');
        }

        $merged = [];
        foreach ($status as $key => $row) {
            $conn = $macTable[$key] ?? [];
            $merged[] = array_merge(
                $row,
                [
                    'connected_macs' => $conn !== [] ? implode(', ', $conn) : null,
                    'connected_macs_norm' => $conn !== [] ? implode(',', array_map('epon_normalize_mac', $conn)) : null,
                ],
                $basic[$key] ?? ['vendor' => null, 'model' => null, 'hw_ver' => null, 'sw_ver' => null],
                ['temp_c' => null, 'volt_v' => null, 'bias_ma' => null, 'tx_dbm' => null, 'rx_dbm' => null],
                $auth[$key] ?? ['description' => null, 'type' => null]
            );
        }
        return $merged;
    }

    /** @return array{rtt_tq: ?int, opm_diag: array<string, ?float>, vlan: array{mode: string, pvid: ?int, pri: ?int}, connected_macs: list<string>} */
    public function fetchOnuLive(int $pon, int $onu): array
    {
        $this->assertPonAndOnu($pon, $onu);
        $this->transport->exec('configure terminal');
        $this->transport->exec(sprintf('interface epon 0/%d', $pon));
        try {
            $rttRaw = $this->transport->exec(sprintf('show onu %d rtt', $onu));
            $opmRaw = $this->transport->exec(sprintf('show onu %d ctc opm_diag', $onu));
            $vlanRaw = $this->transport->exec(sprintf('show onu %d ctc eth 1 vlan', $onu));
            $macRaw = $this->transport->exec(sprintf('show onu %d mac-address-table', $onu));
        } finally {
            $this->transport->exec('exit');
            $this->transport->exec('exit');
        }

        try {
            $vlan = $this->parser->parseEthVlan($vlanRaw);
        } catch (RuntimeException) {
            throw new RuntimeException('ONU did not respond to live query (offline or rebooting).');
        }

        $macMap = $this->parser->parseMacAddressTable($macRaw);
        return [
            'rtt_tq' => $this->parser->parseRtt($rttRaw),
            'opm_diag' => $this->parser->parseLiveOpmDiag($opmRaw),
            'vlan' => $vlan,
            'connected_macs' => $macMap[sprintf('EPON0/%d:%d', $pon, $onu)] ?? [],
        ];
    }

    /** @return array{mode: string, pvid: ?int, pri: ?int} */
    public function readOnuVlan(int $pon, int $onu): array
    {
        $this->assertPonAndOnu($pon, $onu);
        $this->transport->exec('configure terminal');
        $this->transport->exec(sprintf('interface epon 0/%d', $pon));
        try {
            $raw = $this->transport->exec(sprintf('show onu %d ctc eth 1 vlan', $onu));
        } finally {
            $this->transport->exec('exit');
            $this->transport->exec('exit');
        }
        return $this->parser->parseEthVlan($raw);
    }

    /** @return array{commands: list<string>, raw_output: string} */
    public function setOnuVlan(int $pon, int $onu, string $mode, ?int $vlan, int $pri): array
    {
        $this->assertPonAndOnu($pon, $onu);
        if ($mode !== 'tag' && $mode !== 'transparent') {
            throw new InvalidArgumentException("Invalid VLAN mode: {$mode}");
        }
        if ($mode === 'tag' && ($vlan === null || $vlan < 1 || $vlan > 4094)) {
            throw new InvalidArgumentException('Tag mode requires a VLAN ID between 1 and 4094.');
        }
        if ($pri < 0 || $pri > 7) {
            throw new InvalidArgumentException('Priority must be between 0 and 7.');
        }

        $commands = ['configure terminal', sprintf('interface epon 0/%d', $pon)];
        if ($mode === 'tag') {
            $commands[] = sprintf('onu %d ctc eth 1 vlan mode tag', $onu);
            $commands[] = sprintf('onu %d ctc eth 1 vlan pvid %d pri %d', $onu, (int) $vlan, $pri);
        } else {
            $commands[] = sprintf('onu %d ctc eth 1 vlan mode transparent', $onu);
        }
        $commands[] = 'exit';
        $commands[] = 'exit';

        $raw = [];
        foreach ($commands as $cmd) {
            $raw[] = $this->transport->exec($cmd);
        }
        return ['commands' => $commands, 'raw_output' => implode("\n", $raw)];
    }

    /** @return array{commands: list<string>, raw_output: string} */
    public function setOnuDescription(int $pon, int $onu, string $description): array
    {
        if (preg_match('/^[A-Za-z0-9._@-]{1,32}$/', $description) !== 1) {
            throw new InvalidArgumentException('Description must be 1-32 chars (A-Za-z0-9._@-; no spaces).');
        }
        return $this->runOnuCommand($pon, $onu, sprintf('onu %d description %s', $onu, $description));
    }

    /** @return array{commands: list<string>, raw_output: string} */
    public function rebootOnu(int $pon, int $onu): array
    {
        return $this->runOnuCommand($pon, $onu, sprintf('onu %d ctc reset', $onu));
    }

    /** @return array{commands: list<string>, raw_output: string} */
    public function clearOnuMac(int $pon, int $onu): array
    {
        return $this->runOnuCommand($pon, $onu, sprintf('onu %d mac-address-table clean', $onu));
    }

    /** @return array<string, mixed> */
    public function fetchSystemInfo(): array
    {
        $this->transport->exec('terminal length 0');
        $this->transport->exec('configure terminal');
        try {
            $ver = $this->transport->exec('show version');
            $time = $this->transport->exec('show sys running-time');
            $mem = $this->transport->exec('show sys mem');
        } finally {
            $this->transport->exec('exit');
        }
        return $this->parser->parseSystemInfo($ver, $time, $mem);
    }

    public function saveConfig(): void
    {
        $this->transport->exec('write');
    }

    public function close(): void
    {
        $this->transport->close();
    }

    /** @return array{commands: list<string>, raw_output: string} */
    private function runOnuCommand(int $pon, int $onu, string $onuCmd): array
    {
        $this->assertPonAndOnu($pon, $onu);
        $commands = ['configure terminal', sprintf('interface epon 0/%d', $pon), $onuCmd, 'exit', 'exit'];
        $raw = [];
        foreach ($commands as $cmd) {
            $raw[] = $this->transport->exec($cmd);
        }
        return ['commands' => $commands, 'raw_output' => implode("\n", $raw)];
    }

    private function assertPonAndOnu(int $pon, int $onu): void
    {
        if ($pon < 1 || $pon > 4) {
            throw new InvalidArgumentException("PON must be 1..4, got {$pon}");
        }
        if ($onu < 1 || $onu > 255) {
            throw new InvalidArgumentException("ONU must be 1..255, got {$onu}");
        }
    }
}

function epon_driver_for_olt(array $olt, bool $readOnly = true, ?EponTransport $overrideTransport = null): EponVsolDriver
{
    if ($overrideTransport !== null) {
        $base = $overrideTransport;
    } else {
        $base = new EponTelnetTransport(
            (string) $olt['host'],
            (int) ($olt['port'] ?? 23),
            (string) $olt['username'],
            epon_decrypt((string) $olt['password_enc']),
            isset($olt['enable_enc']) && $olt['enable_enc'] !== '' ? epon_decrypt((string) $olt['enable_enc']) : null
        );
    }

    $transport = $readOnly ? new EponReadOnlyTransport($base) : $base;
    $model = strtoupper((string) ($olt['model'] ?? ''));
    $family = (str_contains($model, '1600D') || str_contains($model, 'EPON-OLT')) ? 'vsol_1600d' : 'vsol_1601e';

    return new EponVsolDriver($transport, new EponVsolParser(), $family);
}
