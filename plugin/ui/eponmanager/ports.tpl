{include file="sections/header.tpl"}
{include file=$epon_nav_tpl}

{if $ports_error}
    <div class="alert alert-warning" role="alert">
        <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
        {Lang::T('Failed to fetch ports:')} {$ports_error|escape}
    </div>
{/if}

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">{Lang::T('OLT Ports')}</h3>
        {if $olts}
            <div class="box-tools pull-right">
                <form method="get" action="{$_url}plugin/eponmanager_ports" style="display:flex; gap:6px; align-items:center;">
                    <input type="hidden" name="_route" value="plugin/eponmanager_ports">
                    <label for="ports-olt-select" class="sr-only">{Lang::T('OLT')}</label>
                    <select id="ports-olt-select" name="olt_id" class="form-control input-sm" onchange="this.form.submit()">
                        {foreach $olts as $o}
                            <option value="{$o.id}" {if $olt_filter eq $o.id}selected{/if}>{$o.name|escape}</option>
                        {/foreach}
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary epon-btn-icon" style="white-space:nowrap">
                        <i class="fa fa-refresh" aria-hidden="true"></i>{Lang::T('Refresh')}
                    </button>
                </form>
            </div>
        {/if}
    </div>

    {if $ports}
        <div class="epon-faceplate" role="region" aria-label="{Lang::T('OLT Port Faceplate')}">
            <div class="epon-fp-brand">
                <span class="epon-fp-name">{$selected_olt.name|escape}</span>
                {if $selected_olt.model}<span class="epon-fp-model epon-mono">{$selected_olt.model|escape}</span>{/if}
            </div>

            {assign var=has_pon value=false}
            {foreach $ports as $p}{if $p.type eq 'pon'}{assign var=has_pon value=true}{/if}{/foreach}
            {if $has_pon}
                <div class="epon-fp-group">
                    <span class="epon-fp-label">{Lang::T('PON')}</span>
                    <div class="epon-fp-ports">
                        {foreach $ports as $p}
                            {if $p.type eq 'pon'}
                                {assign var=is_up value=(strtolower($p.state) eq 'up')}
                                <button type="button"
                                    class="epon-fp-port {if $is_up}is-up{else}is-down{/if}"
                                    data-port="{$p|@json_encode|escape}"
                                    aria-label="{$p.port|escape} {if $is_up}Up{else}Down{/if}">
                                    <svg class="epon-fp-jack" viewBox="0 0 28 22" fill="none" aria-hidden="true">
                                        <rect x="2" y="2" width="24" height="18" rx="2" fill="#0d1117" stroke="{if $is_up}#3fb950{else}#6e7681{/if}" stroke-width="1.5"/>
                                        <rect x="5" y="6" width="8" height="10" rx="1" fill="#161b22" stroke="#6e7681" stroke-width="1"/>
                                        <rect x="15" y="6" width="8" height="10" rx="1" fill="#161b22" stroke="#6e7681" stroke-width="1"/>
                                        <rect x="8" y="3" width="12" height="2" rx="1" fill="{if $is_up}#3fb950{else}#6e7681{/if}"/>
                                    </svg>
                                    <span class="epon-fp-port-name epon-mono">{$p.port|escape}</span>
                                </button>
                            {/if}
                        {/foreach}
                    </div>
                </div>
            {/if}

            {assign var=has_up value=false}
            {foreach $ports as $p}{if $p.type neq 'pon'}{assign var=has_up value=true}{/if}{/foreach}
            {if $has_up}
                <div class="epon-fp-group">
                    <span class="epon-fp-label">{Lang::T('GE / Uplink')}</span>
                    <div class="epon-fp-ports">
                        {foreach $ports as $p}
                            {if $p.type neq 'pon'}
                                {assign var=is_up value=(strtolower($p.state) eq 'up')}
                                {assign var=is_sfp value=(stripos($p.media|default:'', 'sfp') !== false || stripos($p.media|default:'', 'fiber') !== false || stripos($p.media|default:'', 'combo') !== false)}
                                <button type="button"
                                    class="epon-fp-port {if $is_up}is-up{else}is-down{/if}"
                                    data-port="{$p|@json_encode|escape}"
                                    aria-label="{$p.port|escape} {if $is_up}Up{else}Down{/if}">
                                    {if $is_sfp}
                                        <svg class="epon-fp-jack" viewBox="0 0 28 22" fill="none" aria-hidden="true">
                                            <rect x="2" y="2" width="24" height="18" rx="2" fill="#0d1117" stroke="{if $is_up}#3fb950{else}#6e7681{/if}" stroke-width="1.5"/>
                                            <rect x="5" y="6" width="8" height="10" rx="1" fill="#161b22" stroke="#6e7681" stroke-width="1"/>
                                            <rect x="15" y="6" width="8" height="10" rx="1" fill="#161b22" stroke="#6e7681" stroke-width="1"/>
                                            <rect x="8" y="3" width="12" height="2" rx="1" fill="{if $is_up}#3fb950{else}#6e7681{/if}"/>
                                        </svg>
                                    {else}
                                        <svg class="epon-fp-jack" viewBox="0 0 28 22" fill="none" aria-hidden="true">
                                            <path d="M4 3h20v13h-4v3H8v-3H4V3z" fill="#0d1117" stroke="{if $is_up}#3fb950{else}#6e7681{/if}" stroke-width="1.5" stroke-linejoin="round"/>
                                            <rect x="8" y="5" width="1.5" height="5" fill="{if $is_up}#d29922{else}#6e7681{/if}"/>
                                            <rect x="11" y="5" width="1.5" height="5" fill="{if $is_up}#d29922{else}#6e7681{/if}"/>
                                            <rect x="14" y="5" width="1.5" height="5" fill="{if $is_up}#d29922{else}#6e7681{/if}"/>
                                            <rect x="17" y="5" width="1.5" height="5" fill="{if $is_up}#d29922{else}#6e7681{/if}"/>
                                            <rect x="10" y="15" width="8" height="2.5" rx="0.5" fill="{if $is_up}#3fb950{else}#484f58{/if}"/>
                                        </svg>
                                    {/if}
                                    <span class="epon-fp-port-name epon-mono">{$p.port|escape}</span>
                                </button>
                            {/if}
                        {/foreach}
                    </div>
                </div>
            {/if}
        </div>
    {else}
        <div class="box-body text-center text-muted" style="padding:28px 16px">
            {if $olts}{Lang::T('No ports returned by OLT.')}{else}{Lang::T('No OLTs configured yet.')}{/if}
        </div>
    {/if}
