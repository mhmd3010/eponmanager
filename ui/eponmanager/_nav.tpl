<style>{literal}
/* EPONManager — minimal theme-safe polish scoped strictly under .epon-wrap.
 * Uses native PHPNuxBill AdminLTE / Bootstrap 3 classes for all colors, surfaces & layout.
 */

.epon-wrap .epon-num {
    font-variant-numeric: tabular-nums;
}

.epon-wrap .epon-mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-variant-numeric: tabular-nums;
    overflow-wrap: break-word;
}

.epon-wrap .epon-nav {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-block-end: 16px;
}

.epon-wrap .epon-nav-tabs {
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    gap: 6px;
    min-width: 0;
    max-width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
    padding-block: 2px;
}

.epon-wrap .epon-nav-tabs::-webkit-scrollbar {
    display: none;
}

.epon-wrap .epon-nav-tabs > .btn {
    flex: 0 0 auto;
    white-space: nowrap;
    padding: 4px 8px;
    font-size: 11px;
    line-height: 1.3;
}

.epon-wrap .epon-nav-meta > .btn {
    padding: 4px 9px;
    font-size: 11px;
    line-height: 1.3;
}

.epon-wrap .epon-nav-meta {
    margin-inline-start: auto;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.epon-wrap .epon-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}

.epon-wrap .epon-truncate {
    max-width: 180px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.epon-wrap .epon-label-cap {
    font-size: 0.78em;
    letter-spacing: 0.05em;
    text-transform: uppercase;
}

.epon-wrap :is(a, button, input, select, textarea):focus-visible {
    outline: 2px solid currentColor;
    outline-offset: 2px;
}

.epon-wrap .modal-body {
    overscroll-behavior: contain;
}

.epon-wrap .epon-overlay {
    position: fixed;
    inset: 0;
    z-index: 2050;
    display: none;
    align-items: center;
    justify-content: center;
    background: rgba(0, 0, 0, 0.35);
}

.epon-wrap .epon-overlay.is-active {
    display: flex;
}

.epon-wrap .epon-overlay-box {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 18px;
    border-radius: 4px;
    background: #ffffff;
    color: #333333;
    font-weight: 600;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
}

.epon-wrap .epon-dl {
    display: grid;
    grid-template-columns: minmax(110px, max-content) minmax(0, 1fr);
    gap: 6px 16px;
    margin-block-end: 0;
}

.epon-wrap .epon-dl dt {
    font-weight: 600;
}

.epon-wrap .epon-dl dd {
    margin-inline-start: 0;
    min-width: 0;
    overflow-wrap: break-word;
    text-align: end;
}

.epon-wrap .epon-help {
    margin: 8px 0 0;
    font-size: 0.9em;
}

.epon-wrap .epon-col-fit {
    width: 1%;
    white-space: nowrap;
}

.epon-wrap .epon-filter-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 8px;
    padding: 12px 14px;
}

.epon-wrap .epon-filter-bar .epon-filter-q {
    flex: 1 1 180px;
    min-width: 140px;
}

.epon-wrap .epon-filter-bar .epon-filter-select {
    flex: 0 1 120px;
    min-width: 100px;
}

.epon-wrap .epon-filter-bar .epon-filter-action {
    flex: 0 0 auto;
}

.epon-wrap .epon-filter-bar .form-group {
    margin-block-end: 0;
}

.epon-wrap .epon-table {
    margin-block-end: 0;
}

.epon-wrap .epon-table > thead > tr > th {
    padding: 6px 10px;
    font-size: 0.78em;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    white-space: nowrap;
    border-bottom-width: 1px;
}

.epon-wrap .epon-table > tbody > tr > td {
    padding: 6px 10px;
    vertical-align: middle;
    white-space: nowrap;
}

.epon-wrap .epon-onu-primary {
    font-weight: 600;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.epon-wrap .epon-onu-sub {
    margin-block-start: 2px;
    font-size: 0.86em;
    line-height: 1.3;
}

.epon-wrap .epon-dot {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
    white-space: nowrap;
}

.epon-wrap .epon-btn-icon {
    padding-inline-start: 8px;
}

.epon-wrap .epon-btn-icon .fa {
    margin-inline-end: 4px;
}

.epon-wrap .epon-faceplate {
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    gap: 20px;
    padding: 16px 18px;
    background: #1e2329;
    color: #e6edf3;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.epon-wrap .epon-fp-brand {
    display: flex;
    flex-direction: column;
    gap: 2px;
    flex: 0 0 auto;
    min-width: 96px;
}

.epon-wrap .epon-fp-name {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #f0f6fc;
    white-space: nowrap;
}

.epon-wrap .epon-fp-model {
    font-size: 11px;
    color: #8b949e;
    white-space: nowrap;
}

.epon-wrap .epon-fp-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 0 0 auto;
}

