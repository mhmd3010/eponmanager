{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

<div class="row epon-equal-row">
    <div class="col-md-5">
        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">{Lang::T('Plugin Updates')}</h3>
            </div>
            <div class="box-body">
                <dl class="epon-dl">
                    <dt>{Lang::T('Installed')}</dt>
                    <dd class="epon-num"><strong>v{$epon_version}</strong> <small class="text-muted">(DB v{$db_version})</small></dd>
                    <dt>{Lang::T('Latest')}</dt>
                    <dd class="epon-num">
                        v{$update_info.latest}
                        {if $update_info.available}
                            <span class="label label-info"><i class="fa fa-arrow-circle-up" aria-hidden="true"></i> {Lang::T('Update Available')}</span>
                        {else}
                            <span class="label label-success"><i class="fa fa-check" aria-hidden="true"></i> {Lang::T('Up to date')}</span>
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

    <div class="col-md-7">
        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">{Lang::T('Scheduled Sync')}</h3>
            </div>
            <div class="box-body">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="epon-cron-cmd">{Lang::T('Cron Command (every 5 minutes)')}</label>
                    <div class="input-group">
                        <input id="epon-cron-cmd" type="text" class="form-control epon-mono" value="{$epon_cron_cmd|escape}" readonly onclick="this.select()">
                        <span class="input-group-btn">
                            <button type="button" class="btn btn-default" id="epon-copy-cron" title="{Lang::T('Copy command')}">
                                <i class="fa fa-copy" aria-hidden="true"></i> {Lang::T('Copy')}
                            </button>
                        </span>
                    </div>
                    <p class="help-block text-muted epon-help">
                        {Lang::T('Runs in read-only mode with per-OLT non-blocking locks (overlapping syncs are skipped) and aborts if ONU count drops by more than 50%.')}
                    </p>
                </div>
            </div>
            <div class="box-footer epon-actions">
                <span class="text-muted epon-num">
                    {Lang::T('Last Sync')}: <strong>{$latest_sync_ago}</strong>
                    {if $latest_sync_at} <small>({$latest_sync_at})</small>{/if}
                </span>
                <a href="{$_url}plugin/eponmanager_logs&view=sync" class="btn btn-default btn-sm" style="margin-inline-start:auto;">
                    <i class="fa fa-list" aria-hidden="true"></i> {Lang::T('Sync Logs')}
                </a>
            </div>
        </div>
    </div>
</div>

<div class="box box-default">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('OLT Sync Status')}</h3>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>{Lang::T('OLT')}</th>
                    <th>{Lang::T('Model')}</th>
                    <th class="epon-col-fit">{Lang::T('Status')}</th>
                    <th>{Lang::T('Last Sync')}</th>
                    <th class="text-right epon-col-fit">{Lang::T('Action')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $olts as $olt}
                    <tr>
                        <td><strong>{$olt.name|escape}</strong></td>
                        <td>{$olt.model|default:'—'|escape}</td>
                        <td class="epon-col-fit">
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
                            {if $olt.last_sync_at} <small class="text-muted">({$olt.last_sync_at})</small>{/if}
                        </td>
                        <td class="text-right epon-col-fit">
                            <form method="post" action="{$_url}plugin/eponmanager_sync" style="display:inline">
                                <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                                <input type="hidden" name="olt_id" value="{$olt.id}">
                                <input type="hidden" name="from" value="settings">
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

<script>
(function () {
    var btn = document.getElementById('epon-copy-cron');
    var input = document.getElementById('epon-cron-cmd');
    if (!btn || !input) return;
    btn.addEventListener('click', function () {
        input.select();
        var done = function () {
            var old = btn.innerHTML;
            btn.innerHTML = '<i class="fa fa-check" aria-hidden="true"></i> Copied';
            setTimeout(function () { btn.innerHTML = old; }, 1500);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(input.value).then(done).catch(function () {
                document.execCommand('copy');
                done();
            });
        } else {
            document.execCommand('copy');
            done();
        }
    });
})();
</script>

</div>
{include file="sections/footer.tpl"}
