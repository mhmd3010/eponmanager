{include file="sections/header.tpl"}
{include file=$simpleolt_nav_tpl}

{if $ports_error}
    <div class="alert alert-warning" role="alert">
        <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
        {Lang::T('Failed to fetch ports:')} {$ports_error|escape}
    </div>
{/if}

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('OLT Ports')}</h3>
        {if $olts}
            <div class="box-tools pull-right">
                <form method="get" action="{$_url}plugin/simpleolt_ports" style="display:flex; gap:6px; align-items:center;">
                    <input type="hidden" name="_route" value="plugin/simpleolt_ports">
                    <label for="ports-olt-select" class="sr-only">{Lang::T('OLT')}</label>
                    <select id="ports-olt-select" name="olt_id" class="form-control input-sm" onchange="this.form.submit()">
                        {foreach $olts as $o}
                            <option value="{$o.id}" {if $olt_filter eq $o.id}selected{/if}>{$o.name|escape}</option>
                        {/foreach}
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary simpleolt-btn-icon" style="white-space:nowrap">
                        <i class="fa fa-refresh" aria-hidden="true"></i>{Lang::T('Refresh')}
                    </button>
                </form>
            </div>
        {/if}
    </div>

    {if $ports}
        <div class="simpleolt-faceplate" role="region" aria-label="{Lang::T('OLT Port Faceplate')}">
            <div class="simpleolt-fp-brand">
                <span class="simpleolt-fp-name">{$selected_olt.name|escape}</span>
                {if $selected_olt.model}<span class="simpleolt-fp-model simpleolt-mono">{$selected_olt.model|escape}</span>{/if}
            </div>

            {assign var=has_pon value=false}
            {foreach $ports as $p}{if $p.type eq 'pon'}{assign var=has_pon value=true}{/if}{/foreach}
            {if $has_pon}
                <div class="simpleolt-fp-group">
                    <span class="simpleolt-fp-label">{Lang::T('PON')}</span>
                    <div class="simpleolt-fp-ports">
                        {foreach $ports as $p}
                            {if $p.type eq 'pon'}
                                {assign var=is_up value=(strtolower($p.state) eq 'up')}
                                <button type="button"
                                    class="simpleolt-fp-port {if $is_up}is-up{else}is-down{/if}"
                                    data-port="{$p|@json_encode|escape}"
                                    aria-label="{$p.port|escape} {if $is_up}Up{else}Down{/if}">
                                    <svg class="simpleolt-fp-jack" viewBox="0 0 28 22" fill="none" aria-hidden="true">
                                        <rect x="2" y="2" width="24" height="18" rx="2" fill="#0d1117" stroke="{if $is_up}#3fb950{else}#6e7681{/if}" stroke-width="1.5"/>
                                        <rect x="5" y="6" width="8" height="10" rx="1" fill="#161b22" stroke="#6e7681" stroke-width="1"/>
                                        <rect x="15" y="6" width="8" height="10" rx="1" fill="#161b22" stroke="#6e7681" stroke-width="1"/>
                                        <rect x="8" y="3" width="12" height="2" rx="1" fill="{if $is_up}#3fb950{else}#6e7681{/if}"/>
                                    </svg>
                                    <span class="simpleolt-fp-port-name simpleolt-mono">{$p.port|escape}</span>
                                </button>
                            {/if}
                        {/foreach}
                    </div>
                </div>
            {/if}

            {assign var=has_up value=false}
            {foreach $ports as $p}{if $p.type neq 'pon'}{assign var=has_up value=true}{/if}{/foreach}
            {if $has_up}
                <div class="simpleolt-fp-group">
                    <span class="simpleolt-fp-label">{Lang::T('GE / Uplink')}</span>
                    <div class="simpleolt-fp-ports">
                        {foreach $ports as $p}
                            {if $p.type neq 'pon'}
                                {assign var=is_up value=(strtolower($p.state) eq 'up')}
                                {assign var=is_sfp value=(stripos($p.media|default:'', 'sfp') !== false || stripos($p.media|default:'', 'fiber') !== false || stripos($p.media|default:'', 'combo') !== false)}
                                <button type="button"
                                    class="simpleolt-fp-port {if $is_up}is-up{else}is-down{/if}"
                                    data-port="{$p|@json_encode|escape}"
                                    aria-label="{$p.port|escape} {if $is_up}Up{else}Down{/if}">
                                    {if $is_sfp}
                                        <svg class="simpleolt-fp-jack" viewBox="0 0 28 22" fill="none" aria-hidden="true">
                                            <rect x="2" y="2" width="24" height="18" rx="2" fill="#0d1117" stroke="{if $is_up}#3fb950{else}#6e7681{/if}" stroke-width="1.5"/>
                                            <rect x="5" y="6" width="8" height="10" rx="1" fill="#161b22" stroke="#6e7681" stroke-width="1"/>
                                            <rect x="15" y="6" width="8" height="10" rx="1" fill="#161b22" stroke="#6e7681" stroke-width="1"/>
                                            <rect x="8" y="3" width="12" height="2" rx="1" fill="{if $is_up}#3fb950{else}#6e7681{/if}"/>
                                        </svg>
                                    {else}
                                        <svg class="simpleolt-fp-jack" viewBox="0 0 28 22" fill="none" aria-hidden="true">
                                            <path d="M4 3h20v13h-4v3H8v-3H4V3z" fill="#0d1117" stroke="{if $is_up}#3fb950{else}#6e7681{/if}" stroke-width="1.5" stroke-linejoin="round"/>
                                            <rect x="8" y="5" width="1.5" height="5" fill="{if $is_up}#d29922{else}#6e7681{/if}"/>
                                            <rect x="11" y="5" width="1.5" height="5" fill="{if $is_up}#d29922{else}#6e7681{/if}"/>
                                            <rect x="14" y="5" width="1.5" height="5" fill="{if $is_up}#d29922{else}#6e7681{/if}"/>
                                            <rect x="17" y="5" width="1.5" height="5" fill="{if $is_up}#d29922{else}#6e7681{/if}"/>
                                            <rect x="10" y="15" width="8" height="2.5" rx="0.5" fill="{if $is_up}#3fb950{else}#484f58{/if}"/>
                                        </svg>
                                    {/if}
                                    <span class="simpleolt-fp-port-name simpleolt-mono">{$p.port|escape}</span>
                                </button>
                            {/if}
                        {/foreach}
                    </div>
                </div>
            {/if}
        </div>
    {else}
        <div class="box-body text-center text-muted" style="padding:28px 16px">
            {if $olts}{Lang::T('No ports returned by OLT.')}{else}{Lang::T('No OLTs configured yet.')}{/if}
        </div>
    {/if}
