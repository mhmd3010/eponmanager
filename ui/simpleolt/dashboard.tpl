{include file="sections/header.tpl"}
{include file=$simpleolt_nav_tpl}

<div class="row">
    <div class="col-lg-3 col-xs-6">
        <div class="small-box bg-aqua">
            <div class="inner">
                <h3 class="simpleolt-num">{$stats.total|default:0}</h3>
                <p>{Lang::T('Total ONUs')}</p>
            </div>
            <div class="icon"><i class="ion ion-network" aria-hidden="true"></i></div>
            <a href="{$_url}plugin/simpleolt_onus" class="small-box-footer">{Lang::T('Search ONUs')} <i class="fa fa-arrow-circle-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-xs-6">
        <div class="small-box bg-green">
            <div class="inner">
                <h3 class="simpleolt-num">{$stats.online_count|default:0}</h3>
                <p>{Lang::T('Online')}</p>
            </div>
            <div class="icon"><i class="fa fa-check-circle" aria-hidden="true"></i></div>
            <a href="{$_url}plugin/simpleolt_onus&status=online" class="small-box-footer">{Lang::T('View online')} <i class="fa fa-arrow-circle-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-xs-6">
        <div class="small-box bg-red">
            <div class="inner">
                <h3 class="simpleolt-num">{$stats.offline_count|default:0}</h3>
                <p>{Lang::T('Offline')}</p>
            </div>
            <div class="icon"><i class="fa fa-times-circle" aria-hidden="true"></i></div>
            <a href="{$_url}plugin/simpleolt_onus&status=offline" class="small-box-footer">{Lang::T('View offline')} <i class="fa fa-arrow-circle-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-xs-6">
        <div class="small-box bg-yellow">
            <div class="inner">
                <h3 class="simpleolt-num">{$simpleolt_open_alerts|default:0}</h3>
                <p>{Lang::T('Open Alerts')}</p>
            </div>
            <div class="icon"><i class="fa fa-bell" aria-hidden="true"></i></div>
            <a href="{$_url}plugin/simpleolt_alerts" class="small-box-footer">{Lang::T('View alerts')} <i class="fa fa-arrow-circle-right" aria-hidden="true"></i></a>
        </div>
    </div>
</div>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('OLT Devices')}</h3>
        {if $simpleolt_is_admin}
            <div class="box-tools pull-right">
                <a href="{$_url}plugin/simpleolt_olts" class="btn btn-sm btn-primary">{Lang::T('OLTs')}</a>
            </div>
        {/if}
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>{Lang::T('Name')}</th>
                    <th>{Lang::T('Model')}</th>
                    <th>{Lang::T('Status')}</th>
                    <th class="text-right">{Lang::T('ONUs')}</th>
                    <th>{Lang::T('Last Sync')}</th>
                    {if $simpleolt_is_admin}<th class="text-right">{Lang::T('Actions')}</th>{/if}
                </tr>
            </thead>
            <tbody>
                {foreach $olts as $olt}
                    <tr>
                        <td class="simpleolt-olt-info-trigger" style="cursor:pointer"><strong>{$olt.name|escape}</strong></td>
                        <td class="simpleolt-olt-info-trigger" style="cursor:pointer">{$olt.model|default:'—'|escape}</td>
                        <td>
                            {if $olt.status eq 'ok'}
                                <span class="label label-success"><i class="fa fa-check" aria-hidden="true"></i> OK</span>
                            {elseif $olt.status eq 'error'}
                                <span class="label label-danger"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Error</span>
                            {else}
                                <span class="label label-default"><i class="fa fa-circle-o" aria-hidden="true"></i> Unknown</span>
                            {/if}
                        </td>
                        <td class="text-right simpleolt-num">
                            <span class="label label-success">{$olt.onu_online|default:0}</span>
                            <span class="label label-danger">{$olt.onu_offline|default:0}</span>
                        </td>
                        <td class="simpleolt-num">{$olt.last_sync_ago}{if $olt.last_sync_at} <small class="text-muted">({$olt.last_sync_at})</small>{/if}</td>
                        {if $simpleolt_is_admin}
                            <td class="text-right" style="white-space:nowrap">
                                <button type="button" class="btn btn-xs btn-default simpleolt-olt-info-btn" data-id="{$olt.id}" data-name="{$olt.name|escape}">
                                    {Lang::T('Info')}
                                </button>
                                <a href="{$_url}plugin/simpleolt_onus&olt_id={$olt.id}" class="btn btn-xs btn-default">
                                    {Lang::T('ONUs')}
                                </a>
                                <form method="post" action="{$_url}plugin/simpleolt_sync" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="{$simpleolt_csrf}">
                                    <input type="hidden" name="olt_id" value="{$olt.id}">
                                    <button type="submit" class="btn btn-xs btn-default">
                                        <i class="fa fa-refresh" aria-hidden="true"></i> {Lang::T('Sync Now')}
                                    </button>
                                </form>
                            </td>
                        {/if}
                    </tr>
                {foreachelse}
                    <tr><td colspan="6" class="text-center text-muted">{Lang::T('No OLT devices configured yet.')}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
</div>

{if $recent_events}
<div class="box box-danger">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('Critical Alerts')}</h3>
        <div class="box-tools pull-right">
            <a href="{$_url}plugin/simpleolt_alerts" class="btn btn-xs btn-default">{Lang::T('View All')}</a>
        </div>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-condensed">
            <tbody>
                {foreach $recent_events as $ev}
                    <tr>
                        <td class="simpleolt-num" style="white-space:nowrap">{$ev.ts}</td>
                        <td>
                            {if $ev.severity eq 'critical'}
                                <span class="label label-danger">Critical</span>
                            {elseif $ev.severity eq 'warning'}
                                <span class="label label-warning">Warning</span>
                            {else}
                                <span class="label label-info">Info</span>
                            {/if}
                        </td>
                        <td>{$ev.olt_name|default:'—'|escape}</td>
                        <td>{$ev.message|escape}</td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
