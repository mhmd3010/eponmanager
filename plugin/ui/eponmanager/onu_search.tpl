{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('ONUs')} <small class="epon-num text-muted">({$total_rows})</small></h3>
    </div>

    <form method="get" action="{$_url}plugin/eponmanager_onus" class="epon-filter-bar">
        <input type="hidden" name="_route" value="plugin/eponmanager_onus">
        <div class="form-group epon-filter-q">
            <label for="epon-q">{Lang::T('MAC or Description')}</label>
            <input id="epon-q" type="text" name="q" value="{$q|escape}" class="form-control epon-mono" placeholder="aabb, aa:bb:cc, or name" autocomplete="off">
        </div>
        <div class="form-group epon-filter-select">
            <label for="epon-olt">{Lang::T('OLT')}</label>
            <select id="epon-olt" name="olt_id" class="form-control">
                <option value="0">{Lang::T('All OLTs')}</option>
                {foreach $olts as $o}
                    <option value="{$o.id}" {if $olt_filter eq $o.id}selected{/if}>{$o.name|escape}</option>
                {/foreach}
            </select>
        </div>
        <div class="form-group epon-filter-select">
            <label for="epon-pon">{Lang::T('PON')}</label>
            <select id="epon-pon" name="pon" class="form-control">
                <option value="0">{Lang::T('All PONs')}</option>
                {foreach $pon_options as $po}
                    <option value="{$po.pon}" data-olt="{$po.olt_id}" {if $pon_filter eq $po.pon}selected{/if}>
                        PON {$po.pon}
                    </option>
                {/foreach}
            </select>
        </div>
        <div class="form-group epon-filter-select">
            <label for="epon-status">{Lang::T('Status')}</label>
            <select id="epon-status" name="status" class="form-control">
                <option value="">{Lang::T('All')}</option>
                <option value="online" {if $status_filter eq 'online'}selected{/if}>{Lang::T('Online')}</option>
                <option value="offline" {if $status_filter eq 'offline'}selected{/if}>{Lang::T('Offline')}</option>
            </select>
        </div>
        <div class="form-group epon-filter-action">
            <button type="submit" class="btn btn-primary btn-block epon-btn-icon">
                <i class="fa fa-search" aria-hidden="true"></i>{Lang::T('Search')}
            </button>
        </div>
    </form>

    <div class="box-body table-responsive no-padding">
        <table class="table table-hover table-striped epon-table">
            <thead>
                <tr>
                    <th>{Lang::T('ONU ID')}</th>
                    <th>{Lang::T('Description')}</th>
                    <th>{Lang::T('MAC Address')}</th>
                    <th>{Lang::T('Status')}</th>
                    <th class="text-right">{Lang::T('Distance / Uptime')}</th>
                    <th class="text-right epon-col-fit">{Lang::T('Action')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $onus as $row}
                    <tr>
                        <td class="epon-num" style="white-space:nowrap">
                            <strong>{$row.olt_name|escape}</strong> <span class="text-muted">· PON {$row.pon}:{$row.onu_id}</span>
                        </td>
                        <td class="epon-truncate" title="{$row.description|default:''|escape}">
                            {$row.description|default:'—'|escape}
                        </td>
                        <td class="epon-mono">{$row.mac|escape}</td>
                        <td>
                            {if $row.status eq 'online'}
                                <strong class="text-green">Online</strong>
                            {else}
                                <strong class="text-red">Offline</strong>
                            {/if}
                        </td>
                        <td class="text-right epon-num">
                            <div>{$row.distance_m} m</div>
                            <div class="epon-onu-sub text-muted">{$row.uptime_human}</div>
                        </td>
                        <td class="text-right epon-col-fit">
                            <a href="{$_url}plugin/eponmanager_onu&id={$row.id}" class="btn btn-sm btn-default epon-btn-icon">
                                <i class="fa fa-wrench" aria-hidden="true"></i>{Lang::T('Open')}
                            </a>
                        </td>
                    </tr>
                {foreachelse}
                    <tr><td colspan="6" class="text-center text-muted" style="padding:28px 16px">{Lang::T('No matching ONUs found.')}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file="pagination.tpl"}
</div>

<div class="bs-callout bs-callout-info">
    <h4>{Lang::T('Search & Signal Guide')}</h4>
    <p>{Lang::T('Search by full or partial ONU MAC, connected router MAC (aabb, aabbcc, or aa:bb:cc), or description. Rx signal: Good (-10 to -24 dBm), Warn (-24 to -26 or -7 to -10 dBm), Weak (below -26 or above -7 dBm).')}</p>
</div>

{literal}
<script>
(function () {
    var oltSelect = document.getElementById('epon-olt');
    var ponSelect = document.getElementById('epon-pon');
    if (!oltSelect || !ponSelect) return;

    var allOptions = Array.prototype.slice.call(ponSelect.querySelectorAll('option[data-olt]')).map(function (opt) {
        return { value: opt.value, olt: opt.getAttribute('data-olt'), label: opt.textContent.trim() };
    });

    function rebuildPons(keepCurrent) {
        var oltId = oltSelect.value;
        var current = keepCurrent ? ponSelect.value : '0';
        var seen = {};
        ponSelect.innerHTML = '';

        var def = document.createElement('option');
        def.value = '0';
        def.textContent = 'All PONs';
        ponSelect.appendChild(def);

        allOptions.forEach(function (item) {
            if (oltId !== '0' && item.olt !== oltId) return;
            if (seen[item.value]) return;
            seen[item.value] = true;
            var opt = document.createElement('option');
            opt.value = item.value;
            opt.textContent = item.label;
            if (item.value === current) opt.selected = true;
            ponSelect.appendChild(opt);
        });
    }

    rebuildPons(true);
    oltSelect.addEventListener('change', function () {
        rebuildPons(false);
    });
})();
</script>
{/literal}

</div>
{include file="sections/footer.tpl"}
