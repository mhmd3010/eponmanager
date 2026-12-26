{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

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
                                    {if $o.snmp_v3_user}<span class="label label-info">SNMPv3</span>
                                    {elseif $o.has_snmp_comm}<span class="label label-info">SNMP{if $o.snmp_version} {$o.snmp_version}{/if}</span>{/if}
                                </td>
                                <td class="text-right" style="white-space:nowrap">
                                    <button type="button"
                                        class="btn btn-xs btn-info epon-edit-olt"
                                        data-id="{$o.id}"
                                        data-name="{$o.name|escape}"
                                        data-host="{$o.host|escape}"
                                        data-port="{$o.port}"
                                        data-username="{$o.username|escape}"
                                        data-snmp-port="{$o.snmp_port|default:161}"
                                        data-snmp-v3-user="{$o.snmp_v3_user|escape}"
                                        data-snmp-v3-auth="{$o.snmp_v3_auth_proto|default:'SHA'|escape}"
                                        data-snmp-v3-priv="{$o.snmp_v3_priv_proto|default:'AES'|escape}">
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
                    <hr style="margin:10px 0;">
                    <p style="margin-bottom:8px;"><strong>{Lang::T('SNMP (optional)')}</strong></p>
                    <div class="row">
                        <div class="col-xs-5 form-group">
                            <label for="olt-snmp-port">{Lang::T('SNMP Port')}</label>
                            <input id="olt-snmp-port" type="number" name="snmp_port" class="form-control epon-num" value="161" min="1" max="65535">
                        </div>
                        <div class="col-xs-7 form-group">
                            <label for="olt-snmp-comm">{Lang::T('v1/v2c Community')}</label>
                            <input id="olt-snmp-comm" type="password" name="snmp_community" class="form-control" autocomplete="new-password" placeholder="public">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="olt-snmp-v3-user">{Lang::T('SNMPv3 User')}</label>
                        <input id="olt-snmp-v3-user" type="text" name="snmp_v3_user" class="form-control" autocomplete="off">
                    </div>
                    <div class="row">
                        <div class="col-xs-5 form-group">
                            <label for="olt-snmp-v3-auth">{Lang::T('Auth')}</label>
                            <select id="olt-snmp-v3-auth" name="snmp_v3_auth_proto" class="form-control">
                                <option value="SHA">SHA</option>
                                <option value="MD5">MD5</option>
                            </select>
                        </div>
                        <div class="col-xs-7 form-group">
                            <label for="olt-snmp-v3-auth-pass">{Lang::T('Auth Password')}</label>
                            <input id="olt-snmp-v3-auth-pass" type="password" name="snmp_v3_auth_pass" class="form-control" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-5 form-group">
                            <label for="olt-snmp-v3-priv">{Lang::T('Privacy')}</label>
                            <select id="olt-snmp-v3-priv" name="snmp_v3_priv_proto" class="form-control">
                                <option value="AES">AES</option>
                                <option value="DES">DES</option>
                                <option value="NONE">None</option>
                            </select>
                        </div>
                        <div class="col-xs-7 form-group">
                            <label for="olt-snmp-v3-priv-pass">{Lang::T('Priv Password')}</label>
                            <input id="olt-snmp-v3-priv-pass" type="password" name="snmp_v3_priv_pass" class="form-control" autocomplete="new-password">
                        </div>
                    </div>
                    <p class="help-block epon-help" id="olt-snmp-hint" style="display:none">{Lang::T('Leave SNMP password/community blank to keep saved values.')}</p>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-success btn-block" id="olt-submit-btn">{Lang::T('Save OLT')}</button>
                    <button type="button" class="btn btn-default btn-block" id="olt-cancel-btn" style="display:none">{Lang::T('Cancel Edit')}</button>
                </div>
            </form>
        </div>
    </div>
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
    var snmpHint = document.getElementById('olt-snmp-hint');
    var snmpPortInput = document.getElementById('olt-snmp-port');
    var snmpCommInput = document.getElementById('olt-snmp-comm');
    var snmpV3UserInput = document.getElementById('olt-snmp-v3-user');
    var snmpV3AuthInput = document.getElementById('olt-snmp-v3-auth');
    var snmpV3AuthPassInput = document.getElementById('olt-snmp-v3-auth-pass');
    var snmpV3PrivInput = document.getElementById('olt-snmp-v3-priv');
    var snmpV3PrivPassInput = document.getElementById('olt-snmp-v3-priv-pass');
    var submitBtn = document.getElementById('olt-submit-btn');
    var cancelBtn = document.getElementById('olt-cancel-btn');
    var addTitle = title.textContent;
    var addSubmit = submitBtn.textContent;

    function resetForm() {
        form.reset();
        idInput.value = '0';
        portInput.value = '23';
        snmpPortInput.value = '161';
        snmpV3AuthInput.value = 'SHA';
        snmpV3PrivInput.value = 'AES';
        passInput.required = true;
        passHint.style.display = 'none';
        enableHint.style.display = 'none';
        snmpHint.style.display = 'none';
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
            snmpPortInput.value = btn.getAttribute('data-snmp-port') || '161';
            snmpCommInput.value = '';
            snmpV3UserInput.value = btn.getAttribute('data-snmp-v3-user') || '';
            snmpV3AuthInput.value = btn.getAttribute('data-snmp-v3-auth') || 'SHA';
            snmpV3AuthPassInput.value = '';
            snmpV3PrivInput.value = btn.getAttribute('data-snmp-v3-priv') || 'AES';
            snmpV3PrivPassInput.value = '';
            passInput.value = '';
            enableInput.value = '';
            passInput.required = false;
            passHint.style.display = '';
            enableHint.style.display = '';
            snmpHint.style.display = '';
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