</div>
{/if}

{if $simpleolt_is_admin}
<div class="modal fade" id="simpleolt-olt-info-modal" tabindex="-1" role="dialog" aria-labelledby="simpleolt-olt-info-title">
    <div class="modal-dialog" role="document" style="max-width:440px; width:auto; margin:16px auto;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="{Lang::T('Close')}"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="simpleolt-olt-info-title">{Lang::T('OLT Info')}</h4>
            </div>
            <div class="modal-body" id="simpleolt-olt-info-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">{Lang::T('Close')}</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var infoUrl = '{$_url}plugin/simpleolt_olts';
    var csrf = '{$simpleolt_csrf|escape:'javascript'}';
    function esc(v) {
        return String(v == null || v === '' ? '—' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    document.querySelectorAll('.simpleolt-olt-info-trigger').forEach(function (cell) {
        cell.addEventListener('click', function () {
            var tr = cell.closest('tr');
            var infoBtn = tr ? tr.querySelector('.simpleolt-olt-info-btn') : null;
            if (infoBtn) infoBtn.click();
        });
    });
    document.querySelectorAll('.simpleolt-olt-info-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-id');
            var name = btn.getAttribute('data-name') || 'OLT';
            var title = document.getElementById('simpleolt-olt-info-title');
            var body = document.getElementById('simpleolt-olt-info-body');
            title.textContent = name;
            body.innerHTML = '<p class="text-muted text-center" style="margin:12px 0"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Loading…</p>';
            if (window.jQuery && jQuery.fn.modal) {
                jQuery('#simpleolt-olt-info-modal').modal('show');
            }
            var fd = new FormData();
            fd.append('csrf_token', csrf);
            fd.append('action', 'info_json');
            fd.append('id', id);
            fetch(infoUrl, { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res.ok) {
                        body.innerHTML = '<div class="alert alert-danger" style="margin:0">' + esc(res.error || 'Failed to load OLT info.') + '</div>';
                        return;
                    }
                    var d = res.info || {};
                    var memHtml = '—';
                    if (d.mem_usage_pct != null) {
                        var cls = d.mem_usage_pct >= 85 ? 'progress-bar-danger' : (d.mem_usage_pct >= 70 ? 'progress-bar-warning' : 'progress-bar-success');
                        var extra = (d.mem_used_mb != null && d.mem_total_mb != null) ? ' <span class="text-muted">(' + esc(d.mem_used_mb) + ' / ' + esc(d.mem_total_mb) + ' MB)</span>' : '';
                        memHtml = '<strong>' + esc(d.mem_usage_pct) + '%</strong>' + extra +
                            '<div class="progress progress-xs" style="margin:6px 0 0"><div class="progress-bar ' + cls + '" style="width:' + Number(d.mem_usage_pct) + '%"></div></div>';
                    }
                    var ponHtml = '';
                    var pons = Array.isArray(res.pons) ? res.pons : [];
                    if (pons.length) {
                        var cards = pons.map(function (p) {
                            var url = '{$_url}plugin/simpleolt_onus&olt_id=' + encodeURIComponent(res.olt_id) + '&pon=' + encodeURIComponent(p.pon);
                            var desc = p.description ? ' <span class="text-muted" style="font-weight:400">' + esc(p.description) + '</span>' : '';
                            var total = (Number(p.online) || 0) + (Number(p.offline) || 0);
                            return '<a href="' + url + '" class="btn btn-default btn-sm" style="display:flex; justify-content:space-between; align-items:center; width:100%; text-align:left; padding:7px 10px;">' +
                                '<span class="simpleolt-num" style="font-weight:700; min-width:0; overflow:hidden; text-overflow:ellipsis;">PON ' + esc(p.pon) + desc + '</span>' +
                                '<span class="simpleolt-num" style="white-space:nowrap; margin-left:8px"><span class="text-green"><strong>' + esc(p.online) + '</strong></span> / <span class="text-red"><strong>' + esc(p.offline) + '</strong></span> <small class="text-muted">(' + total + ')</small></span>' +
                                '</a>';
                        }).join('');
                        ponHtml = '<div style="display:flex; flex-direction:column; gap:6px; margin-top:12px;">' + cards + '</div>';
                    }
                    body.innerHTML =
                        '<table class="table table-condensed" style="margin:0">' +
                        '<tbody>' +
                        '<tr><th style="width:125px; border-top:0">Model</th><td style="border-top:0">' + esc(d.model) + '</td></tr>' +
                        '<tr><th>Serial Number</th><td class="simpleolt-mono">' + esc(d.serial) + '</td></tr>' +
                        '<tr><th>HW Version</th><td class="simpleolt-num">' + esc(d.hw_version) + '</td></tr>' +
                        '<tr><th>SW Version</th><td class="simpleolt-num">' + esc(d.sw_version) + '</td></tr>' +
                        '<tr><th>Uptime</th><td class="simpleolt-num">' + esc(d.uptime) + '</td></tr>' +
                        '<tr><th>Memory</th><td class="simpleolt-num">' + memHtml + '</td></tr>' +
                        '</tbody></table>' + ponHtml;
                })
                .catch(function () {
                    body.innerHTML = '<div class="alert alert-danger" style="margin:0">Request failed.</div>';
                });
        });
    });
})();
</script>
{/if}

</div>
{include file="sections/footer.tpl"}
