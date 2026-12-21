{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

{if $live_error}
    <div class="alert alert-warning" role="alert">
        <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
        {Lang::T('Live refresh failed:')} {$live_error|escape}
    </div>
{/if}

<div class="row">
    <div class="col-md-6">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title epon-num">
                    {$onu.olt_name|escape} · PON {$onu.pon}:{$onu.onu_id}
                </h3>
                <div class="box-tools pull-right">
                    <a href="{$_url}plugin/eponmanager_onu&id={$onu.id}&refresh=1" class="btn btn-sm btn-primary">
                        <i class="fa fa-refresh" aria-hidden="true"></i> {Lang::T('Refresh Live')}
                    </a>
                </div>
            </div>
            <div class="box-body">
                <dl class="epon-dl">
                    <dt>{Lang::T('Status')}</dt>
                    <dd>
                        {if $onu.status eq 'online'}
                            <span class="label label-success"><i class="fa fa-circle" aria-hidden="true"></i> Online</span>
                        {else}
                            <span class="label label-danger"><i class="fa fa-circle-o" aria-hidden="true"></i> Offline</span>
                        {/if}
                    </dd>
                    <dt>{Lang::T('ONU MAC')}</dt><dd class="epon-mono">{$onu.mac|escape}</dd>
                    <dt>{Lang::T('Description')}</dt><dd>{$onu.description|default:'—'|escape}</dd>
                    <dt>{Lang::T('Vendor / Model')}</dt><dd>{$onu.vendor|default:'—'|escape} {$onu.model|default:''|escape} {if $onu.type}({$onu.type|escape}){/if}</dd>
                    <dt>{Lang::T('FW / HW')}</dt><dd class="epon-num">{$onu.sw_ver|default:'—'|escape} / {$onu.hw_ver|default:'—'|escape}</dd>
                    <dt>{Lang::T('Distance')}</dt><dd class="epon-num">{$onu.distance_m} m</dd>
                    <dt>{Lang::T('Uptime')}</dt><dd class="epon-num">{$onu.uptime_human}</dd>
                    <dt>{Lang::T('Last Offline')}</dt><dd class="epon-num">{$onu.last_dereg_at|default:'—'} {if $onu.last_dereg_reason}({$onu.last_dereg_reason|escape}){/if}</dd>
                    <dt>{Lang::T('Current VLAN')}</dt>
                    <dd class="epon-num">
                        {if $onu.vlan_mode eq 'transparent'}
                            <span class="label label-info">Transparent</span>
                        {elseif $onu.vlan_mode eq 'tag'}
                            <span class="label label-primary">Tag · PVID {$onu.pvid} (Pri {$onu.pri|default:0})</span>
                        {else}
                            <span class="text-muted">— ({Lang::T('click Refresh Live')})</span>
                        {/if}
                    </dd>
                </dl>
            </div>
        </div>

        <div class="box box-info">
            <div class="box-header with-border"><h3 class="box-title">{Lang::T('Optical Diagnostics')}</h3></div>
            <div class="box-body">
                <dl class="epon-dl">
                    <dt>{Lang::T('Rx Power')}</dt>
                    <dd class="epon-num">
                        {if $onu.rx_dbm !== null}
                            <strong class="{if $onu.signal.color eq 'green'}text-green{elseif $onu.signal.color eq 'yellow'}text-yellow{elseif $onu.signal.color eq 'red'}text-red{else}text-muted{/if}">
                                {$onu.rx_dbm} dBm
                            </strong>
                        {else}—{/if}
                    </dd>
                    <dt>{Lang::T('Tx Power')}</dt><dd class="epon-num">{if $onu.tx_dbm !== null}{$onu.tx_dbm} dBm{else}—{/if}</dd>
                    <dt>{Lang::T('Temperature')}</dt><dd class="epon-num">{if $onu.temp_c !== null}{$onu.temp_c} °C{else}—{/if}</dd>
                    <dt>{Lang::T('Voltage')}</dt><dd class="epon-num">{if $onu.volt_v !== null}{$onu.volt_v} V{else}—{/if}</dd>
                    <dt>{Lang::T('TX Bias')}</dt><dd class="epon-num">{if $onu.bias_ma !== null}{$onu.bias_ma} mA{else}—{/if}</dd>
                </dl>
            </div>
        </div>

        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">{Lang::T('Connected Devices')} <small class="epon-num text-muted">({$connected_devices|@count})</small></h3>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-condensed table-hover table-striped epon-table">
                    <thead>
                        <tr>
                            <th>{Lang::T('Device MAC')}</th>
                            <th class="text-right">{Lang::T('VLAN')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $connected_devices as $dev}
                            <tr>
                                <td class="epon-mono">{$dev.mac|escape}</td>
                                <td class="text-right epon-num">{if $dev.vlan !== null}{$dev.vlan}{else}—{/if}</td>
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
        {if $epon_can_debug}
        <div class="box box-warning">
            <div class="box-header with-border"><h3 class="box-title">{Lang::T('Support Actions')}</h3></div>
            <div class="box-body">
                <form method="post" action="{$_url}plugin/eponmanager_onu" class="form-group">
                    <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                    <input type="hidden" name="id" value="{$onu.id}">
                    <input type="hidden" name="action" value="change_vlan">
                    <label for="epon-isp">{Lang::T('Change VLAN / ISP')}</label>
                    <div class="input-group">
                        <select id="epon-isp" name="isp_id" class="form-control" required>
                            <option value="">{Lang::T('Select VLAN profile…')}</option>
                            {foreach $isps as $isp}
                                <option value="{$isp.id}">
                                    {$isp.name|escape} ({if $isp.mode eq 'transparent'}Transparent{else}Tag {$isp.vlan_id} Pri {$isp.pri}{/if})
                                </option>
                            {/foreach}
                        </select>
                        <span class="input-group-btn">
                            <button type="submit" class="btn btn-warning" onclick="return confirm('Apply VLAN change and save config to OLT?');">
                                {Lang::T('Apply')}
                            </button>
                        </span>
                    </div>
                    <p class="help-block">{Lang::T('Verifies live after change and auto-restores previous VLAN on mismatch.')}</p>
                </form>

                <hr>

                <form method="post" action="{$_url}plugin/eponmanager_onu" class="form-group">
                    <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                    <input type="hidden" name="id" value="{$onu.id}">
                    <input type="hidden" name="action" value="update_description">
                    <label for="epon-desc">{Lang::T('Edit ONU Description')}</label>
                    <div class="input-group">
                        <input id="epon-desc" type="text" name="description" value="{$onu.description|default:''|escape}" class="form-control" maxlength="32" pattern="[A-Za-z0-9._@\-]+" required>
                        <span class="input-group-btn">
                            <button type="submit" class="btn btn-default">{Lang::T('Save')}</button>
                        </span>
                    </div>
                    <p class="help-block">{Lang::T('1–32 ASCII chars: letters, numbers, ., _, @, - (no spaces).')}</p>
                </form>

                <hr>

                <div class="epon-actions">
                    <form method="post" action="{$_url}plugin/eponmanager_onu">
                        <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                        <input type="hidden" name="id" value="{$onu.id}">
                        <input type="hidden" name="action" value="clear_mac">
                        <button type="submit" class="btn btn-default" onclick="return confirm('Clear learned MAC addresses on this ONU?');">
                            <i class="fa fa-eraser" aria-hidden="true"></i> {Lang::T('Clear MAC')}
                        </button>
                    </form>

                    <form method="post" action="{$_url}plugin/eponmanager_onu">
                        <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                        <input type="hidden" name="id" value="{$onu.id}">
                        <input type="hidden" name="action" value="reboot_onu">
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Reboot this ONU? The customer will disconnect briefly.');">
                            <i class="fa fa-power-off" aria-hidden="true"></i> {Lang::T('Reboot ONU')}
                        </button>
                    </form>
                </div>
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
                                <td class="epon-num">{$h.ts}</td>
                                <td>{$h.username|escape}</td>
                                <td><code>{$h.action|escape}</code></td>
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
        </div>
    </div>
</div>

</div>
{include file="sections/footer.tpl"}
