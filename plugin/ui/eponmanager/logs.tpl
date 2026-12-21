{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

<div class="box box-default">
    <div class="box-header with-border">
        <h3 class="box-title">{if $view eq 'sync'}{Lang::T('Sync Runs')}{else}{Lang::T('Audit Log')}{/if}</h3>
        <div class="box-tools pull-right">
            <a href="{$_url}plugin/eponmanager_logs&view=audit" class="btn btn-xs {if $view eq 'audit'}btn-primary{else}btn-default{/if}">{Lang::T('Audit Log')}</a>
            <a href="{$_url}plugin/eponmanager_logs&view=sync" class="btn btn-xs {if $view eq 'sync'}btn-primary{else}btn-default{/if}">{Lang::T('Sync Runs')}</a>
        </div>
    </div>
    <div class="box-body table-responsive no-padding">
        {if $view eq 'sync'}
            <table class="table table-hover table-striped">
                <thead><tr><th>{Lang::T('Started')}</th><th>{Lang::T('OLT')}</th><th>{Lang::T('Result')}</th><th class="text-right">{Lang::T('ONUs')}</th><th>{Lang::T('Error')}</th></tr></thead>
                <tbody>
                    {foreach $rows as $r}
                        <tr>
                            <td class="epon-num">{$r.started_at}</td>
                            <td>{$r.olt_name|default:'—'|escape}</td>
                            <td>{if $r.ok}<span class="label label-success">OK</span>{else}<span class="label label-danger">Failed</span>{/if}</td>
                            <td class="text-right epon-num">{$r.rows}</td>
                            <td>{$r.error|default:'—'|escape}</td>
                        </tr>
                    {foreachelse}
                        <tr><td colspan="5" class="text-center text-muted">{Lang::T('No sync runs recorded.')}</td></tr>
                    {/foreach}
                </tbody>
            </table>
        {else}
            <table class="table table-hover table-striped">
                <thead><tr><th>{Lang::T('Time')}</th><th>{Lang::T('User')}</th><th>{Lang::T('Target')}</th><th>{Lang::T('Action')}</th><th>{Lang::T('Result')}</th><th>{Lang::T('Details')}</th></tr></thead>
                <tbody>
                    {foreach $rows as $a}
                        <tr>
                            <td class="epon-num" style="white-space:nowrap">{$a.ts}</td>
                            <td>{$a.username|escape}<br><small class="text-muted epon-num">{$a.ip|escape}</small></td>
                            <td class="epon-num">{$a.olt_name|default:'—'|escape}<br><small>PON {$a.pon}:{$a.onu_id}</small></td>
                            <td><code>{$a.action|escape}</code></td>
                            <td>{if $a.result eq 'ok'}<span class="label label-success">OK</span>{else}<span class="label label-danger">Failed</span>{/if}</td>
                            <td>
                                {if $a.error}<span class="text-danger">{$a.error|escape}</span><br>{/if}
                                {if $a.before_json}<small class="epon-mono">before: {$a.before_json|escape}</small><br>{/if}
                                {if $a.after_json}<small class="epon-mono">after: {$a.after_json|escape}</small>{/if}
                            </td>
                        </tr>
                    {foreachelse}
                        <tr><td colspan="6" class="text-center text-muted">{Lang::T('No audit records yet.')}</td></tr>
                    {/foreach}
                </tbody>
            </table>
        {/if}
    </div>
    {include file="pagination.tpl"}
</div>

</div>
{include file="sections/footer.tpl"}
