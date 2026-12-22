{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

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
                <form method="get" action="{$_url}plugin/eponmanager_ports" style="display:flex; gap:6px; align-items:center;">
                    <input type="hidden" name="_route" value="plugin/eponmanager_ports">
                    <label for="ports-olt-select" class="sr-only">{Lang::T('OLT')}</label>
                    <select id="ports-olt-select" name="olt_id" class="form-control input-sm" onchange="this.form.submit()">
                        {foreach $olts as $o}
                            <option value="{$o.id}" {if $olt_filter eq $o.id}selected{/if}>{$o.name|escape}</option>
                        {/foreach}
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary epon-btn-icon" style="white-space:nowrap">
                        <i class="fa fa-refresh" aria-hidden="true"></i>{Lang::T('Refresh')}
                    </button>
                </form>
            </div>
        {/if}
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover table-striped epon-table">
            <thead>
                <tr>
                    <th>{Lang::T('Port')}</th>
                    <th>{Lang::T('Type')}</th>
                    <th>{Lang::T('Status')}</th>
                    <th>{Lang::T('Description')}</th>
                    <th>{Lang::T('Speed')}</th>
                    <th class="text-right">{Lang::T('Live Rx / Tx')}</th>
                    <th class="text-right">{Lang::T('Total Rx / Tx')}</th>
                    <th class="text-right">{Lang::T('Errors')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $ports as $p}
                    <tr>
                        <td class="epon-mono"><strong>{$p.port|escape}</strong></td>
                        <td>{if $p.type eq 'pon'}PON{else}Uplink{/if}</td>
                        <td>
                            {if strtolower($p.state) eq 'up'}
                                <strong class="text-green">Up</strong>
                            {else}
                                <strong class="text-red">Down</strong>
                            {/if}
                        </td>
                        <td>{$p.description|default:'—'|escape}</td>
                        <td class="epon-num">{if strtolower($p.state) eq 'up'}{$p.speed|default:'—'|escape}{else}—{/if}</td>
                        <td class="text-right epon-num">{$p.rx_rate} / {$p.tx_rate}</td>
                        <td class="text-right epon-num text-muted">{$p.rx_total} / {$p.tx_total}</td>
                        <td class="text-right epon-num {if $p.errors_total > 0}text-red{/if}">{$p.errors_total}</td>
                    </tr>
                {foreachelse}
                    <tr><td colspan="8" class="text-center text-muted" style="padding:28px 16px">{if $olts}{Lang::T('No ports returned by OLT.')}{else}{Lang::T('No OLTs configured yet.')}{/if}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
</div>

</div>
{include file="sections/footer.tpl"}
