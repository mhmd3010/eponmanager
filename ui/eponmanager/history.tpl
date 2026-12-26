{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('Traffic History')}</h3>
        <div class="box-tools pull-right">
            {if $olt_id > 0}
                <form method="post" action="{$_url}plugin/eponmanager_history&olt_id={$olt_id}" style="display:inline">
                    <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                    <input type="hidden" name="action" value="poll">
                    <button type="submit" class="btn btn-xs btn-primary">
                        <i class="fa fa-refresh" aria-hidden="true"></i> {Lang::T('Poll Now')}
                    </button>
                </form>
            {/if}
        </div>
    </div>
    <div class="box-body">
        <form method="get" action="{$_url}plugin/eponmanager_history" class="row" style="margin-bottom:12px;">
            <input type="hidden" name="_route" value="plugin/eponmanager_history">
            <input type="hidden" name="range" value="{$range|escape}">
            <div class="col-xs-12 col-sm-4 form-group" style="margin-bottom:8px;">
                <label for="hist-olt">{Lang::T('OLT')}</label>
                <select id="hist-olt" name="olt_id" class="form-control" onchange="this.form.submit()">
                    {foreach $olts as $o}
                        <option value="{$o.id}" {if $o.id eq $olt_id}selected{/if}>{$o.name|escape}</option>
                    {/foreach}
                </select>
            </div>
            <div class="col-xs-12 col-sm-4 form-group" style="margin-bottom:8px;">
                <label for="hist-port">{Lang::T('Port')}</label>
                <select id="hist-port" name="port" class="form-control" onchange="this.form.submit()">
                    {foreach $ports as $p}
                        <option value="{$p|escape}" {if $p eq $port_name}selected{/if}>{$p|escape}</option>
                    {foreachelse}
                        <option value="">{Lang::T('No samples yet')}</option>
                    {/foreach}
                </select>
            </div>
            <div class="col-xs-12 col-sm-4 form-group" style="margin-bottom:8px;">
                <label>{Lang::T('Range')}</label>
                <div class="btn-group btn-group-justified" role="group" aria-label="{Lang::T('Range')}">
                    <a href="{$_url}plugin/eponmanager_history&olt_id={$olt_id}&port={$port_name|escape:'url'}&range=24h" class="btn btn-default{if $range eq '24h'} active btn-primary{/if}">24h</a>
                    <a href="{$_url}plugin/eponmanager_history&olt_id={$olt_id}&port={$port_name|escape:'url'}&range=7d" class="btn btn-default{if $range eq '7d'} active btn-primary{/if}">7d</a>
                    <a href="{$_url}plugin/eponmanager_history&olt_id={$olt_id}&port={$port_name|escape:'url'}&range=30d" class="btn btn-default{if $range eq '30d'} active btn-primary{/if}">30d</a>
                </div>
            </div>
        </form>

        <div class="row text-center" style="margin-bottom:12px;">
            <div class="col-xs-6 col-sm-3">
                <div class="well well-sm" style="margin-bottom:8px;">
                    <small class="text-muted">Avg RX</small><br>
                    <strong class="epon-num text-success">{$stats.avg_rx}</strong>
                </div>
            </div>
            <div class="col-xs-6 col-sm-3">
                <div class="well well-sm" style="margin-bottom:8px;">
                    <small class="text-muted">Peak RX</small><br>
                    <strong class="epon-num text-success">{$stats.peak_rx}</strong>
                </div>
            </div>
            <div class="col-xs-6 col-sm-3">
                <div class="well well-sm" style="margin-bottom:8px;">
                    <small class="text-muted">Avg TX</small><br>
                    <strong class="epon-num text-primary">{$stats.avg_tx}</strong>
                </div>
            </div>
            <div class="col-xs-6 col-sm-3">
                <div class="well well-sm" style="margin-bottom:8px;">
                    <small class="text-muted">Peak TX</small><br>
                    <strong class="epon-num text-primary">{$stats.peak_tx}</strong>
                </div>
            </div>
        </div>

        <div id="epon-hist-chart-wrap" style="position:relative; width:100%; overflow:hidden;">
            <svg id="epon-hist-svg" viewBox="0 0 800 260" style="width:100%; height:auto; display:block;" role="img" aria-label="Traffic rate chart"></svg>
            <div id="epon-hist-tip" style="display:none; position:absolute; pointer-events:none; background:rgba(30,41,59,0.94); color:#fff; padding:6px 9px; border-radius:4px; font-size:12px; line-height:1.4; white-space:nowrap; z-index:5;"></div>
        </div>
        {if $stats.count > 0}
            <p class="text-right text-muted" style="margin:6px 0 0; font-size:12px;">
                <span style="color:#00a65a;">&#9632;</span> RX &nbsp;
                <span style="color:#3c8dbc;">&#9632;</span> TX &nbsp;|&nbsp;
                {$stats.source} &nbsp;({$stats.count} samples)
            </p>
        {/if}
    </div>
</div>

{if $recent_rows}
<div class="box box-default">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('Recent Samples')}</h3>
    </div>
    <div class="box-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead>
                    <tr>
                        <th>{Lang::T('Time')}</th>
                        <th class="text-right">{Lang::T('RX Rate')}</th>
                        <th class="text-right">{Lang::T('TX Rate')}</th>
                        <th class="text-right">{Lang::T('RX Total')}</th>
                        <th class="text-right">{Lang::T('TX Total')}</th>
                        <th>{Lang::T('Source')}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $recent_rows as $r}
                        <tr>
                            <td class="epon-num">{$r.recorded_at|escape}</td>
                            <td class="epon-num text-right text-success">{$r.rx_rate|escape}</td>
                            <td class="epon-num text-right text-primary">{$r.tx_rate|escape}</td>
                            <td class="epon-num text-right">{$r.rx_total|escape}</td>
                            <td class="epon-num text-right">{$r.tx_total|escape}</td>
                            <td><span class="label label-default">{$r.source|escape}</span></td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </div>