.epon-wrap .epon-fp-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #e6edf3;
    white-space: nowrap;
    padding-inline: 2px;
}

.epon-wrap .epon-fp-label::before,
.epon-wrap .epon-fp-label::after {
    content: "";
    flex: 1 1 auto;
    height: 7px;
    margin-block-start: 4px;
    border-top: 1.5px solid #c9d1d9;
}

.epon-wrap .epon-fp-label::before {
    border-left: 1.5px solid #c9d1d9;
}

.epon-wrap .epon-fp-label::after {
    border-right: 1.5px solid #c9d1d9;
}

.epon-wrap .epon-fp-ports {
    display: flex;
    flex-wrap: nowrap;
    gap: 10px;
}

.epon-wrap .epon-fp-port {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 8px 10px;
    border-radius: 4px;
    background: transparent;
    border: none;
    color: #c9d1d9;
    text-decoration: none;
    cursor: pointer;
    flex: 0 0 auto;
}

.epon-wrap .epon-fp-port.is-down {
    opacity: 0.65;
}

.epon-wrap .epon-fp-port-name {
    font-size: 10px;
    line-height: 1;
    color: #e6edf3;
    white-space: nowrap;
}

.epon-wrap .epon-fp-jack {
    width: 34px;
    height: 26px;
    display: block;
}

@media (hover: hover) {
    .epon-wrap .epon-fp-port:hover {
        background: rgba(255, 255, 255, 0.08);
        text-decoration: none;
    }
}

.epon-wrap .small-box {
    margin-block-end: 14px;
}

.epon-wrap .small-box > .inner {
    padding: 10px 14px;
}

.epon-wrap .small-box h3 {
    font-size: 26px;
    margin: 0 0 2px;
}

.epon-wrap .small-box p {
    font-size: 13px;
    margin: 0;
}

.epon-wrap .small-box .icon {
    font-size: 56px;
    top: 4px;
    right: 12px;
}

.epon-wrap .small-box > .small-box-footer {
    padding: 4px 0;
    font-size: 12px;
}

@media (max-width: 767px) {
    .epon-wrap .epon-filter-bar {
        padding: 12px;
        gap: 10px;
    }

    .epon-wrap .epon-filter-bar .epon-filter-q,
    .epon-wrap .epon-filter-bar .epon-filter-select,
    .epon-wrap .epon-filter-bar .epon-filter-action {
        flex: 1 1 100%;
    }
}

@media (min-width: 992px) {
    .epon-wrap .epon-equal-row {
        display: flex;
        flex-wrap: wrap;
        align-items: stretch;
    }

    .epon-wrap .epon-equal-row > [class*="col-"] {
        display: flex;
    }

    .epon-wrap .epon-equal-row > [class*="col-"] > .box {
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .epon-wrap .epon-equal-row > [class*="col-"] > .box > .box-body {
        flex: 1 1 auto;
    }
}

@media (hover: hover) {
    .epon-wrap .table-hover > tbody > tr:hover {
        transition: background-color 120ms ease;
    }
}

@media (max-width: 767px) {
    .epon-wrap input.form-control,
    .epon-wrap select.form-control,
    .epon-wrap textarea.form-control {
        font-size: 16px;
        min-height: 44px;
    }

    .epon-wrap .btn {
        min-height: 26px;
        padding: 3px 7px;
        font-size: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
    }

    .epon-wrap .btn-xs,
    .epon-wrap .box-tools .btn {
        min-height: 24px;
        padding: 2px 6px;
    }

    .epon-wrap .box-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px 10px;
    }

    .epon-wrap .box-header > .box-title {
        flex: 1 1 auto;
        min-width: 0;
    }

    .epon-wrap .box-header > .box-tools {
        position: static;
        float: none !important;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
        margin-top: 0;
        margin-inline-start: auto;
    }

    .epon-wrap .epon-nav {
        gap: 8px;
    }

    .epon-wrap .epon-nav-tabs {
        width: 100%;
    }

    .epon-wrap .epon-nav-meta {
        width: 100%;
        margin-inline-start: 0;
    }

    .epon-wrap .epon-nav-meta > .btn {
        width: 100%;
    }

    #epon_footer_brand {
        position: static !important;
        transform: none !important;
        display: block;
        margin-top: 4px;
        text-align: center;
    }
}

