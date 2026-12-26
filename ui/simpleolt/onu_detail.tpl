{include file="sections/header.tpl"}
{include file=$simpleolt_nav_tpl}

{if $offline_notice}
    <div class="alert alert-info" role="status">
        <i class="fa fa-info-circle" aria-hidden="true"></i>
        {$offline_notice|escape}
    </div>
{elseif $live_error}
    <div class="alert alert-warning" role="alert">
        <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
        {Lang::T('Live refresh failed:')} {$live_error|escape}
    </div>
{/if}

<div class="row">
    <div class="col-md-6">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title simpleolt-num">
                    {$onu.olt_name|escape} · PON {$onu.pon}:{$onu.onu_id}
                </h3>
                <div class="box-tools pull-right">
                    <a href="{$_url}plugin/simpleolt_onu&id={$onu.id}&refresh=1" class="btn btn-sm btn-primary">
                        <i class="fa fa-refresh" aria-hidden="true"></i> {Lang::T('Refresh')}
                    </a>
                </div>
            </div>
            <div class="box-body no-padding">
                <table class="table table-condensed table-striped" style="margin:0; width:100%; table-layout:fixed;">
                    <tbody>
                        <tr>
                            <th style="width:110px; border-top:0">{Lang::T('Status')}</th>
                            <td class="text-right" style="border-top:0; white-space:normal; overflow-wrap:anywhere;">
                                {if $onu.status eq 'online'}
                                    <span class="label label-success">Online</span>
                                {else}
                                    <span class="label label-danger">Offline</span>
                                {/if}
                            </td>
                        </tr>
                        <tr>
                            <th>{Lang::T('ONU MAC')}</th>
                            <td class="text-right simpleolt-mono" style="white-space:normal; overflow-wrap:anywhere;">
                                {$onu.mac|escape}
                                <button type="button" class="btn btn-xs btn-default simpleolt-copy-mac" data-mac="{$onu.mac|escape}" title="{Lang::T('Copy MAC')}" style="margin-inline-start:4px;">
                                    <i class="fa fa-copy" aria-hidden="true"></i>
                                </button>
                            </td>
                        </tr>
                        <tr><th>{Lang::T('Description')}</th><td class="text-right" style="white-space:normal; overflow-wrap:anywhere;">{$onu.description|default:'—'|escape}</td></tr>
                        <tr><th>{Lang::T('Vendor / Model')}</th><td class="text-right" style="white-space:normal; overflow-wrap:anywhere;">{$onu.vendor|default:'—'|escape} {$onu.model|default:''|escape} {if $onu.type}({$onu.type|escape}){/if}</td></tr>
                        <tr><th>{Lang::T('FW / HW')}</th><td class="text-right simpleolt-num" style="white-space:normal; overflow-wrap:anywhere;">{$onu.sw_ver|default:'—'|escape} / {$onu.hw_ver|default:'—'|escape}</td></tr>
                        <tr><th>{Lang::T('Distance')}</th><td class="text-right simpleolt-num" style="white-space:normal;">{$onu.distance_m} m</td></tr>
                        <tr><th>{Lang::T('Uptime')}</th><td class="text-right simpleolt-num" style="white-space:normal;">{$onu.uptime_human}</td></tr>
                        <tr><th>{Lang::T('Last Offline')}</th><td class="text-right simpleolt-num" style="white-space:normal; overflow-wrap:anywhere;">{$onu.last_dereg_at|default:'—'} {if $onu.last_dereg_reason}({$onu.last_dereg_reason|escape}){/if}</td></tr>
                        <tr>
                            <th>{Lang::T('Current VLAN')}</th>
                            <td class="text-right simpleolt-num" style="white-space:normal; overflow-wrap:anywhere;">
                                {if $onu.vlan_mode eq 'transparent'}
                                    <span class="label label-info">{if $vlan_name}{$vlan_name|escape} {/if}Transparent</span>
                                {elseif $onu.vlan_mode eq 'tag'}
                                    <span class="label label-primary">{if $vlan_name}{$vlan_name|escape} {/if}{$onu.pvid} Pri {$onu.pri|default:0} Tag</span>
                                {else}
                                    <span class="text-muted">—</span>
                                {/if}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">{Lang::T('Optical Diagnostics')}</h3>
                {if $simpleolt_can_debug}
                    <div class="box-tools pull-right">
                        <form method="post" action="{$_url}plugin/simpleolt_onu" style="display:inline">
                            <input type="hidden" name="csrf_token" value="{$simpleolt_csrf}">
                            <input type="hidden" name="id" value="{$onu.id}">
                            <input type="hidden" name="action" value="reboot_onu">
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Reboot this ONU? The customer will disconnect briefly.');">
                                <i class="fa fa-power-off" aria-hidden="true"></i> {Lang::T('Reboot ONU')}
                            </button>
                        </form>
                    </div>
                {/if}
            </div>
            <div class="box-body no-padding">
                <table class="table table-condensed table-striped" style="margin:0; width:100%; table-layout:fixed;">
                    <tbody>
                        <tr>
                            <th style="width:110px; border-top:0">{Lang::T('Rx Power')}</th>
                            <td class="text-right simpleolt-num" style="border-top:0; white-space:normal;">
                                {if $onu.rx_dbm !== null}
                                    <strong class="{if $onu.signal.color eq 'green'}text-green{elseif $onu.signal.color eq 'yellow'}text-yellow{elseif $onu.signal.color eq 'red'}text-red{else}text-muted{/if}">
                                        {$onu.rx_dbm} dBm
                                    </strong>
                                {else}—{/if}
                            </td>
                        </tr>
                        <tr><th>{Lang::T('Tx Power')}</th><td class="text-right simpleolt-num" style="white-space:normal;">{if $onu.tx_dbm !== null}{$onu.tx_dbm} dBm{else}—{/if}</td></tr>
                        <tr><th>{Lang::T('Temperature')}</th><td class="text-right simpleolt-num" style="white-space:normal;">{if $onu.temp_c !== null}{$onu.temp_c} °C{else}—{/if}</td></tr>
                        <tr><th>{Lang::T('Voltage')}</th><td class="text-right simpleolt-num" style="white-space:normal;">{if $onu.volt_v !== null}{$onu.volt_v} V{else}—{/if}</td></tr>
                        <tr><th>{Lang::T('TX Bias')}</th><td class="text-right simpleolt-num" style="white-space:normal;">{if $onu.bias_ma !== null}{$onu.bias_ma} mA{else}—{/if}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">{Lang::T('Connected Devices')} <small class="simpleolt-num text-muted">({$connected_devices|@count})</small></h3>
                {if $simpleolt_can_debug}
                    <div class="box-tools pull-right">
                        <form method="post" action="{$_url}plugin/simpleolt_onu" style="display:inline">
                            <input type="hidden" name="csrf_token" value="{$simpleolt_csrf}">
                            <input type="hidden" name="id" value="{$onu.id}">
                            <input type="hidden" name="action" value="clear_mac">
                            <button type="submit" class="btn btn-sm btn-default" onclick="return confirm('Clear learned MAC addresses on this ONU?');">
                                <i class="fa fa-eraser" aria-hidden="true"></i> {Lang::T('Clear MAC')}
                            </button>
                        </form>
                    </div>
                {/if}
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-condensed table-hover table-striped simpleolt-table">
                    <thead>
                        <tr>
                            <th>{Lang::T('Device MAC')}</th>
                            <th class="text-right">{Lang::T('VLAN')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $connected_devices as $dev}
                            <tr>
                                <td class="simpleolt-mono">
                                    {$dev.mac|escape}
                                    <button type="button" class="btn btn-xs btn-default simpleolt-copy-mac" data-mac="{$dev.mac|escape}" title="{Lang::T('Copy MAC')}" style="margin-inline-start:4px;">
                                        <i class="fa fa-copy" aria-hidden="true"></i>
                                    </button>
                                </td>
                                <td class="text-right simpleolt-num">{if $dev.vlan !== null}{$dev.vlan}{else}—{/if}</td>
                            </tr>
                        {foreachelse}
                            <tr><td colspan="2" class="text-center text-muted">{Lang::T('No connected devices learned.')}</td></tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        {if $simpleolt_can_debug}
        <div class="box box-warning">
            <div class="box-header with-border"><h3 class="box-title">{Lang::T('Support Actions')}</h3></div>
            <div class="box-body">
                <form method="post" action="{$_url}plugin/simpleolt_onu" id="simpleolt-vlan-form" style="margin-block-end:16px">
                    <input type="hidden" name="csrf_token" value="{$simpleolt_csrf}">
                    <input type="hidden" name="id" value="{$onu.id}">
                    <input type="hidden" name="action" value="change_vlan">
                    <label for="simpleolt-isp">{Lang::T('VLAN')}</label>
                    <div class="input-group">
                        <select id="simpleolt-isp" name="isp_id" class="form-control" required>
                            <option value="">{Lang::T('Select VLAN…')}</option>
                            {foreach $isps as $isp}
                                <option value="{$isp.id}" data-mode="{$isp.mode|escape}" data-vlan="{$isp.vlan_id|default:''|escape}">
                                    {$isp.name|escape} ({if $isp.mode eq 'transparent'}{if $isp.vlan_id}{$isp.vlan_id} · {/if}Transparent{else}Tag {$isp.vlan_id} Pri {$isp.pri}{/if})
                                </option>
                            {/foreach}
                        </select>
                        <span class="input-group-btn">
                            <button type="submit" class="btn btn-warning">
                                {Lang::T('Apply')}
                            </button>
                        </span>
                    </div>
                </form>

                <form method="post" action="{$_url}plugin/simpleolt_onu">
                    <input type="hidden" name="csrf_token" value="{$simpleolt_csrf}">
                    <input type="hidden" name="id" value="{$onu.id}">
                    <input type="hidden" name="action" value="update_description">
                    <label for="simpleolt-desc">{Lang::T('Description')}</label>
                    <div class="input-group">
                        <input id="simpleolt-desc" type="text" name="description" value="{$onu.description|default:''|escape}" class="form-control" maxlength="32" pattern="[A-Za-z0-9._@\-]+" required>
                        <span class="input-group-btn">
                            <button type="submit" class="btn btn-default">{Lang::T('Save')}</button>
                        </span>
                    </div>
                </form>
            </div>
        </div>
        {/if}

        <div class="box box-default">
            <div class="box-header with-border"><h3 class="box-title">{Lang::T('Recent Actions')}</h3></div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-condensed">
                    <thead><tr><th>{Lang::T('Time')}</th><th>{Lang::T('User')}</th><th>{Lang::T('Action')}</th><th>{Lang::T('Result')}</th></tr></thead>
                    <tbody>
                        {foreach $history as $h}
                            <tr>
                                <td class="simpleolt-num">{$h.ts}</td>
                                <td>{$h.username|escape}</td>
                                <td>
                                    <code>{$h.action|escape}</code>
                                    {if $h.detail}<small class="text-muted simpleolt-num" style="margin-left:4px">{$h.detail|escape}</small>{/if}
                                </td>
                                <td>
                                    {if $h.result eq 'ok'}<span class="label label-success">OK</span>
                                    {else}<span class="label label-danger" title="{$h.error|escape}">Failed</span>{/if}
                                </td>
                            </tr>
                        {foreachelse}
                            <tr><td colspan="4" class="text-center text-muted">{Lang::T('No actions logged yet.')}</td></tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
            {include file="pagination.tpl"}
        </div>
    </div>
