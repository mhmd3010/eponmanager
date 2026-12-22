{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

{if $sys_info}
<div class="box box-info">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('System Info')} — {$sys_info_olt|escape}</h3>
        <div class="box-tools pull-right">
            <a href="{$_url}plugin/eponmanager_olts" class="btn btn-xs btn-default">{Lang::T('Close')}</a>
        </div>
    </div>
    <div class="box-body">
        <div class="row">
            <div class="col-sm-6">
                <dl class="epon-dl">
                    <dt>{Lang::T('Model')}</dt><dd>{$sys_info.model|default:'—'|escape}</dd>
                    <dt>{Lang::T('Serial Number')}</dt><dd class="epon-mono">{$sys_info.serial|default:'—'|escape}</dd>
                    <dt>{Lang::T('HW Version')}</dt><dd class="epon-num">{$sys_info.hw_version|default:'—'|escape}</dd>
                    <dt>{Lang::T('SW Version')}</dt><dd class="epon-num">{$sys_info.sw_version|default:'—'|escape}</dd>
                </dl>
            </div>
            <div class="col-sm-6">
                <dl class="epon-dl">
                    <dt>{Lang::T('Uptime')}</dt><dd class="epon-num">{$sys_info.uptime|default:'—'|escape}</dd>
                    <dt>{Lang::T('Memory')}</dt>
                    <dd class="epon-num">
                        {if $sys_info.mem_usage_pct !== null}
                            <strong>{$sys_info.mem_usage_pct}%</strong>
                            {if $sys_info.mem_used_mb !== null && $sys_info.mem_total_mb !== null}
                                <span class="text-muted">({$sys_info.mem_used_mb} / {$sys_info.mem_total_mb} MB)</span>
                            {/if}
                            <div class="progress progress-xs" style="margin:6px 0 0">
                                <div class="progress-bar {if $sys_info.mem_usage_pct >= 85}progress-bar-danger{elseif $sys_info.mem_usage_pct >= 70}progress-bar-warning{else}progress-bar-success{/if}" style="width: {$sys_info.mem_usage_pct}%"></div>
                            </div>
                        {else}—{/if}
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</div>
{/if}

<div class="row">
    <div class="col-md-8">
        <div class="box box-primary">
            <div class="box-header with-border"><h3 class="box-title">{Lang::T('Configured OLTs')}</h3></div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>{Lang::T('Name')}</th>
                            <th>{Lang::T('Host:Port')}</th>
                            <th>{Lang::T('Model')}</th>
                            <th>{Lang::T('Status')}</th>
                            <th class="text-right">{Lang::T('Actions')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $olts as $o}
                            <tr>
                                <td><strong>{$o.name|escape}</strong><br><small class="text-muted">{$o.username|escape}</small></td>
                                <td class="epon-mono">{$o.host|escape}:{$o.port}</td>
                                <td>{$o.model|default:'—'|escape}</td>
                                <td>
                                    {if $o.status eq 'ok'}<span class="label label-success">OK</span>
                                    {elseif $o.status eq 'error'}<span class="label label-danger">Error</span>
                                    {else}<span class="label label-default">Unknown</span>{/if}
                                </td>
                                <td class="text-right" style="white-space:nowrap">
                                    <form method="post" action="{$_url}plugin/eponmanager_olts" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                                        <input type="hidden" name="action" value="info">
                                        <input type="hidden" name="id" value="{$o.id}">
                                        <button type="submit" class="btn btn-xs btn-primary">{Lang::T('Info')}</button>
                                    </form>
                                    <button type="button"
                                        class="btn btn-xs btn-info epon-edit-olt"
                                        data-id="{$o.id}"
                                        data-name="{$o.name|escape}"
                                        data-host="{$o.host|escape}"
                                        data-port="{$o.port}"
                                        data-username="{$o.username|escape}">
                                        {Lang::T('Edit')}
                                    </button>
                                    <form method="post" action="{$_url}plugin/eponmanager_olts" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                                        <input type="hidden" name="action" value="test">
                                        <input type="hidden" name="id" value="{$o.id}">
                                        <button type="submit" class="btn btn-xs btn-default">{Lang::T('Test')}</button>
                                    </form>
                                    <form method="post" action="{$_url}plugin/eponmanager_olts" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="{$o.id}">
                                        <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Delete this OLT and its configuration?');">
                                            {Lang::T('Delete')}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        {foreachelse}
                            <tr><td colspan="5" class="text-center text-muted">{Lang::T('No OLTs added yet.')}</td></tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
            {include file="pagination.tpl"}
        </div>
    </div>

    <div class="col-md-4">
        <div class="box box-success" id="olt-form-box">
            <div class="box-header with-border"><h3 class="box-title" id="olt-form-title">{Lang::T('Add OLT (Telnet)')}</h3></div>
            <form method="post" action="{$_url}plugin/eponmanager_olts" id="olt-form">
                <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" id="olt-id" value="0">
                <div class="box-body">
                    <div class="form-group">
                        <label for="olt-name">{Lang::T('Name')}</label>
                        <input id="olt-name" type="text" name="name" class="form-control" required maxlength="100">
                    </div>
                    <div class="row">
                        <div class="col-xs-8 form-group">
                            <label for="olt-host">{Lang::T('Host / IP')}</label>
                            <input id="olt-host" type="text" name="host" class="form-control epon-mono" required placeholder="192.168.1.10">
                        </div>
                        <div class="col-xs-4 form-group">
                            <label for="olt-port">{Lang::T('Port')}</label>
                            <input id="olt-port" type="number" name="port" class="form-control epon-num" value="23" min="1" max="65535" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="olt-user">{Lang::T('Username')}</label>
                        <input id="olt-user" type="text" name="username" class="form-control" required autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label for="olt-pass">{Lang::T('Password')}</label>
                        <input id="olt-pass" type="password" name="password" class="form-control" required autocomplete="new-password">
                        <p class="help-block epon-help" id="olt-pass-hint" style="display:none">{Lang::T('Leave blank to keep the current password.')}</p>
                    </div>
                    <div class="form-group">
                        <label for="olt-enable">{Lang::T('Enable Password (optional)')}</label>
                        <input id="olt-enable" type="password" name="enable_password" class="form-control" autocomplete="new-password">
                        <p class="help-block epon-help" id="olt-enable-hint" style="display:none">{Lang::T('Leave blank to keep the current enable password.')}</p>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-success btn-block" id="olt-submit-btn">{Lang::T('Save OLT')}</button>
                    <button type="button" class="btn btn-default btn-block" id="olt-cancel-btn" style="display:none">{Lang::T('Cancel Edit')}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="bs-callout bs-callout-info">
    <h4>{Lang::T('OLT Connection Tips')}</h4>
    <p>{Lang::T('Add VSOL EPON OLTs (V1601E or V1600D) using Telnet (default port 23). Passwords are encrypted before saving, and sync always runs in read-only mode. Click Test after saving to verify login.')}</p>
