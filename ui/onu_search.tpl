{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('Search ONUs')}</h3>
    </div>
    <div class="box-body">
        <form method="get" action="{$_url}plugin/eponmanager_onus" class="row">
            <input type="hidden" name="_route" value="plugin/eponmanager_onus">
            <div class="col-sm-5 form-group">
                <label for="epon-q">{Lang::T('MAC Address or Description')}</label>
                <input id="epon-q" type="text" name="q" value="{$q|escape}" class="form-control epon-mono" placeholder="aabb, aa:bb:cc, or description" autocomplete="off">
            </div>
            <div class="col-sm-3 form-group">
                <label for="epon-olt">{Lang::T('OLT')}</label>
                <select id="epon-olt" name="olt_id" class="form-control">
                    <option value="0">{Lang::T('All OLTs')}</option>
                    {foreach $olts as $o}
                        <option value="{$o.id}" {if $olt_filter eq $o.id}selected{/if}>{$o.name|escape}</option>
                    {/foreach}
                </select>
            </div>
            <div class="col-sm-2 form-group">
                <label for="epon-status">{Lang::T('Status')}</label>
                <select id="epon-status" name="status" class="form-control">
                    <option value="">{Lang::T('All')}</option>
                    <option value="online" {if $status_filter eq 'online'}selected{/if}>{Lang::T('Online')}</option>
                    <option value="offline" {if $status_filter eq 'offline'}selected{/if}>{Lang::T('Offline')}</option>
                </select>
            </div>
            <div class="col-sm-2 form-group">
                <label class="hidden-xs">&nbsp;</label>
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fa fa-search" aria-hidden="true"></i> {Lang::T('Search')}
                </button>
            </div>
        </form>
    </div>
</div>

<div class="box box-default">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('Results')} <small class="epon-num">({$onus|@count})</small></h3>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>{Lang::T('OLT / PON:ONU')}</th>
                    <th>{Lang::T('MAC')}</th>
                    <th>{Lang::T('Description')}</th>
                    <th>{Lang::T('Status')}</th>
                    <th>{Lang::T('Rx Power')}</th>
                    <th class="text-right">{Lang::T('Dist / Uptime')}</th>
                    <th class="text-right">{Lang::T('Action')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $onus as $row}
                    <tr>
                        <td class="epon-num"><strong>{$row.olt_name|escape}</strong><br><small>PON {$row.pon}:{$row.onu_id}</small></td>
                        <td class="epon-mono">{$row.mac|escape}</td>
                        <td class="epon-truncate" title="{$row.description|default:''|escape}">{$row.description|default:'—'|escape}</td>
                        <td>
                            {if $row.status eq 'online'}
                                <span class="label label-success"><i class="fa fa-circle" aria-hidden="true"></i> Online</span>
                            {else}
                                <span class="label label-danger"><i class="fa fa-circle-o" aria-hidden="true"></i> Offline</span>
                            {/if}
                        </td>
                        <td class="epon-num">
                            {if $row.rx_dbm !== null}
                                <span class="label {$row.signal.class}">
                                    <i class="fa {$row.signal.icon}" aria-hidden="true"></i>
                                    {$row.rx_dbm} dBm · {$row.signal.label}
                                </span>
                            {else}
                                <span class="label label-default"><i class="fa fa-circle-o" aria-hidden="true"></i> —</span>
                            {/if}
                        </td>
                        <td class="text-right epon-num">{$row.distance_m} m<br><small class="text-muted">{$row.uptime_human}</small></td>
                        <td class="text-right">
                            <a href="{$_url}plugin/eponmanager_onu&id={$row.id}" class="btn btn-xs btn-default">
                                <i class="fa fa-wrench" aria-hidden="true"></i> {Lang::T('Open')}
                            </a>
                        </td>
                    </tr>
                {foreachelse}
                    <tr><td colspan="7" class="text-center text-muted">{Lang::T('No matching ONUs found.')}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
</div>

<div class="bs-callout bs-callout-info">
    <h4>{Lang::T('Search & Signal Guide')}</h4>
    <p>{Lang::T('Search by full or partial ONU MAC, connected router MAC (aabb, aabbcc, or aa:bb:cc), or description. Rx signal levels: Good (-10 to -24 dBm), Warn (-24 to -26 or -7 to -10 dBm), Weak (below -26 or above -7 dBm).')}</p>
</div>

</div>
{include file="sections/footer.tpl"}