</div>

{literal}
<script>
(function () {
    document.querySelectorAll('.simpleolt-copy-mac').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var val = btn.getAttribute('data-mac') || '';
            if (!val) return;
            var done = function () {
                var old = btn.innerHTML;
                btn.innerHTML = '<i class="fa fa-check" aria-hidden="true"></i>';
                setTimeout(function () { btn.innerHTML = old; }, 1200);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val).then(done).catch(function () {
                    var ta = document.createElement('textarea');
                    ta.value = val;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    done();
                });
            } else {
                var ta = document.createElement('textarea');
                ta.value = val;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                done();
            }
        });
    });

    var form = document.getElementById('simpleolt-vlan-form');
    var select = document.getElementById('simpleolt-isp');
    if (!form || !select) return;
    var confirmed = false;
    form.addEventListener('submit', function (e) {
        if (confirmed) return;
        var opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) return;
        e.preventDefault();
        var vlan = (opt.getAttribute('data-vlan') || '').trim();
        var expected = vlan !== '' ? vlan : 'transparent';
        if (typeof Swal === 'undefined' || !Swal.fire) {
            var typed = window.prompt('Type ' + expected);
            if (typed !== null && typed.trim().toLowerCase() === expected.toLowerCase()) {
                confirmed = true;
                form.submit();
            }
            return;
        }
        Swal.fire({
            title: 'Type ' + expected,
            input: 'text',
            inputPlaceholder: expected,
            showCancelButton: true,
            confirmButtonText: 'Apply',
            preConfirm: function (val) {
                if (!val || val.trim().toLowerCase() !== expected.toLowerCase()) {
                    Swal.showValidationMessage('Type ' + expected);
                    return false;
                }
                return true;
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                confirmed = true;
                form.submit();
            }
        });
    });
})();
</script>
{/literal}

</div>
{include file="sections/footer.tpl"}
