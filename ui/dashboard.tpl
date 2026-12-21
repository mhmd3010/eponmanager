{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

<div class="row">
    <div class="col-lg-3 col-xs-6">
        <div class="small-box bg-aqua">
            <div class="inner">
                <h3 class="epon-num">{$stats.total|default:0}</h3>
                <p>{Lang::T('Total ONUs')}</p>
            </div>
            <div class="icon"><i class="ion ion-network" aria-hidden="true"></i></div>
            <a href="{$_url}plugin/eponmanager_onus" class="small-box-footer">{Lang::T('Search ONUs')} <i class="fa fa-arrow-circle-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-xs-6">
        <div class="small-box bg-green">
            <div class="inner">
                <h3 class="epon-num">{$stats.online_count|default:0}</h3>
                <p>{Lang::T('Online')}</p>
            </div>
            <div class="icon"><i class="fa fa-check-circle" aria-hidden="true"></i></div>
            <a href="{$_url}plugin/eponmanager_onus&status=online" class="small-box-footer">{Lang::T('View online')} <i class="fa fa-arrow-circle-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-xs-6">
        <div class="small-box bg-red">
            <div class="inner">
                <h3 class="epon-num">{$stats.offline_count|default:0}</h3>
                <p>{Lang::T('Offline')}</p>
            </div>
            <div class="icon"><i class="fa fa-times-circle" aria-hidden="true"></i></div>
            <a href="{$_url}plugin/eponmanager_onus&status=offline" class="small-box-footer">{Lang::T('View offline')} <i class="fa fa-arrow-circle-right" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-xs-6">
        <div class="small-box bg-yellow">
            <div class="inner">
                <h3 class="epon-num">{$epon_open_alerts|default:0}</h3>
                <p>{Lang::T('Open Alerts')}</p>
            </div>
            <div class="icon"><i class="fa fa-bell" aria-hidden="true"></i></div>
            <a href="{$_url}plugin/eponmanager_alerts" class="small-box-footer">{Lang::T('View alerts')} <i class="fa fa-arrow-circle-right" aria-hidden="true"></i></a>
        </div>
    </div>
</div>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('OLT Devices')}</h3>
        {if $epon_is_admin}
            <div class="box-tools pull-right">
                <a href="{$_url}plugin/eponmanager_olts" class="btn btn-sm btn-primary">
                    <i class="fa fa-plus" aria-hidden="true"></i> {Lang::T('Manage OLTs')}
                </a>
            </div>
        {/if}
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>{Lang::T('Name')}</th>
                    <th>{Lang::T('Model / FW')}</th>
                    <th>{Lang::T('Status')}</th>
                    <th class="text-right">{Lang::T('ONUs')}</th>
                    <th>{Lang::T('Last Sync')}</th>
                    {if $epon_is_admin}<th class="text-right">{Lang::T('Actions')}</th>{/if}
                </tr>
            </thead>
            <tbody>
                {foreach $olts as $olt}
                    <tr>
                        <td><strong>{$olt.name|escape}</strong><br><small class="text-muted epon-mono">{$olt.host|escape}:{$olt.port}</small></td>
                        <td>{$olt.model|default:'—'|escape}<br><small class="text-muted">{$olt.sw_version|default:''|escape}</small></td>
                        <td>
                            {if $olt.status eq 'ok'}
                                <span class="label label-success"><i class="fa fa-check" aria-hidden="true"></i> OK</span>
                            {elseif $olt.status eq 'error'}
                                <span class="label label-danger"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Error</span>
                            {else}
                                <span class="label label-default"><i class="fa fa-circle-o" aria-hidden="true"></i> Unknown</span>
                            {/if}
                        </td>
                        <td class="text-right epon-num">
                            <span class="label label-success">{$olt.onu_online|default:0}</span>
                            <span class="label label-danger">{$olt.onu_offline|default:0}</span>
                        </td>
                        <td class="epon-num">{$olt.last_sync_at|default:'Never'}</td>
                        {if $epon_is_admin}
                            <td class="text-right">
                                <form method="post" action="{$_url}plugin/eponmanager_sync" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="{$epon_csrf}">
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
<div class="box box-warning">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('Open Alerts')}</h3>
        <div class="box-tools pull-right">
            <a href="{$_url}plugin/eponmanager_alerts" class="btn btn-xs btn-default">{Lang::T('View All')}</a>
        </div>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-condensed">
            <tbody>
                {foreach $recent_events as $ev}
                    <tr>
                        <td class="epon-num" style="white-space:nowrap">{$ev.ts}</td>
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

</div>
{include file="sections/footer.tpl"}