</div>

{literal}
<script>
(function () {
    var box = document.getElementById('olt-form-box');
    var title = document.getElementById('olt-form-title');
    var form = document.getElementById('olt-form');
    var idInput = document.getElementById('olt-id');
    var nameInput = document.getElementById('olt-name');
    var hostInput = document.getElementById('olt-host');
    var portInput = document.getElementById('olt-port');
    var userInput = document.getElementById('olt-user');
    var passInput = document.getElementById('olt-pass');
    var enableInput = document.getElementById('olt-enable');
    var passHint = document.getElementById('olt-pass-hint');
    var enableHint = document.getElementById('olt-enable-hint');
    var submitBtn = document.getElementById('olt-submit-btn');
    var cancelBtn = document.getElementById('olt-cancel-btn');
    var addTitle = title.textContent;
    var addSubmit = submitBtn.textContent;

    function resetForm() {
        form.reset();
        idInput.value = '0';
        portInput.value = '23';
        passInput.required = true;
        passHint.style.display = 'none';
        enableHint.style.display = 'none';
        cancelBtn.style.display = 'none';
        title.textContent = addTitle;
        submitBtn.textContent = addSubmit;
        box.classList.remove('box-warning');
        box.classList.add('box-success');
    }

    document.querySelectorAll('.epon-edit-olt').forEach(function (btn) {
        btn.addEventListener('click', function () {
            idInput.value = btn.getAttribute('data-id') || '0';
            nameInput.value = btn.getAttribute('data-name') || '';
            hostInput.value = btn.getAttribute('data-host') || '';
            portInput.value = btn.getAttribute('data-port') || '23';
            userInput.value = btn.getAttribute('data-username') || '';
            passInput.value = '';
            enableInput.value = '';
            passInput.required = false;
            passHint.style.display = '';
            enableHint.style.display = '';
            cancelBtn.style.display = '';
            title.textContent = 'Edit OLT (Telnet)';
            submitBtn.textContent = 'Update OLT';
            box.classList.remove('box-success');
            box.classList.add('box-warning');
            nameInput.focus();
            box.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    cancelBtn.addEventListener('click', resetForm);
})();
</script>
{/literal}

</div>
{include file="sections/footer.tpl"}
