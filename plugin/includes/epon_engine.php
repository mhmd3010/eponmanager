<?php

/**
 *  Bismillahir Rahmanir Rahim
 *
 *  PHP Mikrotik Billing (https://github.com/hotspotbilling/phpnuxbill/)
 *  by https://t.me/ibnux
 *
 *  EPONManager Plugin by Mahmud
 *  GitHub: https://github.com/mhmd3010
 *  Telegram: https://t.me/mhmd_3010
 **/

if (!defined('EPON_MANAGER_VERSION')) {
    return;
}

final class EponAlertsEngine
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function evaluateAfterSync(int $oltId, bool $syncOk, ?DateTimeImmutable $now = null): void
    {
        $ts = $now ?? new DateTimeImmutable();
        $nowStr = $ts->format('Y-m-d H:i:s');

        $this->evaluateReachability($oltId, $syncOk, $nowStr);
        if (!$syncOk) {
            return;
        }

        $onus = $this->loadActiveOnus($oltId);
        $suppressed = $this->evaluatePonOutages($oltId, $onus, $nowStr);

        foreach ($onus as $onu) {
            $dbId = (int) $onu['id'];
            $pon = (int) $onu['pon'];
            $onuNum = (int) $onu['onu_id'];
            $status = (string) $onu['status'];
            $rx = $onu['rx_dbm'] === null ? null : (float) $onu['rx_dbm'];
            $color = epon_signal_color($rx);

            $offStreak = (int) ($onu['offline_streak'] ?? 0);
            $rxRedStreak = (int) ($onu['rx_red_streak'] ?? 0);
            $rxOkStreak = (int) ($onu['rx_ok_streak'] ?? 0);

            if ($status === 'offline') {
                $offStreak++;
                if ($offStreak >= 2 && !isset($suppressed[$dbId])) {
                    $this->openOnce(
                        $nowStr, 'onu_offline', 'warning', $oltId, $pon, $onuNum,
                        "olt:{$oltId}:onu:{$pon}:{$onuNum}:offline",
                        sprintf('PON %d ONU %d (%s) offline', $pon, $onuNum, (string) $onu['mac'])
                    );
                }
            } else {
                if ($offStreak >= 2) {
                    $this->resolveGroup($nowStr, "olt:{$oltId}:onu:{$pon}:{$onuNum}:offline");
                    $this->createEvent(
                        $nowStr, 'onu_online', 'info', $oltId, $pon, $onuNum, null,
                        sprintf('PON %d ONU %d (%s) back online', $pon, $onuNum, (string) $onu['mac'])
                    );
                }
                $offStreak = 0;
            }

            if ($status === 'online' && $color === 'red') {
                $rxRedStreak++;
                $rxOkStreak = 0;
                if ($rxRedStreak >= 2) {
                    $this->openOnce(
                        $nowStr, 'rx_red', 'warning', $oltId, $pon, $onuNum,
                        "olt:{$oltId}:onu:{$pon}:{$onuNum}:rx_red",
                        sprintf('PON %d ONU %d Rx power red (%.2f dBm)', $pon, $onuNum, (float) $rx)
                    );
                }
            } elseif ($status === 'online') {
                $rxRedStreak = 0;
                $rxOkStreak++;
                $rxKey = "olt:{$oltId}:onu:{$pon}:{$onuNum}:rx_red";
                if ($rxOkStreak >= 2 && $this->hasOpenGroup($rxKey)) {
                    $this->resolveGroup($nowStr, $rxKey);
                    $this->createEvent(
                        $nowStr, 'rx_recovered', 'info', $oltId, $pon, $onuNum, null,
                        sprintf('PON %d ONU %d Rx power recovered (%.2f dBm)', $pon, $onuNum, (float) ($rx ?? 0.0))
                    );
                }
            } else {
                $rxRedStreak = 0;
                $rxOkStreak = 0;
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO tbl_epon_onu_alert_state (onu_id, offline_streak, rx_red_streak, rx_ok_streak)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE offline_streak = VALUES(offline_streak),
                                         rx_red_streak = VALUES(rx_red_streak),
                                         rx_ok_streak = VALUES(rx_ok_streak)'
            );
            $stmt->execute([$dbId, $offStreak, $rxRedStreak, $rxOkStreak]);
        }
    }

    /** @param list<array<string, mixed>> $onus @return array<int, true> */
    private function evaluatePonOutages(int $oltId, array $onus, string $nowStr): array
    {
        $byPon = [];
        foreach ($onus as $onu) {
            $byPon[(int) $onu['pon']][] = $onu;
        }

        $suppressed = [];
        foreach ($byPon as $pon => $ponOnus) {
            $threshold = max(5, (int) ceil(count($ponOnus) * 0.30));
            $deregList = [];
            foreach ($ponOnus as $onu) {
                if ($onu['status'] === 'offline' && is_string($onu['last_dereg_at']) && $onu['last_dereg_at'] !== '') {
                    $t = strtotime($onu['last_dereg_at']);
                    if ($t !== false) {
                        $deregList[] = ['onu' => $onu, 'ts' => $t];
                    }
                }
            }
            if (count($deregList) < $threshold) {
                continue;
            }

            usort($deregList, static fn (array $a, array $b): int => $a['ts'] <=> $b['ts']);
            $best = [];
            $n = count($deregList);
            for ($i = 0; $i < $n; $i++) {
                $cluster = [];
                $start = $deregList[$i]['ts'];
                for ($j = $i; $j < $n && ($deregList[$j]['ts'] - $start) <= 180; $j++) {
                    $cluster[] = $deregList[$j];
                }
                if (count($cluster) > count($best)) {
                    $best = $cluster;
                }
            }
            if (count($best) < $threshold) {
                continue;
            }

            $earliest = $best[0]['ts'];
            $reasons = [];
            foreach ($best as $item) {
                $suppressed[(int) $item['onu']['id']] = true;
                $r = (string) ($item['onu']['last_dereg_reason'] ?? 'Unknown');
                $reasons[$r] = ($reasons[$r] ?? 0) + 1;
            }
            arsort($reasons);
            $parts = [];
            foreach ($reasons as $r => $cnt) {
                $parts[] = "{$r}: {$cnt}";
            }

            $this->openOnce(
                $nowStr, 'pon_outage', 'critical', $oltId, $pon, null,
                "olt:{$oltId}:pon:{$pon}:outage:" . date('YmdHi', $earliest),
                sprintf('PON %d: %d ONUs offline since %s (%s)', $pon, count($best), date('H:i', $earliest), implode(', ', $parts))
            );
        }

        return $suppressed;
    }

    private function evaluateReachability(int $oltId, bool $syncOk, string $nowStr): void
    {
        $key = "olt:{$oltId}:unreachable";
        if ($syncOk) {
            $this->resolveGroup($nowStr, $key);
            return;
        }
        $stmt = $this->pdo->prepare('SELECT ok FROM tbl_epon_sync_runs WHERE olt_id = ? ORDER BY id DESC LIMIT 2');
        $stmt->execute([$oltId]);
        $runs = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (count($runs) >= 2 && (int) $runs[0] === 0 && (int) $runs[1] === 0) {
            $this->openOnce($nowStr, 'olt_unreachable', 'critical', $oltId, null, null, $key, "OLT #{$oltId} unreachable (2 failed syncs)");
        }
    }

    /** @return list<array<string, mixed>> */
    private function loadActiveOnus(int $oltId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.id, o.pon, o.onu_id, o.mac, o.status, o.rx_dbm, o.last_dereg_at, o.last_dereg_reason,
                    s.offline_streak, s.rx_red_streak, s.rx_ok_streak
             FROM tbl_epon_onus o
             LEFT JOIN tbl_epon_onu_alert_state s ON s.onu_id = o.id
             WHERE o.olt_id = ? AND o.missing_since IS NULL'
        );
        $stmt->execute([$oltId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function hasOpenGroup(string $groupKey): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM tbl_epon_events WHERE group_key = ? AND resolved_at IS NULL LIMIT 1');
        $stmt->execute([$groupKey]);
        return $stmt->fetchColumn() !== false;
    }

    private function openOnce(string $ts, string $type, string $severity, int $oltId, ?int $pon, ?int $onuId, string $groupKey, string $message): void
    {
        if (!$this->hasOpenGroup($groupKey)) {
            $this->createEvent($ts, $type, $severity, $oltId, $pon, $onuId, $groupKey, $message);
        }
    }

    private function createEvent(string $ts, string $type, string $severity, int $oltId, ?int $pon, ?int $onuId, ?string $groupKey, string $message): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tbl_epon_events (ts, type, severity, olt_id, pon, onu_id, group_key, message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$ts, $type, $severity, $oltId, $pon, $onuId, $groupKey, $message]);
    }

    private function resolveGroup(string $ts, string $groupKey): void
    {
        $stmt = $this->pdo->prepare('UPDATE tbl_epon_events SET resolved_at = ? WHERE group_key = ? AND resolved_at IS NULL');
        $stmt->execute([$ts, $groupKey]);
    }
}