@media (prefers-reduced-motion: reduce) {
    .epon-wrap * {
        animation: none !important;
        transition: none !important;
    }
}
{/literal}</style>
<div class="epon-wrap">
    <nav class="epon-nav" aria-label="{Lang::T('EPON Manager Navigation')}">
        <div class="epon-nav-tabs">
            {if $epon_tab neq 'dashboard'}
                <a href="{$_url}plugin/eponmanager" class="btn btn-sm btn-default" onclick="if (window.history.length > 1) { window.history.back(); return false; }">
                    <i class="fa fa-arrow-left" aria-hidden="true"></i> {Lang::T('Back')}
                </a>
            {/if}
            <a href="{$_url}plugin/eponmanager" class="btn btn-sm btn-primary{if $epon_tab eq 'dashboard'} active{/if}">
                <i class="fa fa-dashboard" aria-hidden="true"></i> {Lang::T('Dashboard')}
            </a>
            <button type="button" class="btn btn-sm btn-success epon-btn-icon" id="epon-global-search-btn" data-toggle="modal" data-target="#epon-search-modal">
                <i class="fa fa-search" aria-hidden="true"></i>{Lang::T('Search')}
            </button>
            <a href="{$_url}plugin/eponmanager_alerts" class="btn btn-sm btn-danger{if $epon_tab eq 'alerts'} active{/if}">
                <i class="fa fa-bell" aria-hidden="true"></i> {Lang::T('Alerts')}
                {if $epon_open_alerts > 0}
                    <span class="badge epon-num" style="background:#fff; color:#c9302c;">{$epon_open_alerts}</span>
                {/if}
            </a>
            {if $epon_is_admin}
                <a href="{$_url}plugin/eponmanager_olts" class="btn btn-sm btn-info{if $epon_tab eq 'olts'} active{/if}">
                    <i class="fa fa-server" aria-hidden="true"></i> {Lang::T('OLTs')}
                </a>
                <a href="{$_url}plugin/eponmanager_isps" class="btn btn-sm btn-info{if $epon_tab eq 'isps'} active{/if}">
                    <i class="fa fa-tags" aria-hidden="true"></i> {Lang::T('VLANs')}
                </a>
                <a href="{$_url}plugin/eponmanager_ports" class="btn btn-sm btn-info{if $epon_tab eq 'ports'} active{/if}">
                    <i class="fa fa-plug" aria-hidden="true"></i> {Lang::T('Ports')}
                </a>
                <a href="{$_url}plugin/eponmanager_history" class="btn btn-sm btn-info{if $epon_tab eq 'history'} active{/if}">
                    <i class="fa fa-area-chart" aria-hidden="true"></i> {Lang::T('History')}
                </a>
                <a href="{$_url}plugin/eponmanager_logs" class="btn btn-sm btn-info{if $epon_tab eq 'logs'} active{/if}">
                    <i class="fa fa-list-alt" aria-hidden="true"></i> {Lang::T('Logs')}
                </a>
                <a href="{$_url}plugin/eponmanager_settings" class="btn btn-sm btn-warning{if $epon_tab eq 'settings'} active{/if}">
                    <i class="fa fa-cog" aria-hidden="true"></i> {Lang::T('Settings')}
                </a>
            {/if}
        </div>
    </nav>

    <div class="modal fade" id="epon-search-modal" tabindex="-1" role="dialog" aria-labelledby="epon-search-modal-title">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{Lang::T('Close')}"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="epon-search-modal-title">{Lang::T('Search ONU')}</h4>
                </div>
                <div class="modal-body">
                    <label for="epon-live-q" class="sr-only">{Lang::T('MAC or Description')}</label>
                    <input id="epon-live-q" type="text" class="form-control epon-mono" placeholder="ONU MAC, router MAC, or description (min 2 chars)" autocomplete="off">
                    <div id="epon-live-results" style="margin-top:10px; max-height:340px; overflow-y:auto; overscroll-behavior:contain;"></div>
                </div>
            </div>
        </div>
    </div>

    <div id="epon-overlay" class="epon-overlay" role="status" aria-live="polite" aria-hidden="true">
        <div class="epon-overlay-box">
            <i class="fa fa-spinner fa-spin" aria-hidden="true"></i>
            <span>{Lang::T('Processing…')}</span>
        </div>
    </div>

    <div id="epon-live-status" class="sr-only" role="status" aria-live="polite"></div>

    <script>
    (function () {
        var overlay = document.getElementById('epon-overlay');
        function showOverlay() {
            if (!overlay) return;
            overlay.classList.add('is-active');
            overlay.setAttribute('aria-hidden', 'false');
        }
        function hideOverlay() {
            if (!overlay) return;
            overlay.classList.remove('is-active');
            overlay.setAttribute('aria-hidden', 'true');
        }
        window.addEventListener('pageshow', hideOverlay);

        var wrap = overlay ? overlay.closest('.epon-wrap') : null;
        if (wrap) {
            wrap.addEventListener('submit', function (e) {
                var form = e.target;
                if (!form || e.defaultPrevented) return;
                if (form.target === '_blank') return;
                // Delay 1 tick so inline onclick confirm()/Swal preventDefault cancels it cleanly.
                setTimeout(function () {
                    if (!e.defaultPrevented) showOverlay();
                }, 0);
            });
            wrap.addEventListener('click', function (e) {
                if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
                if (!a) {
                    var tr = e.target && e.target.closest ? e.target.closest('tr[data-href]') : null;
                    if (tr && !e.target.closest('button, input, select, form')) {
                        showOverlay();
                        window.location = tr.getAttribute('data-href');
                    }
                    return;
                }
                var href = a.getAttribute('href') || '';
                if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return;
                if (a.target === '_blank' || a.hasAttribute('data-toggle') || a.hasAttribute('download')) return;
                showOverlay();
            });
        }
        var searchUrl = '{$_url}plugin/eponmanager_onus&format=json&q=';
        var input = document.getElementById('epon-live-q');
        var box = document.getElementById('epon-live-results');
        var timer = null;
        function esc(v) {
            return String(v == null ? '' : v)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }
        if (window.jQuery) {
            jQuery('#epon-search-modal').on('shown.bs.modal', function () {
                if (input) input.focus();
            });
        }
        if (input && box) {
            input.addEventListener('input', function () {
                clearTimeout(timer);
                var q = input.value.trim();
                if (q.length < 2) {
                    box.innerHTML = '';
                    return;
                }
                timer = setTimeout(function () {
                    box.innerHTML = '<p class="text-muted text-center" style="margin:8px 0"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i></p>';
                    fetch(searchUrl + encodeURIComponent(q))
                        .then(function (r) { return r.json(); })
                        .then(function (res) {
                            var items = (res && Array.isArray(res.items)) ? res.items : [];
                            if (!items.length) {
                                box.innerHTML = '<p class="text-muted text-center" style="margin:8px 0">No matching ONUs.</p>';
                                return;
                            }
                            var rows = items.map(function (it) {
                                return '<tr data-href="' + esc(it.url) + '" style="cursor:pointer">' +
                                    '<td class="epon-num" style="white-space:nowrap"><strong>' + esc(it.olt_name) + '</strong> · ' + it.pon + ':' + it.onu_id + '</td>' +
                                    '<td>' + esc(it.description || '—') + '</td>' +
                                    '<td class="epon-mono">' + esc(it.mac) + '</td>' +
                                    '<td class="text-right"><a href="' + esc(it.url) + '" class="btn btn-xs btn-default">Details</a></td>' +
                                    '</tr>';
                            }).join('');
                            box.innerHTML = '<div class="table-responsive"><table class="table table-condensed table-hover table-striped" style="margin:0"><tbody>' + rows + '</tbody></table></div>';
                        })
                        .catch(function () {
                            box.innerHTML = '<p class="text-danger text-center" style="margin:8px 0">Search failed.</p>';
                        });
                }, 200);
            });
        }

        function injectEponFooter() {
            var footer = document.querySelector('.main-footer, .theme-footer, footer');
            if (!footer || document.getElementById('epon_footer_brand')) return;
            var span = document.createElement('span');
            span.id = 'epon_footer_brand';
            span.innerHTML = '<b>EPONManager</b> | <a href="https://t.me/mhmd_3010" target="_blank" rel="noopener noreferrer">Mahmud</a> | V {$epon_version|escape:'javascript'}';
            if (footer.classList.contains('main-footer')) {
                if (window.getComputedStyle(footer).position === 'static') footer.style.position = 'relative';
                span.style.cssText = 'position:absolute; right:20px; top:50%; transform:translateY(-50%); z-index:2;';
            } else {
                span.style.cssText = 'margin-left:auto;';
            }
            footer.appendChild(span);
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', injectEponFooter);
        } else {
            injectEponFooter();
        }
    })();
    </script>
