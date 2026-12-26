{include file="sections/header.tpl"}
{include file=$simpleolt_nav_tpl}

<div class="row simpleolt-equal-row">
    <div class="col-md-5">
        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">{Lang::T('Plugin Updates')}</h3>
            </div>
            <div class="box-body">
                <dl class="simpleolt-dl">
                    <dt>{Lang::T('Installed')}</dt>
                    <dd class="simpleolt-num"><strong>v{$simpleolt_version}</strong> <small class="text-muted">(DB v{$db_version})</small></dd>
                    <dt>{Lang::T('Latest')}</dt>
                    <dd class="simpleolt-num">
                        v{$update_info.latest}
                        {if $update_info.available}
                            <span class="label label-info"><i class="fa fa-arrow-circle-up" aria-hidden="true"></i> {Lang::T('Update Available')}</span>
                        {else}
                            <span class="label label-success"><i class="fa fa-check" aria-hidden="true"></i> {Lang::T('Up to date')}</span>
                        {/if}
                    </dd>
                    <dt>{Lang::T('Last Checked')}</dt>
                    <dd class="simpleolt-num">{$update_info.checked_at}</dd>
                </dl>
            </div>
            <div class="box-footer simpleolt-actions">
                <a href="{$_url}plugin/simpleolt_update_check" class="btn btn-primary btn-sm">
                    <i class="fa fa-refresh" aria-hidden="true"></i> {Lang::T('Check for Updates')}
                </a>
                {if $update_info.available}
                    <a href="{$update_info.url}" target="_blank" rel="noopener noreferrer" class="btn btn-default btn-sm">
                        <i class="fa fa-external-link" aria-hidden="true"></i> {Lang::T('View Changelog')}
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
                    <label for="simpleolt-cron-cmd">{Lang::T('Cron Command (every 5 minutes)')}</label>
                    <div class="input-group">
                        <input id="simpleolt-cron-cmd" type="text" class="form-control simpleolt-mono" value="{$simpleolt_cron_cmd|escape}" readonly onclick="this.select()">
                        <span class="input-group-btn">
                            <button type="button" class="btn btn-default" id="simpleolt-copy-cron" title="{Lang::T('Copy command')}">
                                <i class="fa fa-copy" aria-hidden="true"></i> {Lang::T('Copy')}
                            </button>
                        </span>
                    </div>
                </div>
            </div>
            <div class="box-footer simpleolt-actions">
                <span class="text-muted simpleolt-num">
                    {Lang::T('Last Sync')}: <strong>{$latest_sync_ago}</strong>
                    {if $latest_sync_at} <small>({$latest_sync_at})</small>{/if}
                </span>
                <a href="{$_url}plugin/simpleolt_logs&view=sync" class="btn btn-default btn-sm" style="margin-inline-start:auto;">
                    <i class="fa fa-list" aria-hidden="true"></i> {Lang::T('Sync Logs')}
                </a>
            </div>
        </div>
    </div>
</div>

<div class="box box-default">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('Keep Logs')}</h3>
    </div>
    <form method="post" action="{$_url}plugin/simpleolt_settings">
        <input type="hidden" name="csrf_token" value="{$simpleolt_csrf}">
        <input type="hidden" name="action" value="save_retention">
        <div class="box-body">
            <div class="row">
                <div class="col-sm-3 form-group">
                    <label for="simpleolt-audit-keep">{Lang::T('Audit Logs (days)')}</label>
                    <select id="simpleolt-audit-keep" name="audit_keep_days" class="form-control">
                        <option value="7" {if $audit_keep_days eq 7}selected{/if}>7</option>
                        <option value="30" {if $audit_keep_days eq 30}selected{/if}>30</option>
                        <option value="90" {if $audit_keep_days eq 90}selected{/if}>90</option>
                        <option value="365" {if $audit_keep_days eq 365}selected{/if}>365</option>
                        <option value="0" {if $audit_keep_days eq 0}selected{/if}>{Lang::T('Forever')}</option>
                    </select>
                </div>
                <div class="col-sm-3 form-group">
                    <label for="simpleolt-sync-keep">{Lang::T('Sync Logs (days)')}</label>
                    <select id="simpleolt-sync-keep" name="sync_keep_days" class="form-control">
                        <option value="7" {if $sync_keep_days eq 7}selected{/if}>7</option>
                        <option value="30" {if $sync_keep_days eq 30}selected{/if}>30</option>
                        <option value="90" {if $sync_keep_days eq 90}selected{/if}>90</option>
                        <option value="365" {if $sync_keep_days eq 365}selected{/if}>365</option>
                        <option value="0" {if $sync_keep_days eq 0}selected{/if}>{Lang::T('Forever')}</option>
                    </select>
                </div>
                <div class="col-sm-3 form-group">
                    <label for="simpleolt-history-keep">{Lang::T('Traffic History (days)')}</label>
                    <select id="simpleolt-history-keep" name="history_keep_days" class="form-control">
                        <option value="7" {if $history_keep_days eq 7}selected{/if}>7</option>
                        <option value="30" {if $history_keep_days eq 30}selected{/if}>30</option>
                        <option value="90" {if $history_keep_days eq 90}selected{/if}>90</option>
                        <option value="365" {if $history_keep_days eq 365}selected{/if}>365</option>
                        <option value="0" {if $history_keep_days eq 0}selected{/if}>{Lang::T('Forever')}</option>
                    </select>
                </div>
                <div class="col-sm-3 form-group">
                    <label class="hidden-xs">&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block">{Lang::T('Save')}</button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    var btn = document.getElementById('simpleolt-copy-cron');
    var input = document.getElementById('simpleolt-cron-cmd');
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