final class EponSyncWorker
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ?EponAlertsEngine $alerts = null
    ) {
    }

    /** @return array{ok: bool, rows: int, error: ?string, skipped?: bool} */
    public function syncOlt(int $oltId, EponVsolDriver $driver, ?DateTimeImmutable $now = null): array
    {
        $alerts = $this->alerts ?? new EponAlertsEngine($this->pdo);

        try {
            return epon_with_lock($oltId, function () use ($oltId, $driver, $now, $alerts): array {
                $startedAt = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
                try {
                    $snapshot = $driver->fetchSnapshot();
                    $count = count($snapshot);
                    $prevActive = $this->countActiveOnus($oltId);

                    if ($prevActive > 0 && $count < ($prevActive * 0.5)) {
                        throw new RuntimeException("Snapshot count dropped by >50% ({$count} vs previous {$prevActive}); aborting.");
                    }

                    $finishedAt = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
                    $this->applySnapshot($oltId, $snapshot, $finishedAt);
                    $this->refreshIdentity($oltId, $driver);
                    $this->recordRun($oltId, $startedAt, $finishedAt, true, $count, null);
                    $alerts->evaluateAfterSync($oltId, true, $now);

                    return ['ok' => true, 'rows' => $count, 'error' => null];
                } catch (Throwable $e) {
                    $finishedAt = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
                    $this->recordRun($oltId, $startedAt, $finishedAt, false, 0, $e->getMessage());
                    $alerts->evaluateAfterSync($oltId, false, $now);

                    return ['ok' => false, 'rows' => 0, 'error' => $e->getMessage()];
                } finally {
                    $driver->close();
                }
            }, true);
        } catch (EponLockBusyException) {
            $driver->close();
            return ['ok' => false, 'skipped' => true, 'rows' => 0, 'error' => 'Sync already in progress for this OLT.'];
        }
    }

    /** @param list<array<string, mixed>> $snapshot */
    private function applySnapshot(int $oltId, array $snapshot, string $nowStr): void
    {
        $existing = [];
        $stmt = $this->pdo->prepare('SELECT * FROM tbl_epon_onus WHERE olt_id = ?');
        $stmt->execute([$oltId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $existing[$row['pon'] . ':' . $row['onu_id']] = $row;
        }

        $seen = [];
        $this->pdo->beginTransaction();
        try {
            foreach ($snapshot as $row) {
                $key = ((int) $row['pon']) . ':' . ((int) $row['onu_id']);
                $seen[$key] = true;
                $prev = $existing[$key] ?? null;

                if ($prev === null) {
                    $dbId = $this->insertOnu($oltId, $row, $nowStr);
                    $this->insertMetric($dbId, $nowStr, (string) $row['status'], $row['rx_dbm'], $row['tx_dbm'], (int) $row['distance_m']);
                    continue;
                }

                $dbId = (int) $prev['id'];
                if ($this->rowChanged($prev, $row)) {
                    $this->updateOnu($dbId, $row, $nowStr);
                } else {
                    $this->pdo->prepare('UPDATE tbl_epon_onus SET last_seen = ? WHERE id = ?')->execute([$nowStr, $dbId]);
                }

                if ($this->shouldRecordMetric($dbId, $prev, $row, $nowStr)) {
                    $this->insertMetric($dbId, $nowStr, (string) $row['status'], $row['rx_dbm'], $row['tx_dbm'], (int) $row['distance_m']);
                }
            }

            foreach ($existing as $key => $prev) {
                if (!isset($seen[$key]) && $prev['missing_since'] === null) {
                    $this->pdo->prepare('UPDATE tbl_epon_onus SET missing_since = ? WHERE id = ?')
                        ->execute([$nowStr, (int) $prev['id']]);
                }
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function countActiveOnus(int $oltId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM tbl_epon_onus WHERE olt_id = ? AND missing_since IS NULL');
        $stmt->execute([$oltId]);
        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $row */
    private function insertOnu(int $oltId, array $row, string $nowStr): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tbl_epon_onus (
                olt_id, pon, onu_id, mac, mac_norm, connected_macs, connected_macs_norm,
                status, distance_m, uptime_sec, last_reg_at, last_dereg_at, last_dereg_reason,
                vendor, model, hw_ver, sw_ver, description, type,
                rx_dbm, tx_dbm, temp_c, volt_v, bias_ma, first_seen, last_seen, missing_since
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)'
        );
        $stmt->execute([
            $oltId, $row['pon'], $row['onu_id'],
            epon_utf8_nn((string) $row['mac']), epon_utf8_nn((string) $row['mac_norm']),
            epon_utf8($row['connected_macs'] ?? null), epon_utf8($row['connected_macs_norm'] ?? null),
            epon_utf8_nn((string) $row['status']), (int) $row['distance_m'], (int) $row['uptime_sec'],
            $this->mysqlDt($row['last_reg_at'] ?? null), $this->mysqlDt($row['last_dereg_at'] ?? null),
            epon_utf8($row['last_dereg_reason'] ?? null),
            epon_utf8($row['vendor'] ?? null), epon_utf8($row['model'] ?? null),
            epon_utf8($row['hw_ver'] ?? null), epon_utf8($row['sw_ver'] ?? null),
            epon_utf8($row['description'] ?? null), epon_utf8($row['type'] ?? null),
            $row['rx_dbm'], $row['tx_dbm'], $row['temp_c'], $row['volt_v'], $row['bias_ma'],
            $nowStr, $nowStr,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $row */
    private function updateOnu(int $dbId, array $row, string $nowStr): void
    {
        $statusVal = epon_utf8_nn((string) $row['status']);
        $stmt = $this->pdo->prepare(
            'UPDATE tbl_epon_onus SET
                mac = ?, mac_norm = ?, connected_macs = ?, connected_macs_norm = ?, status = ?,
                distance_m = CASE WHEN ? > 0 THEN ? ELSE distance_m END, uptime_sec = ?,
                last_reg_at = ?, last_dereg_at = ?, last_dereg_reason = ?,
                vendor = ?, model = ?, hw_ver = ?, sw_ver = ?, description = ?, type = ?,
                rx_dbm = CASE WHEN ? = "online" THEN COALESCE(?, rx_dbm) ELSE ? END,
                tx_dbm = CASE WHEN ? = "online" THEN COALESCE(?, tx_dbm) ELSE ? END,
                temp_c = CASE WHEN ? = "online" THEN COALESCE(?, temp_c) ELSE ? END,
                volt_v = CASE WHEN ? = "online" THEN COALESCE(?, volt_v) ELSE ? END,
                bias_ma = CASE WHEN ? = "online" THEN COALESCE(?, bias_ma) ELSE ? END,
                last_seen = ?, missing_since = NULL
            WHERE id = ?'
        );
        $stmt->execute([
            epon_utf8_nn((string) $row['mac']), epon_utf8_nn((string) $row['mac_norm']),
            epon_utf8($row['connected_macs'] ?? null), epon_utf8($row['connected_macs_norm'] ?? null),
            $statusVal, (int) $row['distance_m'], (int) $row['distance_m'], (int) $row['uptime_sec'],
            $this->mysqlDt($row['last_reg_at'] ?? null), $this->mysqlDt($row['last_dereg_at'] ?? null),
            epon_utf8($row['last_dereg_reason'] ?? null),
            epon_utf8($row['vendor'] ?? null), epon_utf8($row['model'] ?? null),
            epon_utf8($row['hw_ver'] ?? null), epon_utf8($row['sw_ver'] ?? null),
            epon_utf8($row['description'] ?? null), epon_utf8($row['type'] ?? null),
            $statusVal, $row['rx_dbm'], $row['rx_dbm'],
            $statusVal, $row['tx_dbm'], $row['tx_dbm'],
            $statusVal, $row['temp_c'], $row['temp_c'],
            $statusVal, $row['volt_v'], $row['volt_v'],
            $statusVal, $row['bias_ma'], $row['bias_ma'],
            $nowStr, $dbId,
        ]);
    }

    /** @param array<string, mixed> $prev @param array<string, mixed> $row */
    private function rowChanged(array $prev, array $row): bool
    {
        if ($prev['missing_since'] !== null) {
            return true;
        }
        foreach (['mac', 'mac_norm', 'connected_macs', 'connected_macs_norm', 'status', 'last_dereg_reason', 'vendor', 'model', 'hw_ver', 'sw_ver', 'description', 'type'] as $f) {
            if (($prev[$f] ?? null) !== ($row[$f] ?? null)) {
                return true;
            }
        }
        foreach (['last_reg_at', 'last_dereg_at'] as $f) {
            if (($prev[$f] ?? null) !== $this->mysqlDt($row[$f] ?? null)) {
                return true;
            }
        }
        if (((int) $row['distance_m'] > 0 && (int) $prev['distance_m'] !== (int) $row['distance_m']) || (int) $prev['uptime_sec'] !== (int) $row['uptime_sec']) {
            return true;
        }
        foreach (['rx_dbm', 'tx_dbm', 'temp_c', 'volt_v', 'bias_ma'] as $f) {
            $a = $prev[$f] === null ? null : (float) $prev[$f];
            $b = $row[$f] === null ? null : (float) $row[$f];
            if ($row['status'] === 'online' && $b === null) {
                continue;
            }
            if ($a !== $b) {
                return true;
            }
        }
        return false;
    }

    /** @param array<string, mixed> $prev @param array<string, mixed> $row */
    private function shouldRecordMetric(int $onuDbId, array $prev, array $row, string $nowStr): bool
    {
        if ($prev['status'] !== $row['status']) {
            return true;
        }
        $prevRx = $prev['rx_dbm'] === null ? null : (float) $prev['rx_dbm'];
        $currRx = $row['rx_dbm'] === null ? null : (float) $row['rx_dbm'];
        if (($prevRx === null) !== ($currRx === null)) {
            return true;
        }
        if ($prevRx !== null && $currRx !== null && abs($currRx - $prevRx) > 1.0) {
            return true;
        }
        $stmt = $this->pdo->prepare('SELECT MAX(ts) FROM tbl_epon_onu_metrics WHERE onu_id = ?');
        $stmt->execute([$onuDbId]);
        $lastTs = $stmt->fetchColumn();
        return !is_string($lastTs) || $lastTs === '' || (strtotime($nowStr) - strtotime($lastTs)) >= 3600;
    }

    private function insertMetric(int $onuDbId, string $ts, string $status, mixed $rx, mixed $tx, int $dist): void
    {
        $this->pdo->prepare('INSERT INTO tbl_epon_onu_metrics (onu_id, ts, status, rx_dbm, tx_dbm, distance_m) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$onuDbId, $ts, $status, $rx, $tx, $dist]);
    }

    private function refreshIdentity(int $oltId, EponVsolDriver $driver): void
    {
        try {
            $id = $driver->identify();
        } catch (Throwable) {
            return;
        }
        $model = trim(epon_utf8_nn($id['model']));
        $sw = trim(epon_utf8_nn($id['sw_version']));
        if ($model !== '' || $sw !== '') {
            $this->pdo->prepare('UPDATE tbl_epon_olts SET model = COALESCE(NULLIF(?, ""), model), sw_version = COALESCE(NULLIF(?, ""), sw_version) WHERE id = ?')
                ->execute([$model, $sw, $oltId]);
        }
    }

    private function recordRun(int $oltId, string $start, string $finish, bool $ok, int $rows, ?string $error): void
    {
        $this->pdo->prepare('INSERT INTO tbl_epon_sync_runs (olt_id, started_at, finished_at, ok, `rows`, error) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$oltId, $start, $finish, $ok ? 1 : 0, $rows, epon_utf8($error)]);
        $this->pdo->prepare('UPDATE tbl_epon_olts SET last_sync_at = ?, status = ? WHERE id = ?')
            ->execute([$finish, $ok ? 'ok' : 'error', $oltId]);
    }

    private function mysqlDt(mixed $value): ?string
    {
        return (is_string($value) && $value !== '') ? str_replace('/', '-', $value) : null;
    }
}

final class EponOnuActions
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ?EponTransport $overrideTransport = null
    ) {
    }

    /** @return array{ok: bool, audit_id: int, error?: string} */
    public function changeVlan(int $onuDbId, int $ispId, int $userId, string $username, string $ip): array
    {
        $onu = $this->loadOnu($onuDbId);
        $ispStmt = $this->pdo->prepare('SELECT * FROM tbl_epon_isps WHERE id = ? AND enabled = 1 LIMIT 1');
        $ispStmt->execute([$ispId]);
        $isp = $ispStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($isp)) {
            throw new InvalidArgumentException('ISP / VLAN profile not found or disabled.');
        }
        if ($isp['olt_id'] !== null && (int) $isp['olt_id'] !== (int) $onu['olt_id']) {
            throw new InvalidArgumentException('VLAN profile belongs to a different OLT.');
        }

        $target = [
            'mode' => (string) $isp['mode'],
            'pvid' => $isp['mode'] === 'tag' ? (int) $isp['vlan_id'] : null,
            'pri' => $isp['mode'] === 'tag' ? (int) $isp['pri'] : null,
        ];

        return $this->applyVlan($onu, $target, $ispId, 'change_vlan', $userId, $username, $ip);
    }

    /** @return array{ok: bool, audit_id: int, error?: string} */
    public function updateDescription(int $onuDbId, string $description, int $userId, string $username, string $ip): array
    {
        $clean = trim($description);
        if (preg_match('/^[A-Za-z0-9._@-]{1,32}$/', $clean) !== 1) {
            throw new InvalidArgumentException('Description must be 1-32 chars (A-Za-z0-9._@-; no spaces).');
        }
        $onu = $this->loadOnu($onuDbId);

        return $this->runLocked($onu, 'change_description', $userId, $username, $ip, function (EponVsolDriver $d) use ($onu, $onuDbId, $clean): array {
            $res = $d->setOnuDescription((int) $onu['pon'], (int) $onu['onu_id'], $clean);
            $d->saveConfig();
            $res['commands'][] = 'write';
            $this->pdo->prepare('UPDATE tbl_epon_onus SET description = ? WHERE id = ?')->execute([$clean, $onuDbId]);
            return $res + ['before' => ['description' => $onu['description']], 'after' => ['description' => $clean]];
        });
    }

    /** @return array{ok: bool, audit_id: int, error?: string} */
    public function rebootOnu(int $onuDbId, int $userId, string $username, string $ip): array
    {
        $onu = $this->loadOnu($onuDbId);
        return $this->runLocked($onu, 'onu_reboot', $userId, $username, $ip, static fn (EponVsolDriver $d): array => $d->rebootOnu((int) $onu['pon'], (int) $onu['onu_id']));
    }

    /** @return array{ok: bool, audit_id: int, error?: string} */
    public function clearOnuMac(int $onuDbId, int $userId, string $username, string $ip): array
    {
        $onu = $this->loadOnu($onuDbId);
        return $this->runLocked($onu, 'onu_clear_mac', $userId, $username, $ip, static fn (EponVsolDriver $d): array => $d->clearOnuMac((int) $onu['pon'], (int) $onu['onu_id']));
    }

    /** @param array<string, mixed> $onu @param array{mode: string, pvid: ?int, pri: ?int} $target @return array{ok: bool, audit_id: int, error?: string} */
    private function applyVlan(array $onu, array $target, ?int $ispId, string $action, int $userId, string $username, string $ip): array
    {
        $oltId = (int) $onu['olt_id'];
        $pon = (int) $onu['pon'];
        $onuNum = (int) $onu['onu_id'];
        $dbId = (int) $onu['id'];

        return epon_with_lock($oltId, function () use ($onu, $oltId, $pon, $onuNum, $dbId, $target, $ispId, $action, $userId, $username, $ip): array {
            $driver = epon_driver_for_olt($onu, false, $this->overrideTransport);
            $commands = [];
            $raw = [];
            $result = 'ok';
            $error = null;
            $before = ['mode' => null, 'pvid' => null, 'pri' => null];
            $after = $before;

            try {
                $before = $driver->readOnuVlan($pon, $onuNum);
                if ($this->vlanEquals($before, $target)) {
                    throw new InvalidArgumentException('Target VLAN matches current ONU VLAN configuration.');
                }

                $write = $driver->setOnuVlan($pon, $onuNum, $target['mode'], $target['pvid'], $target['pri'] ?? 1);
                $commands = $write['commands'];
                $raw[] = $write['raw_output'];

                $verified = $driver->readOnuVlan($pon, $onuNum);
                if (!$this->vlanEquals($verified, $target)) {
                    $result = 'failed';
                    $error = 'VLAN verification failed; auto-restored previous config.';
                    $restore = $driver->setOnuVlan($pon, $onuNum, $before['mode'], $before['pvid'], $before['pri'] ?? 1);
                    $commands = array_merge($commands, $restore['commands']);
                    $raw[] = $restore['raw_output'];
                    $after = $before;
                } else {
                    $driver->saveConfig();
                    $commands[] = 'write';
                    $after = $verified;
                    $this->pdo->prepare('UPDATE tbl_epon_onus SET vlan_mode = ?, pvid = ?, pri = ?, isp_id = ?, vlan_checked_at = ? WHERE id = ?')
                        ->execute([$verified['mode'], $verified['pvid'], $verified['pri'], $ispId, date('Y-m-d H:i:s'), $dbId]);
                }
            } catch (Throwable $e) {
                $result = 'failed';
                $error = $e->getMessage();
            } finally {
                $driver->close();
            }

            $auditId = epon_audit_log(
                $this->pdo, $userId, $username, $ip, $action, $result,
                $oltId, $pon, $onuNum, (string) $onu['mac'],
                $before, $after, $commands, implode("\n", $raw), $error
            );

            return $result === 'ok'
                ? ['ok' => true, 'audit_id' => $auditId]
                : ['ok' => false, 'audit_id' => $auditId, 'error' => $error ?? 'Change failed.'];
        });
    }

    /** @param array<string, mixed> $onu @param callable(EponVsolDriver): array<string, mixed> $fn @return array{ok: bool, audit_id: int, error?: string} */
    private function runLocked(array $onu, string $action, int $userId, string $username, string $ip, callable $fn): array
    {
        $oltId = (int) $onu['olt_id'];
        return epon_with_lock($oltId, function () use ($onu, $oltId, $action, $userId, $username, $ip, $fn): array {
            $driver = epon_driver_for_olt($onu, false, $this->overrideTransport);
            $commands = [];
            $raw = '';
            $before = null;
            $after = null;
            $result = 'ok';
            $error = null;

            try {
                $res = $fn($driver);
                $commands = $res['commands'] ?? [];
                $raw = (string) ($res['raw_output'] ?? '');
                $before = $res['before'] ?? null;
                $after = $res['after'] ?? null;
            } catch (Throwable $e) {
                $result = 'failed';
                $error = $e->getMessage();
            } finally {
                $driver->close();
            }

            $auditId = epon_audit_log(
                $this->pdo, $userId, $username, $ip, $action, $result,
                $oltId, (int) $onu['pon'], (int) $onu['onu_id'], (string) $onu['mac'],
                $before, $after, $commands, $raw, $error
            );

            return $result === 'ok'
                ? ['ok' => true, 'audit_id' => $auditId]
                : ['ok' => false, 'audit_id' => $auditId, 'error' => $error ?? 'Action failed.'];
        });
    }

    /** @return array<string, mixed> */
    private function loadOnu(int $onuDbId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, l.host, l.port, l.transport, l.username, l.password_enc, l.enable_enc, l.model AS olt_model
             FROM tbl_epon_onus o
             JOIN tbl_epon_olts l ON l.id = o.olt_id
             WHERE o.id = ? LIMIT 1'
        );
        $stmt->execute([$onuDbId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw new InvalidArgumentException('ONU not found.');
        }
        if ($row['missing_since'] !== null) {
            throw new InvalidArgumentException('Cannot perform action on a missing ONU.');
        }
        return $row;
    }

    /** @param array{mode: ?string, pvid: ?int, pri: ?int} $a @param array{mode: string, pvid: ?int, pri: ?int} $b */
    private function vlanEquals(array $a, array $b): bool
    {
        if ($a['mode'] !== $b['mode']) {
            return false;
        }
        return $a['mode'] === 'transparent' || ($a['pvid'] === $b['pvid'] && $a['pri'] === $b['pri']);
    }
}
