{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

<div class="row">
    <div class="col-md-8">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{Lang::T('VLAN / ISP Profiles')}</h3>
                {if $olts}
                    <div class="box-tools pull-right">
                        <form method="post" action="{$_url}plugin/eponmanager_isps" style="display:flex; gap:6px; align-items:center;">
                            <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                            <input type="hidden" name="action" value="sync_vlans">
                            <label for="sync-vlan-olt" class="sr-only">{Lang::T('OLT')}</label>
                            <select id="sync-vlan-olt" name="olt_id" class="form-control input-sm" required>
                                {foreach $olts as $o}<option value="{$o.id}">{$o.name|escape}</option>{/foreach}
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary epon-btn-icon" style="white-space:nowrap">
                                <i class="fa fa-refresh" aria-hidden="true"></i>{Lang::T('Sync VLANs')}
                            </button>
                        </form>
                    </div>
                {/if}
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>{Lang::T('Name')}</th>
                            <th>{Lang::T('OLT')}</th>
                            <th>{Lang::T('Mode / VLAN')}</th>
                            <th>{Lang::T('Enabled')}</th>
                            <th class="text-right">{Lang::T('Action')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $isps as $i}
                            <tr>
                                <td><strong>{$i.name|escape}</strong></td>
                                <td>{$i.olt_name|default:'All OLTs'|escape}</td>
                                <td class="epon-num">
                                    {if $i.mode eq 'transparent'}
                                        <span class="label label-info">Transparent</span>
                                    {else}
                                        <span class="label label-primary">Tag {$i.vlan_id} · Pri {$i.pri}</span>
                                    {/if}
                                </td>
                                <td>{if $i.enabled}<span class="label label-success">Yes</span>{else}<span class="label label-default">No</span>{/if}</td>
                                <td class="text-right">
                                    <form method="post" action="{$_url}plugin/eponmanager_isps" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="{$i.id}">
                                        <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Delete this VLAN profile?');">{Lang::T('Delete')}</button>
                                    </form>
                                </td>
                            </tr>
                        {foreachelse}
                            <tr><td colspan="5" class="text-center text-muted">{Lang::T('No VLAN profiles configured.')}</td></tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
            {include file="pagination.tpl"}
        </div>
    </div>

    <div class="col-md-4">
        <div class="box box-success">
            <div class="box-header with-border"><h3 class="box-title">{Lang::T('Add VLAN / ISP Profile')}</h3></div>
            <form method="post" action="{$_url}plugin/eponmanager_isps">
                <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                <input type="hidden" name="action" value="save">
                <div class="box-body">
                    <div class="form-group">
                        <label for="isp-name">{Lang::T('Profile Name')}</label>
                        <input id="isp-name" type="text" name="name" class="form-control" required placeholder="ISP-Main">
                    </div>
                    <div class="form-group">
                        <label for="isp-olt">{Lang::T('OLT Scope')}</label>
                        <select id="isp-olt" name="olt_id" class="form-control">
                            <option value="0">{Lang::T('All OLTs')}</option>
                            {foreach $olts as $o}<option value="{$o.id}">{$o.name|escape}</option>{/foreach}
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="isp-mode">{Lang::T('Mode')}</label>
                        <select id="isp-mode" name="mode" class="form-control">
                            <option value="tag">Tag</option>
                            <option value="transparent">Transparent</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-xs-6 form-group">
                            <label for="isp-vlan">{Lang::T('VLAN ID')}</label>
                            <input id="isp-vlan" type="number" name="vlan_id" class="form-control epon-num" min="1" max="4094" placeholder="206">
                        </div>
                        <div class="col-xs-6 form-group">
                            <label for="isp-pri">{Lang::T('Priority')}</label>
                            <input id="isp-pri" type="number" name="pri" class="form-control epon-num" min="0" max="7" value="1">
                        </div>
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="enabled" value="1" checked> {Lang::T('Enabled')}</label>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-success btn-block">{Lang::T('Save Profile')}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="bs-callout bs-callout-info">
    <h4>{Lang::T('About VLAN / ISP Profiles')}</h4>
    <p>{Lang::T('These profiles appear in the Change VLAN dropdown on the ONU page. Use Tag mode with a VLAN ID (1–4094) for tagged services, or Transparent mode (no VLAN ID) for untagged/default traffic. Scope to one OLT or keep All OLTs.')}</p>
</div>

</div>
{include file="sections/footer.tpl"}