</div>

<div class="modal fade" id="epon-port-modal" tabindex="-1" role="dialog" aria-labelledby="epon-port-modal-title">
    <div class="modal-dialog" role="document" style="max-width:460px; width:auto; margin:16px auto;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="{Lang::T('Close')}"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title epon-mono" id="epon-port-modal-title">{Lang::T('Port Details')}</h4>
            </div>
            <div class="modal-body" id="epon-port-modal-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-primary epon-btn-icon" id="epon-port-refresh-btn">
                    <i class="fa fa-refresh" aria-hidden="true"></i>{Lang::T('Refresh')}
                </button>
                <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">{Lang::T('Close')}</button>
            </div>
        </div>
    </div>
</div>

{literal}
<script>
(function () {
    var portsJsonUrl = '{/literal}{$_url}{literal}plugin/eponmanager_ports&format=json';
    var refreshBtn = document.getElementById('epon-port-refresh-btn');
    var currentOltId = document.getElementById('ports-olt-select') ? document.getElementById('ports-olt-select').value : '';
    var currentPortName = '';
    var currentBtnEl = null;

    function esc(v) {
        return String(v == null || v === '' ? '—' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function renderPortModal(p) {
        var isUp = String(p.state || '').toLowerCase() === 'up';
        var title = document.getElementById('epon-port-modal-title');
        var body = document.getElementById('epon-port-modal-body');
        title.textContent = p.port || 'Port';
        var tagged = Array.isArray(p.tagged_vlans) && p.tagged_vlans.length ? p.tagged_vlans.join(', ') : '—';
        var untagged = Array.isArray(p.untagged_vlans) && p.untagged_vlans.length ? p.untagged_vlans.join(', ') : '—';
        body.innerHTML =
            '<table class="table table-condensed" style="margin:0"><tbody>' +
            '<tr><th style="width:140px; border-top:0">Type</th><td style="border-top:0">' + (p.type === 'pon' ? 'PON' : 'Uplink') + '</td></tr>' +
            '<tr><th>Status</th><td><strong class="' + (isUp ? 'text-green' : 'text-red') + '">' + (isUp ? 'Up' : 'Down') + '</strong></td></tr>' +
            '<tr><th>Description</th><td>' + esc(p.description) + '</td></tr>' +
            '<tr><th>Media</th><td>' + esc(p.media) + '</td></tr>' +
            '<tr><th>Speed / Duplex</th><td class="epon-num">' + esc(p.speed) + (p.duplex ? ' / ' + esc(p.duplex) : '') + '</td></tr>' +
            '<tr><th>Link Type</th><td>' + esc(p.link_type) + '</td></tr>' +
            '<tr><th>PVID</th><td class="epon-num">' + esc(p.pvid) + '</td></tr>' +
            '<tr><th>Tagged VLANs</th><td class="epon-num">' + esc(tagged) + '</td></tr>' +
            '<tr><th>Untagged VLANs</th><td class="epon-num">' + esc(untagged) + '</td></tr>' +
            '<tr><th>Live Rx / Tx</th><td class="epon-num">' + esc(p.rx_rate) + ' / ' + esc(p.tx_rate) + '</td></tr>' +
            '<tr><th>Total Rx / Tx</th><td class="epon-num">' + esc(p.rx_total) + ' / ' + esc(p.tx_total) + '</td></tr>' +
            '<tr><th>Errors (In/Out/CRC)</th><td class="epon-num">' + esc(p.input_errors) + ' / ' + esc(p.output_errors) + ' / ' + esc(p.crc_errors) + '</td></tr>' +
            '</tbody></table>';
    }

    document.querySelectorAll('.epon-fp-port[data-port]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var p = {};
            try { p = JSON.parse(btn.getAttribute('data-port') || '{}'); } catch (e) {}
            currentPortName = p.port || '';
            currentBtnEl = btn;
            renderPortModal(p);
            if (window.jQuery && jQuery.fn.modal) {
                jQuery('#epon-port-modal').modal('show');
            }
        });
    });

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            if (!currentOltId || !currentPortName) return;
            refreshBtn.disabled = true;
            var oldHtml = refreshBtn.innerHTML;
            refreshBtn.innerHTML = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i>';
            fetch(portsJsonUrl + '&olt_id=' + encodeURIComponent(currentOltId) + '&port=' + encodeURIComponent(currentPortName))
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.ok && res.port) {
                        renderPortModal(res.port);
                        if (currentBtnEl) {
                            currentBtnEl.setAttribute('data-port', JSON.stringify(res.port));
                        }
                    } else {
                        var body = document.getElementById('epon-port-modal-body');
                        body.innerHTML = '<div class="alert alert-danger" style="margin:0">' + esc((res && res.error) || 'Failed to refresh port.') + '</div>';
                    }
                })
                .catch(function () {
                    var body = document.getElementById('epon-port-modal-body');
                    body.innerHTML = '<div class="alert alert-danger" style="margin:0">Request failed.</div>';
                })
                .finally(function () {
                    refreshBtn.disabled = false;
                    refreshBtn.innerHTML = oldHtml;
                });
        });
    }
})();
</script>
{/literal}

</div>
{include file="sections/footer.tpl"}
