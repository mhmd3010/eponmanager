{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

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
        <table class="table table-hover table-striped epon-table">
            <thead>
                <tr>
                    <th>{Lang::T('Name')}</th>
                    <th>{Lang::T('OLT')}</th>
                    <th>{Lang::T('Mode / VLAN')}</th>
                    <th>{Lang::T('Enabled')}</th>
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
                    </tr>
                {foreachelse}
                    <tr><td colspan="4" class="text-center text-muted">{Lang::T('No VLAN profiles configured.')}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file="pagination.tpl"}
</div>

</div>
{include file="sections/footer.tpl"}
