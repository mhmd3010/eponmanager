{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

<div class="row">
    <div class="col-md-6">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{Lang::T('Plugin Version & Updates')}</h3>
            </div>
            <div class="box-body">
                <dl class="epon-dl">
                    <dt>{Lang::T('Installed Version')}</dt>
                    <dd class="epon-num"><strong>v{$epon_version}</strong> <small class="text-muted">(DB schema v{$db_version})</small></dd>
                    <dt>{Lang::T('Latest Version')}</dt>
                    <dd class="epon-num">
                        v{$update_info.latest}
                        {if $update_info.available}
                            <span class="label label-info">{Lang::T('Update Available')}</span>
                        {else}
                            <span class="label label-success">{Lang::T('Up to date')}</span>
                        {/if}
                    </dd>
                    <dt>{Lang::T('Last Checked')}</dt>
                    <dd class="epon-num">{$update_info.checked_at}</dd>
                </dl>
            </div>
            <div class="box-footer epon-actions">
                <a href="{$_url}plugin/eponmanager_update_check" class="btn btn-primary btn-sm">
                    <i class="fa fa-refresh" aria-hidden="true"></i> {Lang::T('Check for Updates')}
                </a>
                {if $update_info.available}
                    <a href="{$update_info.url}" target="_blank" rel="noopener noreferrer" class="btn btn-default btn-sm">
                        <i class="fa fa-external-link" aria-hidden="true"></i> {Lang::T('View Release')}
                    </a>
                {/if}
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">{Lang::T('Sync Status')}</h3>
            </div>
            <div class="box-body">
                <dl class="epon-dl">
                    <dt>{Lang::T('Last Sync')}</dt>
                    <dd class="epon-num">
                        <strong>{$latest_sync_ago}</strong>
                        {if $latest_sync_at}
                            <br><small class="text-muted">{$latest_sync_at}</small>
                        {/if}
                    </dd>
                    <dt>{Lang::T('Cron Script')}</dt>
                    <dd><code class="epon-mono">{$cron_script|escape}</code></dd>
                </dl>
            </div>
            <div class="box-body" style="padding-top:0;">
                <label for="epon-cron-cmd">{Lang::T('Cron Command (every 5 minutes)')}</label>
                <input id="epon-cron-cmd" type="text" class="form-control epon-mono" value="{$epon_cron_cmd|escape}" readonly onclick="this.select()">
            </div>
        </div>
    </div>
</div>

<div class="box box-default">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('OLT Sync Schedule')}</h3>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>{Lang::T('OLT')}</th>
                    <th>{Lang::T('Model')}</th>
                    <th>{Lang::T('Status')}</th>
                    <th>{Lang::T('Last Sync')}</th>
                    <th class="text-right">{Lang::T('Action')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $olts as $olt}
                    <tr>
                        <td><strong>{$olt.name|escape}</strong></td>
                        <td>{$olt.model|default:'—'|escape}</td>
                        <td>
                            {if $olt.status eq 'ok'}
                                <span class="label label-success"><i class="fa fa-check" aria-hidden="true"></i> OK</span>
                            {elseif $olt.status eq 'error'}
                                <span class="label label-danger"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Error</span>
                            {else}
                                <span class="label label-default"><i class="fa fa-circle-o" aria-hidden="true"></i> Unknown</span>
                            {/if}
                        </td>
                        <td class="epon-num">
                            {$olt.last_sync_ago}
                            {if $olt.last_sync_at}<br><small class="text-muted">{$olt.last_sync_at}</small>{/if}
                        </td>
                        <td class="text-right">
                            <form method="post" action="{$_url}plugin/eponmanager_sync" style="display:inline">
                                <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                                <input type="hidden" name="olt_id" value="{$olt.id}">
                                <button type="submit" class="btn btn-xs btn-default">
                                    <i class="fa fa-refresh" aria-hidden="true"></i> {Lang::T('Sync Now')}
                                </button>
                            </form>
                        </td>
                    </tr>
                {foreachelse}
                    <tr><td colspan="5" class="text-center text-muted">{Lang::T('No OLT devices configured yet.')}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
</div>

<div class="bs-callout bs-callout-info">
    <h4>{Lang::T('About Scheduled Sync')}</h4>
    <p>{Lang::T('Add the cron command above on your server to sync OLTs every 5 minutes in the background. Sync always uses a strict read-only command allowlist with per-OLT locking and aborts automatically if ONU count drops by more than 50%.')}</p>
</div>

</div>
{include file="sections/footer.tpl"}
