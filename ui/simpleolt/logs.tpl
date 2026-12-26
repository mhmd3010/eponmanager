{include file="sections/header.tpl"}
{include file=$simpleolt_nav_tpl}

<div class="box box-default">
    <div class="box-header with-border">
        <h3 class="box-title">{if $view eq 'sync'}{Lang::T('Sync Logs')}{else}{Lang::T('Audit Logs')}{/if}</h3>
        <div class="box-tools pull-right" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
            <a href="{$_url}plugin/simpleolt_logs&view=audit" class="btn btn-xs {if $view eq 'audit'}btn-primary{else}btn-default{/if}">{Lang::T('Audit')}</a>
            <a href="{$_url}plugin/simpleolt_logs&view=sync" class="btn btn-xs {if $view eq 'sync'}btn-primary{else}btn-default{/if}">{Lang::T('Sync')}</a>
            <form method="post" action="{$_url}plugin/simpleolt_logs&view={$view}" style="display:inline-flex; gap:4px; align-items:center;">
                <input type="hidden" name="csrf_token" value="{$simpleolt_csrf}">
                <input type="hidden" name="view" value="{$view}">
                <input type="hidden" name="action" value="prune">
                <label for="simpleolt-keep-days" class="sr-only">{Lang::T('Keep days')}</label>
                <select id="simpleolt-keep-days" name="keep_days" class="form-control input-sm" style="height:24px; padding:2px 6px; font-size:12px;">
                    <option value="7">7d</option>
                    <option value="30" selected>30d</option>
                    <option value="90">90d</option>
                    <option value="0">{Lang::T('All')}</option>
                </select>
                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Delete logs?');">{Lang::T('Delete')}</button>
            </form>
        </div>
    </div>
    <div class="box-body table-responsive no-padding">
        {if $view eq 'sync'}
            <table class="table table-bordered table-hover table-striped table-condensed simpleolt-table">
                <thead>
                    <tr>
                        <th>{Lang::T('Date')}</th>
                        <th>{Lang::T('Type')}</th>
                        <th>{Lang::T('OLT')}</th>
                        <th>{Lang::T('Description')}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $rows as $r}
                        <tr>
                            <td class="simpleolt-num">{$r.started_at}</td>
                            <td>{if $r.ok}<strong class="text-green">OK</strong>{else}<strong class="text-red">Error</strong>{/if}</td>
                            <td>{$r.olt_name|default:'—'|escape}</td>
                            <td>{if $r.ok}{$r.rows} ONUs{else}{$r.error|default:'Failed'|escape}{/if}</td>
                        </tr>
                    {foreachelse}
                        <tr><td colspan="4" class="text-center text-muted">{Lang::T('No logs found.')}</td></tr>
                    {/foreach}
                </tbody>
            </table>
        {else}
            <table class="table table-bordered table-hover table-striped table-condensed simpleolt-table">
                <thead>
                    <tr>
                        <th>{Lang::T('Date')}</th>
                        <th>{Lang::T('User')}</th>
                        <th>{Lang::T('OLT / ONU')}</th>
                        <th>{Lang::T('Description')}</th>
                        <th>{Lang::T('Result')}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $rows as $a}
                        <tr>
                            <td class="simpleolt-num">{$a.ts}</td>
                            <td>{$a.username|escape}</td>
                            <td class="simpleolt-num">{$a.olt_name|default:'—'|escape} · {$a.pon}:{$a.onu_id}</td>
                            <td>
                                <code>{$a.action|escape}</code>
                                {if $a.summary} <span class="simpleolt-num">{$a.summary|escape}</span>{/if}
                                {if $a.error} <span class="text-danger">{$a.error|escape}</span>{/if}
                            </td>
                            <td>{if $a.result eq 'ok'}<strong class="text-green">OK</strong>{else}<strong class="text-red">Error</strong>{/if}</td>
                        </tr>
                    {foreachelse}
                        <tr><td colspan="5" class="text-center text-muted">{Lang::T('No logs found.')}</td></tr>
                    {/foreach}
                </tbody>
            </table>
        {/if}
    </div>
    {include file="pagination.tpl"}
</div>

</div>
{include file="sections/footer.tpl"}
