{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

<div class="box box-warning">
    <div class="box-header with-border">
        <h3 class="box-title">{if $show_all}{Lang::T('All Alerts')}{else}{Lang::T('Open Alerts')}{/if}</h3>
        <div class="box-tools pull-right">
            {if $epon_can_debug && $events && !$show_all}
                <form method="post" action="{$_url}plugin/eponmanager_alerts" style="display:inline">
                    <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                    <input type="hidden" name="action" value="resolve_all">
                    <button type="submit" class="btn btn-xs btn-success" onclick="return confirm('Resolve all open alerts?');">
                        {Lang::T('Resolve All')}
                    </button>
                </form>
            {/if}
            {if $show_all}
                <a href="{$_url}plugin/eponmanager_alerts" class="btn btn-xs btn-default">{Lang::T('Open Only')}</a>
            {else}
                <a href="{$_url}plugin/eponmanager_alerts&all=1" class="btn btn-xs btn-default">{Lang::T('Show Resolved')}</a>
            {/if}
        </div>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>{Lang::T('Time')}</th>
                    <th>{Lang::T('Severity')}</th>
                    <th>{Lang::T('OLT')}</th>
                    <th>{Lang::T('Message')}</th>
                    <th>{Lang::T('State')}</th>
                    <th class="text-right">{Lang::T('Action')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $events as $ev}
                    <tr>
                        <td class="epon-num" style="white-space:nowrap">{$ev.ts}</td>
                        <td>
                            {if $ev.severity eq 'critical'}<span class="label label-danger">Critical</span>
                            {elseif $ev.severity eq 'warning'}<span class="label label-warning">Warning</span>
                            {else}<span class="label label-info">Info</span>{/if}
                        </td>
                        <td>{$ev.olt_name|default:'—'|escape}</td>
                        <td>{$ev.message|escape}</td>
                        <td>
                            {if $ev.resolved_at}<span class="label label-success">Resolved</span>
                            {elseif $ev.acked_at}<span class="label label-default">Acked</span>
                            {else}<span class="label label-warning">Open</span>{/if}
                        </td>
                        <td class="text-right">
                            {if $epon_can_debug && !$ev.resolved_at}
                                <form method="post" action="{$_url}plugin/eponmanager_alerts" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                                    <input type="hidden" name="action" value="resolve">
                                    <input type="hidden" name="id" value="{$ev.id}">
                                    <button type="submit" class="btn btn-xs btn-default">{Lang::T('Resolve')}</button>
                                </form>
                            {/if}
                        </td>
                    </tr>
                {foreachelse}
                    <tr><td colspan="6" class="text-center text-muted">{Lang::T('No alerts found.')}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file="pagination.tpl"}
</div>

</div>
{include file="sections/footer.tpl"}
