{include file="sections/header.tpl"}
{include file=$simpleolt_nav_tpl}

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('ONUs')} <small class="simpleolt-num text-muted">({$total_rows})</small></h3>
    </div>

    <form method="get" action="{$_url}plugin/simpleolt_onus" class="simpleolt-filter-bar">
        <input type="hidden" name="_route" value="plugin/simpleolt_onus">
        <div class="form-group simpleolt-filter-q">
            <label for="simpleolt-q">{Lang::T('MAC or Description')}</label>
            <input id="simpleolt-q" type="text" name="q" value="{$q|escape}" class="form-control simpleolt-mono" placeholder="aabb, aa:bb:cc, or name" autocomplete="off">
        </div>
        <div class="form-group simpleolt-filter-select">
            <label for="simpleolt-olt">{Lang::T('OLT')}</label>
            <select id="simpleolt-olt" name="olt_id" class="form-control">
                <option value="0">{Lang::T('All OLTs')}</option>
                {foreach $olts as $o}
                    <option value="{$o.id}" {if $olt_filter eq $o.id}selected{/if}>{$o.name|escape}</option>
                {/foreach}
            </select>
        </div>
        <div class="form-group simpleolt-filter-select">
            <label for="simpleolt-pon">{Lang::T('PON')}</label>
            <select id="simpleolt-pon" name="pon" class="form-control">
                <option value="0">{Lang::T('All PONs')}</option>
                {foreach $pon_options as $po}
                    <option value="{$po.pon}" data-olt="{$po.olt_id}" {if $pon_filter eq $po.pon}selected{/if}>
                        PON {$po.pon}
                    </option>
                {/foreach}
            </select>
        </div>
        <div class="form-group simpleolt-filter-select">
            <label for="simpleolt-status">{Lang::T('Status')}</label>
            <select id="simpleolt-status" name="status" class="form-control">
                <option value="">{Lang::T('All')}</option>
                <option value="online" {if $status_filter eq 'online'}selected{/if}>{Lang::T('Online')}</option>
                <option value="offline" {if $status_filter eq 'offline'}selected{/if}>{Lang::T('Offline')}</option>
            </select>
        </div>
        <div class="form-group simpleolt-filter-action">
            <button type="submit" class="btn btn-primary btn-sm simpleolt-btn-icon">
                <i class="fa fa-search" aria-hidden="true"></i>{Lang::T('Search')}
            </button>
        </div>
    </form>

    <div class="box-body table-responsive no-padding">
        <table class="table table-bordered table-hover table-striped table-condensed simpleolt-table">
            <thead>
                <tr>
                    <th>{Lang::T('ONU ID')}</th>
                    <th>{Lang::T('Description')}</th>
                    <th>{Lang::T('ONU MAC')}</th>
                    <th>{Lang::T('Status')}</th>
                    <th class="text-right">{Lang::T('Distance')}</th>
                    <th class="text-right">{Lang::T('Uptime')}</th>
                    <th class="text-right simpleolt-col-fit">{Lang::T('Action')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $onus as $row}
                    <tr data-href="{$_url}plugin/simpleolt_onu&id={$row.id}" style="cursor:pointer">
                        <td class="simpleolt-num">
                            <strong>{$row.olt_name|escape}</strong> <span class="text-muted">· PON {$row.pon}:{$row.onu_id}</span>
                        </td>
                        <td>{$row.description|default:'—'|escape}</td>
                        <td class="simpleolt-mono">{$row.mac|escape}</td>
                        <td>
                            {if $row.status eq 'online'}
                                <strong class="text-green">Online</strong>
                            {else}
                                <strong class="text-red">Offline</strong>
                            {/if}
                        </td>
                        <td class="text-right simpleolt-num">{$row.distance_m} m</td>
                        <td class="text-right simpleolt-num text-muted">{$row.uptime_human}</td>
                        <td class="text-right simpleolt-col-fit">
                            <a href="{$_url}plugin/simpleolt_onu&id={$row.id}" class="btn btn-xs btn-default">{Lang::T('Details')}</a>
                        </td>
                    </tr>
                {foreachelse}
                    <tr><td colspan="7" class="text-center text-muted" style="padding:28px 16px">{Lang::T('No matching ONUs found.')}</td></tr>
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
    var oltSelect = document.getElementById('simpleolt-olt');
    var ponSelect = document.getElementById('simpleolt-pon');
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