</div>
{/if}

<script>
(function () {
    var points = {$points_json};
{literal}
    var svg = document.getElementById('epon-hist-svg');
    var tip = document.getElementById('epon-hist-tip');
    var wrap = document.getElementById('epon-hist-chart-wrap');
    if (!svg) return;

    var W = 800, H = 260;
    var padL = 62, padR = 16, padT = 18, padB = 34;
    var plotW = W - padL - padR, plotH = H - padT - padB;

    function fmtRate(bps) {
        if (bps === null || bps === undefined) return '—';
        if (bps >= 1e9) return (bps / 1e9).toFixed(2) + ' Gbps';
        if (bps >= 1e6) return (bps / 1e6).toFixed(2) + ' Mbps';
        if (bps >= 1e3) return (bps / 1e3).toFixed(1) + ' Kbps';
        return Math.round(bps) + ' bps';
    }

    function el(tag, attrs, text) {
        var node = document.createElementNS('http://www.w3.org/2000/svg', tag);
        if (attrs) {
            for (var k in attrs) node.setAttribute(k, attrs[k]);
        }
        if (text !== undefined) node.textContent = text;
        return node;
    }

    var valid = points.filter(function (p) { return p.rx_bps !== null || p.tx_bps !== null; });
    if (valid.length === 0) {
        svg.appendChild(el('text', {
            x: W / 2, y: H / 2, 'text-anchor': 'middle', fill: '#777', 'font-size': 14
        }, 'No traffic rate samples yet. Click "Poll Now" twice (or wait for cron).'));
        return;
    }

    var maxV = 1000;
    for (var i = 0; i < points.length; i++) {
        if (points[i].rx_bps !== null && points[i].rx_bps > maxV) maxV = points[i].rx_bps;
        if (points[i].tx_bps !== null && points[i].tx_bps > maxV) maxV = points[i].tx_bps;
    }
    maxV = maxV * 1.12;

    var n = points.length;
    var xAt = function (idx) { return n === 1 ? padL + plotW / 2 : padL + (idx / (n - 1)) * plotW; };
    var yAt = function (v) { return padT + plotH - (v / maxV) * plotH; };

    // Grid lines
    for (var g = 0; g <= 4; g++) {
        var val = (maxV / 4) * g;
        var gy = yAt(val);
        svg.appendChild(el('line', { x1: padL, y1: gy, x2: W - padR, y2: gy, stroke: '#e5e7eb', 'stroke-width': 1 }));
        svg.appendChild(el('text', {
            x: padL - 6, y: gy + 4, 'text-anchor': 'end', fill: '#6b7280', 'font-size': 11
        }, fmtRate(val)));
    }

    // X-axis labels
    var xSteps = Math.min(6, n);
    for (var s = 0; s < xSteps; s++) {
        var xi = xSteps === 1 ? 0 : Math.round((s / (xSteps - 1)) * (n - 1));
        svg.appendChild(el('text', {
            x: xAt(xi), y: H - 10, 'text-anchor': 'middle', fill: '#6b7280', 'font-size': 11
        }, points[xi].label));
    }

    function buildPath(key) {
        var d = '';
        var open = false;
        for (var i = 0; i < n; i++) {
            var v = points[i][key];
            if (v === null || v === undefined) { open = false; continue; }
            d += (open ? ' L ' : ' M ') + xAt(i).toFixed(1) + ' ' + yAt(v).toFixed(1);
            open = true;
        }
        return d.trim();
    }

    var rxD = buildPath('rx_bps');
    var txD = buildPath('tx_bps');
    if (rxD) svg.appendChild(el('path', { d: rxD, fill: 'none', stroke: '#00a65a', 'stroke-width': 2 }));
    if (txD) svg.appendChild(el('path', { d: txD, fill: 'none', stroke: '#3c8dbc', 'stroke-width': 2 }));

    var cross = el('line', { x1: 0, y1: padT, x2: 0, y2: padT + plotH, stroke: '#9ca3af', 'stroke-width': 1, 'stroke-dasharray': '3,3', visibility: 'hidden' });
    var dotRx = el('circle', { r: 4, fill: '#00a65a', stroke: '#fff', 'stroke-width': 1.5, visibility: 'hidden' });
    var dotTx = el('circle', { r: 4, fill: '#3c8dbc', stroke: '#fff', 'stroke-width': 1.5, visibility: 'hidden' });
    svg.appendChild(cross);
    svg.appendChild(dotRx);
    svg.appendChild(dotTx);

    function showAt(clientX) {
        var rect = svg.getBoundingClientRect();
        var sx = ((clientX - rect.left) / rect.width) * W;
        var ratio = Math.max(0, Math.min(1, (sx - padL) / plotW));
        var idx = n === 1 ? 0 : Math.round(ratio * (n - 1));
        var p = points[idx];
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

    svg.addEventListener('mousemove', function (e) { showAt(e.clientX); });
    svg.addEventListener('touchmove', function (e) { if (e.touches[0]) showAt(e.touches[0].clientX); }, { passive: true });
    svg.addEventListener('mouseleave', hide);
    svg.addEventListener('touchend', hide);
})();
{/literal}
</script>

</div>
{include file="sections/footer.tpl"}