</div>

<div id="simpleolt-port-panel" style="display:none;">
    <div class="row">
        <div class="col-md-5">
            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title simpleolt-mono" id="simpleolt-port-panel-title">{Lang::T('Port Details')}</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-xs btn-primary simpleolt-btn-icon" id="simpleolt-port-refresh-btn">
                            <i class="fa fa-refresh" aria-hidden="true"></i>{Lang::T('Refresh')}
                        </button>
                        <button type="button" class="btn btn-xs btn-default" id="simpleolt-port-close-btn" aria-label="{Lang::T('Close')}">
                            &times;
                        </button>
                    </div>
                </div>
                <div class="box-body" id="simpleolt-port-panel-body"></div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title">{Lang::T('Traffic History')}</h3>
                    <div class="box-tools pull-right">
                        <div class="btn-group btn-group-xs" id="simpleolt-hist-ranges" role="group" aria-label="{Lang::T('Range')}">
                            <button type="button" class="btn btn-primary" data-range="24h">24h</button>
                            <button type="button" class="btn btn-default" data-range="7d">7d</button>
                            <button type="button" class="btn btn-default" data-range="30d">30d</button>
                        </div>
                    </div>
                </div>
                <div class="box-body">
                    <div class="row text-center" style="margin-bottom:10px; margin-left:-6px; margin-right:-6px;">
                        <div class="col-xs-6 col-sm-3" style="padding-left:6px; padding-right:6px;">
                            <div class="well well-sm" style="margin-bottom:6px; padding:8px 4px;">
                                <small class="text-muted">Avg RX</small><br>
                                <strong class="simpleolt-num text-success" id="simpleolt-hist-avg-rx" style="font-size:12px; white-space:nowrap;">—</strong>
                            </div>
                        </div>
                        <div class="col-xs-6 col-sm-3" style="padding-left:6px; padding-right:6px;">
                            <div class="well well-sm" style="margin-bottom:6px; padding:8px 4px;">
                                <small class="text-muted">Peak RX</small><br>
                                <strong class="simpleolt-num text-success" id="simpleolt-hist-peak-rx" style="font-size:12px; white-space:nowrap;">—</strong>
                            </div>
                        </div>
                        <div class="col-xs-6 col-sm-3" style="padding-left:6px; padding-right:6px;">
                            <div class="well well-sm" style="margin-bottom:6px; padding:8px 4px;">
                                <small class="text-muted">Avg TX</small><br>
                                <strong class="simpleolt-num text-primary" id="simpleolt-hist-avg-tx" style="font-size:12px; white-space:nowrap;">—</strong>
                            </div>
                        </div>
                        <div class="col-xs-6 col-sm-3" style="padding-left:6px; padding-right:6px;">
                            <div class="well well-sm" style="margin-bottom:6px; padding:8px 4px;">
                                <small class="text-muted">Peak TX</small><br>
                                <strong class="simpleolt-num text-primary" id="simpleolt-hist-peak-tx" style="font-size:12px; white-space:nowrap;">—</strong>
                            </div>
                        </div>
                    </div>

                    <div id="simpleolt-hist-chart-wrap" style="position:relative; width:100%; overflow:hidden;">
                        <svg id="simpleolt-hist-svg" viewBox="0 0 800 240" style="width:100%; height:auto; display:block;" role="img" aria-label="Traffic rate chart"></svg>
                        <div id="simpleolt-hist-tip" style="display:none; position:absolute; pointer-events:none; background:rgba(30,41,59,0.94); color:#fff; padding:6px 9px; border-radius:4px; font-size:12px; line-height:1.4; white-space:nowrap; z-index:5;"></div>
                    </div>
                    <p class="text-right text-muted" style="margin:6px 0 0; font-size:12px;" id="simpleolt-hist-legend"></p>
                </div>
            </div>
        </div>
    </div>
