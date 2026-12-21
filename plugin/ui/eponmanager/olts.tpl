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
                                <td>{$o.model|default:'—'|escape}<br><small class="text-muted">{$o.sw_version|default:''|escape}</small></td>
                                <td>
                                    {if $o.status eq 'ok'}<span class="label label-success">OK</span>
                                    {elseif $o.status eq 'error'}<span class="label label-danger">Error</span>
                                    {else}<span class="label label-default">Unknown</span>{/if}
                                </td>
                                <td class="text-right" style="white-space:nowrap">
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
        </div>
    </div>

    <div class="col-md-4">
        <div class="box box-success">
            <div class="box-header with-border"><h3 class="box-title">{Lang::T('Add OLT (Telnet)')}</h3></div>
            <form method="post" action="{$_url}plugin/eponmanager_olts">
                <input type="hidden" name="csrf_token" value="{$epon_csrf}">
                <input type="hidden" name="action" value="save">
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
                    </div>
                    <div class="form-group">
                        <label for="olt-enable">{Lang::T('Enable Password (optional)')}</label>
                        <input id="olt-enable" type="password" name="enable_password" class="form-control" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label for="olt-model">{Lang::T('Model hint (optional)')}</label>
                        <input id="olt-model" type="text" name="model" class="form-control" placeholder="V1601E04-DP or V1600D">
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-success btn-block">{Lang::T('Save OLT')}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="bs-callout bs-callout-info">
    <h4>{Lang::T('OLT Connection Tips')}</h4>
    <p>{Lang::T('Add VSOL EPON OLTs (V1601E or V1600D) using Telnet (default port 23). Passwords are encrypted before saving, and sync always runs in read-only mode. Click Test after saving to verify login.')}</p>
    <p style="margin-top:8px;"><strong>{Lang::T('Cron Sync (every 5 min):')}</strong> <code class="epon-mono">{$epon_cron_cmd|escape}</code></p>
</div>

</div>
{include file="sections/footer.tpl"}