</div>

{literal}
<style>
.simpleolt-fp-port.is-selected {
    outline: 2px solid #3c8dbc;
    outline-offset: 2px;
    border-radius: 4px;
}
</style>
<script>
(function () {
    var portsJsonUrl = '{/literal}{$_url}{literal}plugin/simpleolt_ports&format=json';
    var histJsonUrl = '{/literal}{$_url}{literal}plugin/simpleolt_ports&format=history';
    var panel = document.getElementById('simpleolt-port-panel');
    var refreshBtn = document.getElementById('simpleolt-port-refresh-btn');
    var closeBtn = document.getElementById('simpleolt-port-close-btn');
    var oltSelect = document.getElementById('ports-olt-select');
    var currentOltId = oltSelect ? oltSelect.value : '';
    var currentPortName = '';
    var currentRange = '24h';
    var currentBtnEl = null;
    var histPoints = [];

    function esc(v) {
        return String(v == null || v === '' ? '—' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function renderPortDetails(p) {
        var isUp = String(p.state || '').toLowerCase() === 'up';
        var title = document.getElementById('simpleolt-port-panel-title');
        var body = document.getElementById('simpleolt-port-panel-body');
        title.textContent = p.port || 'Port';
        var tagged = Array.isArray(p.tagged_vlans) && p.tagged_vlans.length ? p.tagged_vlans.join(', ') : '—';
        var untagged = Array.isArray(p.untagged_vlans) && p.untagged_vlans.length ? p.untagged_vlans.join(', ') : '—';
        body.innerHTML =
            '<table class="table table-condensed table-striped" style="margin:0"><tbody>' +
            '<tr><th style="width:136px; border-top:0">Type</th><td style="border-top:0">' + (p.type === 'pon' ? 'PON' : 'Uplink') + '</td></tr>' +
            '<tr><th>Status</th><td><strong class="' + (isUp ? 'text-green' : 'text-red') + '">' + (isUp ? 'Up' : 'Down') + '</strong></td></tr>' +
            '<tr><th>Description</th><td>' + esc(p.description) + '</td></tr>' +
            '<tr><th>Media</th><td>' + esc(p.media) + '</td></tr>' +
            '<tr><th>Speed / Duplex</th><td class="simpleolt-num">' + esc(p.speed) + (p.duplex ? ' / ' + esc(p.duplex) : '') + '</td></tr>' +
            '<tr><th>Link Type</th><td>' + esc(p.link_type) + '</td></tr>' +
            '<tr><th>PVID</th><td class="simpleolt-num">' + esc(p.pvid) + '</td></tr>' +
            '<tr><th>Tagged VLANs</th><td class="simpleolt-num">' + esc(tagged) + '</td></tr>' +
            '<tr><th>Untagged VLANs</th><td class="simpleolt-num">' + esc(untagged) + '</td></tr>' +
            '<tr><th>Live Rx / Tx</th><td class="simpleolt-num">' + esc(p.rx_rate) + ' / ' + esc(p.tx_rate) + '</td></tr>' +
            '<tr><th>Total Rx / Tx</th><td class="simpleolt-num">' + esc(p.rx_total) + ' / ' + esc(p.tx_total) + '</td></tr>' +
            '<tr><th>Errors (In/Out/CRC)</th><td class="simpleolt-num">' + esc(p.input_errors) + ' / ' + esc(p.output_errors) + ' / ' + esc(p.crc_errors) + '</td></tr>' +
            '</tbody></table>';
    }

    function fmtRate(bps) {
        if (bps === null || bps === undefined) return '—';
        if (bps >= 1e9) return (bps / 1e9).toFixed(2) + ' Gbps';
        if (bps >= 1e6) return (bps / 1e6).toFixed(2) + ' Mbps';
        if (bps >= 1e3) return (bps / 1e3).toFixed(1) + ' Kbps';
        return Math.round(bps) + ' bps';
    }

    function svgEl(tag, attrs, text) {
        var node = document.createElementNS('http://www.w3.org/2000/svg', tag);
        if (attrs) {
            for (var k in attrs) node.setAttribute(k, attrs[k]);
        }
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function fmtTick(unixSec, range) {
        var d = new Date(unixSec * 1000);
        var pad = function (x) { return x < 10 ? '0' + x : String(x); };
        if (range === '24h') return pad(d.getHours()) + ':' + pad(d.getMinutes());
        return pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    }

    function renderChart(points, stats, winStart, winEnd, range) {
        histPoints = points || [];
        document.getElementById('simpleolt-hist-avg-rx').textContent = (stats && stats.avg_rx) || '—';
        document.getElementById('simpleolt-hist-peak-rx').textContent = (stats && stats.peak_rx) || '—';
        document.getElementById('simpleolt-hist-avg-tx').textContent = (stats && stats.avg_tx) || '—';
        document.getElementById('simpleolt-hist-peak-tx').textContent = (stats && stats.peak_tx) || '—';

        var svg = document.getElementById('simpleolt-hist-svg');
        var tip = document.getElementById('simpleolt-hist-tip');
        var wrap = document.getElementById('simpleolt-hist-chart-wrap');
        var legend = document.getElementById('simpleolt-hist-legend');
        svg.textContent = '';
        tip.style.display = 'none';

        var isNarrow = wrap && wrap.clientWidth > 0 && wrap.clientWidth < 500;
        var W = isNarrow ? 420 : 800, H = isNarrow ? 220 : 240;
        var padL = isNarrow ? 74 : 82, padR = isNarrow ? 18 : 22, padT = 16, padB = isNarrow ? 30 : 32;
        var fontSize = isNarrow ? 12 : 11;
        var strokeW = isNarrow ? 2.2 : 2;
        var plotW = W - padL - padR, plotH = H - padT - padB;
        svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);

        var valid = histPoints.filter(function (p) { return p.rx_bps !== null || p.tx_bps !== null; });
        if (!valid.length) {
            legend.textContent = '';
            svg.appendChild(svgEl('text', {
                x: W / 2, y: H / 2, 'text-anchor': 'middle', fill: '#777', 'font-size': 14
            }, 'No traffic history samples yet.'));
            return;
        }

        legend.textContent = 'Samples: ' + ((stats && stats.count) || histPoints.length) + '  |  Green: RX  Blue: TX';

        var maxV = 1000;
        for (var i = 0; i < histPoints.length; i++) {
            if (histPoints[i].rx_bps !== null && histPoints[i].rx_bps > maxV) maxV = histPoints[i].rx_bps;
            if (histPoints[i].tx_bps !== null && histPoints[i].tx_bps > maxV) maxV = histPoints[i].tx_bps;
        }
        maxV *= 1.12;

        var n = histPoints.length;
        var wStart = (typeof winStart === 'number' && typeof winEnd === 'number' && winEnd > winStart) ? winStart : histPoints[0].t;
        var wEnd = (typeof winStart === 'number' && typeof winEnd === 'number' && winEnd > winStart) ? winEnd : histPoints[n - 1].t;
        var span = Math.max(1, wEnd - wStart);
        var xAt = function (idx) {
            var t = histPoints[idx].t;
            return padL + Math.max(0, Math.min(1, (t - wStart) / span)) * plotW;
        };
        var yAt = function (v) { return padT + plotH - (v / maxV) * plotH; };

        for (var g = 0; g <= 4; g++) {
            var val = (maxV / 4) * g;
            var gy = yAt(val);
            svg.appendChild(svgEl('line', { x1: padL, y1: gy, x2: W - padR, y2: gy, stroke: '#e5e7eb', 'stroke-width': 1 }));
            svg.appendChild(svgEl('text', { x: padL - 6, y: gy + 4, 'text-anchor': 'end', fill: '#6b7280', 'font-size': fontSize }, fmtRate(val)));
        }

        var xSteps = isNarrow ? 3 : 5;
        for (var s = 0; s <= xSteps; s++) {
            var tsTick = wStart + (s / xSteps) * span;
            var txTick = padL + (s / xSteps) * plotW;
            svg.appendChild(svgEl('text', { x: txTick, y: H - 10, 'text-anchor': 'middle', fill: '#6b7280', 'font-size': fontSize }, fmtTick(tsTick, range || currentRange)));
        }

        function buildPath(key) {
            var d = '', open = false;
            for (var i = 0; i < n; i++) {
                var v = histPoints[i][key];
                if (v === null || v === undefined) { open = false; continue; }
                d += (open ? ' L ' : ' M ') + xAt(i).toFixed(1) + ' ' + yAt(v).toFixed(1);
                open = true;
            }
            return d.trim();
        }

        var rxD = buildPath('rx_bps');
        var txD = buildPath('tx_bps');
        if (rxD) svg.appendChild(svgEl('path', { d: rxD, fill: 'none', stroke: '#00a65a', 'stroke-width': strokeW }));
        if (txD) svg.appendChild(svgEl('path', { d: txD, fill: 'none', stroke: '#3c8dbc', 'stroke-width': strokeW }));

        var cross = svgEl('line', { x1: 0, y1: padT, x2: 0, y2: padT + plotH, stroke: '#9ca3af', 'stroke-width': 1, 'stroke-dasharray': '3,3', visibility: 'hidden' });
        var dotRx = svgEl('circle', { r: 4, fill: '#00a65a', stroke: '#fff', 'stroke-width': 1.5, visibility: 'hidden' });
        var dotTx = svgEl('circle', { r: 4, fill: '#3c8dbc', stroke: '#fff', 'stroke-width': 1.5, visibility: 'hidden' });
        svg.appendChild(cross);
        svg.appendChild(dotRx);
        svg.appendChild(dotTx);

        function showAt(clientX) {
            var rect = svg.getBoundingClientRect();
            var sx = ((clientX - rect.left) / rect.width) * W;
            var idx = 0, bestDist = Infinity;
            for (var k = 0; k < n; k++) {
                var d = Math.abs(xAt(k) - sx);
                if (d < bestDist) { bestDist = d; idx = k; }
            }
            var p = histPoints[idx];
            var cx = xAt(idx);
            cross.setAttribute('x1', cx);
            cross.setAttribute('x2', cx);
            cross.setAttribute('visibility', 'visible');

            if (p.rx_bps !== null) {
                dotRx.setAttribute('cx', cx);
                dotRx.setAttribute('cy', yAt(p.rx_bps));
                dotRx.setAttribute('visibility', 'visible');
            } else {
                dotRx.setAttribute('visibility', 'hidden');
            }
            if (p.tx_bps !== null) {
                dotTx.setAttribute('cx', cx);
                dotTx.setAttribute('cy', yAt(p.tx_bps));
                dotTx.setAttribute('visibility', 'visible');
            } else {
                dotTx.setAttribute('visibility', 'hidden');
            }

            tip.textContent = '';
            var tsEl = document.createElement('strong');
            tsEl.textContent = p.ts;
            tip.appendChild(tsEl);
            tip.appendChild(document.createElement('br'));
            var rxLbl = document.createElement('span');
            rxLbl.style.color = '#4ade80';
            rxLbl.textContent = 'RX: ';
            tip.appendChild(rxLbl);
            tip.appendChild(document.createTextNode(p.rx_fmt));
            tip.appendChild(document.createElement('br'));
            var txLbl = document.createElement('span');
            txLbl.style.color = '#60a5fa';
            txLbl.textContent = 'TX: ';
            tip.appendChild(txLbl);
            tip.appendChild(document.createTextNode(p.tx_fmt));

            tip.style.display = 'block';
            var wrapRect = wrap.getBoundingClientRect();
            var px = (cx / W) * rect.width;
            var left = px + 12;
            if (left + tip.offsetWidth > wrapRect.width - 8) left = Math.max(4, px - tip.offsetWidth - 12);
            tip.style.left = left + 'px';
            tip.style.top = '10px';
        }

        function hide() {
            cross.setAttribute('visibility', 'hidden');
            dotRx.setAttribute('visibility', 'hidden');
            dotTx.setAttribute('visibility', 'hidden');
            tip.style.display = 'none';
        }

        svg.onmousemove = function (e) { showAt(e.clientX); };
        svg.ontouchmove = function (e) { if (e.touches[0]) showAt(e.touches[0].clientX); };
        svg.onmouseleave = hide;
        svg.ontouchend = hide;
    }

    function loadHistory() {
        if (!currentOltId || !currentPortName) return;
        var svg = document.getElementById('simpleolt-hist-svg');
        svg.textContent = '';
        svg.appendChild(svgEl('text', { x: 400, y: 120, 'text-anchor': 'middle', fill: '#777', 'font-size': 13 }, 'Loading…'));
        fetch(histJsonUrl + '&olt_id=' + encodeURIComponent(currentOltId) + '&port=' + encodeURIComponent(currentPortName) + '&range=' + encodeURIComponent(currentRange))
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.ok) {
                    renderChart(res.points || [], res.stats || {}, res.window_start, res.window_end, res.range);
                } else {
                    renderChart([], {}, null, null, currentRange);
                }
            })
            .catch(function () {
                renderChart([], {}, null, null, currentRange);
            });
    }

    document.querySelectorAll('.simpleolt-fp-port[data-port]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.simpleolt-fp-port.is-selected').forEach(function (b) { b.classList.remove('is-selected'); });
            btn.classList.add('is-selected');
            var p = {};
            try { p = JSON.parse(btn.getAttribute('data-port') || '{}'); } catch (e) {}
            currentPortName = p.port || '';
            currentBtnEl = btn;
            renderPortDetails(p);
            panel.style.display = '';
            loadHistory();
            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });

    document.querySelectorAll('#simpleolt-hist-ranges button[data-range]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            currentRange = btn.getAttribute('data-range') || '24h';
            document.querySelectorAll('#simpleolt-hist-ranges button[data-range]').forEach(function (b) {
                b.className = b === btn ? 'btn btn-primary' : 'btn btn-default';
            });
            loadHistory();
        });
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            panel.style.display = 'none';
            document.querySelectorAll('.simpleolt-fp-port.is-selected').forEach(function (b) { b.classList.remove('is-selected'); });
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            if (!currentOltId || !currentPortName) return;
            refreshBtn.disabled = true;
            var oldHtml = refreshBtn.innerHTML;
            refreshBtn.innerHTML = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i>';
            fetch(portsJsonUrl + '&olt_id=' + encodeURIComponent(currentOltId) + '&port=' + encodeURIComponent(currentPortName))
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.ok && res.port) {
                        renderPortDetails(res.port);
                        if (currentBtnEl) {
                            currentBtnEl.setAttribute('data-port', JSON.stringify(res.port));
                        }
                        loadHistory();
                    } else {
                        var body = document.getElementById('simpleolt-port-panel-body');
                        body.innerHTML = '<div class="alert alert-danger" style="margin:0">' + esc((res && res.error) || 'Failed to refresh port.') + '</div>';
                    }
                })
                .catch(function () {
                    var body = document.getElementById('simpleolt-port-panel-body');
                    body.innerHTML = '<div class="alert alert-danger" style="margin:0">Request failed.</div>';
                })
                .finally(function () {
                    refreshBtn.disabled = false;
                    refreshBtn.innerHTML = oldHtml;
                });
        });
    }
})();
</script>
{/literal}

</div>
{include file="sections/footer.tpl"}
