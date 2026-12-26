<style>{literal}
/* Simple OLT — minimal theme-safe polish scoped strictly under .simpleolt-wrap.
 * Uses native PHPNuxBill AdminLTE / Bootstrap 3 classes for all colors, surfaces & layout.
 */

.simpleolt-wrap .simpleolt-num {
    font-variant-numeric: tabular-nums;
}

.simpleolt-wrap .simpleolt-mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-variant-numeric: tabular-nums;
    overflow-wrap: break-word;
}

.simpleolt-wrap .simpleolt-nav {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-block-end: 16px;
}

.simpleolt-wrap .simpleolt-nav-tabs {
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

.simpleolt-wrap .simpleolt-nav-tabs::-webkit-scrollbar {
    display: none;
}

.simpleolt-wrap .simpleolt-nav-tabs > .btn {
    flex: 0 0 auto;
    white-space: nowrap;
    padding: 4px 8px;
    font-size: 11px;
    line-height: 1.3;
}

.simpleolt-wrap .simpleolt-nav-meta > .btn {
    padding: 4px 9px;
    font-size: 11px;
    line-height: 1.3;
}

.simpleolt-wrap .simpleolt-nav-meta {
    margin-inline-start: auto;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.simpleolt-wrap .simpleolt-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}

.simpleolt-wrap .simpleolt-truncate {
    max-width: 180px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.simpleolt-wrap .simpleolt-label-cap {
    font-size: 0.78em;
    letter-spacing: 0.05em;
    text-transform: uppercase;
}

.simpleolt-wrap :is(a, button, input, select, textarea):focus-visible {
    outline: 2px solid currentColor;
    outline-offset: 2px;
}

.simpleolt-wrap .modal-body {
    overscroll-behavior: contain;
}

.simpleolt-wrap .simpleolt-overlay {
    position: fixed;
    inset: 0;
    z-index: 2050;
    display: none;
    align-items: center;
    justify-content: center;
    background: rgba(0, 0, 0, 0.35);
}

.simpleolt-wrap .simpleolt-overlay.is-active {
    display: flex;
}

.simpleolt-wrap .simpleolt-overlay-box {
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

.simpleolt-wrap .simpleolt-dl {
    display: grid;
    grid-template-columns: minmax(110px, max-content) minmax(0, 1fr);
    gap: 6px 16px;
    margin-block-end: 0;
}

.simpleolt-wrap .simpleolt-dl dt {
    font-weight: 600;
}

.simpleolt-wrap .simpleolt-dl dd {
    margin-inline-start: 0;
    min-width: 0;
    overflow-wrap: break-word;
    text-align: end;
}

.simpleolt-wrap .simpleolt-help {
    margin: 8px 0 0;
    font-size: 0.9em;
}

.simpleolt-wrap .simpleolt-col-fit {
    width: 1%;
    white-space: nowrap;
}

.simpleolt-wrap .simpleolt-filter-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 8px;
    padding: 12px 14px;
}

.simpleolt-wrap .simpleolt-filter-bar .simpleolt-filter-q {
    flex: 1 1 180px;
    min-width: 140px;
}

.simpleolt-wrap .simpleolt-filter-bar .simpleolt-filter-select {
    flex: 0 1 120px;
    min-width: 100px;
}

.simpleolt-wrap .simpleolt-filter-bar .simpleolt-filter-action {
    flex: 0 0 auto;
}

.simpleolt-wrap .simpleolt-filter-bar .form-group {
    margin-block-end: 0;
}

.simpleolt-wrap .simpleolt-table {
    margin-block-end: 0;
}

.simpleolt-wrap .simpleolt-table > thead > tr > th {
    padding: 6px 10px;
    font-size: 0.78em;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    white-space: nowrap;
    border-bottom-width: 1px;
}

.simpleolt-wrap .simpleolt-table > tbody > tr > td {
    padding: 6px 10px;
    vertical-align: middle;
    white-space: nowrap;
}

.simpleolt-wrap .simpleolt-onu-primary {
    font-weight: 600;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.simpleolt-wrap .simpleolt-onu-sub {
    margin-block-start: 2px;
    font-size: 0.86em;
    line-height: 1.3;
}

.simpleolt-wrap .simpleolt-dot {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
    white-space: nowrap;
}

.simpleolt-wrap .simpleolt-btn-icon {
    padding-inline-start: 8px;
}

.simpleolt-wrap .simpleolt-btn-icon .fa {
    margin-inline-end: 4px;
}

.simpleolt-wrap .simpleolt-faceplate {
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

.simpleolt-wrap .simpleolt-fp-brand {
    display: flex;
    flex-direction: column;
    gap: 2px;
    flex: 0 0 auto;
    min-width: 96px;
}

.simpleolt-wrap .simpleolt-fp-name {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #f0f6fc;
    white-space: nowrap;
}

.simpleolt-wrap .simpleolt-fp-model {
    font-size: 11px;
    color: #8b949e;
    white-space: nowrap;
}

.simpleolt-wrap .simpleolt-fp-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 0 0 auto;
}

.simpleolt-wrap .simpleolt-fp-label {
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

.simpleolt-wrap .simpleolt-fp-label::before,
.simpleolt-wrap .simpleolt-fp-label::after {
    content: "";
    flex: 1 1 auto;
    height: 7px;
    margin-block-start: 4px;
    border-top: 1.5px solid #c9d1d9;
}

.simpleolt-wrap .simpleolt-fp-label::before {
    border-left: 1.5px solid #c9d1d9;
}

.simpleolt-wrap .simpleolt-fp-label::after {
    border-right: 1.5px solid #c9d1d9;
}

.simpleolt-wrap .simpleolt-fp-ports {
    display: flex;
    flex-wrap: nowrap;
    gap: 10px;
}

.simpleolt-wrap .simpleolt-fp-port {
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

.simpleolt-wrap .simpleolt-fp-port.is-down {
    opacity: 0.65;
}

.simpleolt-wrap .simpleolt-fp-port-name {
    font-size: 10px;
    line-height: 1;
    color: #e6edf3;
    white-space: nowrap;
}

.simpleolt-wrap .simpleolt-fp-jack {
    width: 34px;
    height: 26px;
    display: block;
}

@media (hover: hover) {
    .simpleolt-wrap .simpleolt-fp-port:hover {
        background: rgba(255, 255, 255, 0.08);
        text-decoration: none;
    }
}

.simpleolt-wrap .small-box {
    margin-block-end: 14px;
}

.simpleolt-wrap .small-box > .inner {
    padding: 10px 14px;
}

.simpleolt-wrap .small-box h3 {
    font-size: 26px;
    margin: 0 0 2px;
}

.simpleolt-wrap .small-box p {
    font-size: 13px;
    margin: 0;
}

.simpleolt-wrap .small-box .icon {
    font-size: 56px;
    top: 4px;
    right: 12px;
}

.simpleolt-wrap .small-box > .small-box-footer {
    padding: 4px 0;
    font-size: 12px;
}

@media (max-width: 767px) {
    .simpleolt-wrap .simpleolt-filter-bar {
        padding: 12px;
        gap: 10px;
    }

    .simpleolt-wrap .simpleolt-filter-bar .simpleolt-filter-q,
    .simpleolt-wrap .simpleolt-filter-bar .simpleolt-filter-select,
    .simpleolt-wrap .simpleolt-filter-bar .simpleolt-filter-action {
        flex: 1 1 100%;
    }
}

@media (min-width: 992px) {
    .simpleolt-wrap .simpleolt-equal-row {
        display: flex;
        flex-wrap: wrap;
        align-items: stretch;
    }

    .simpleolt-wrap .simpleolt-equal-row > [class*="col-"] {
        display: flex;
    }

    .simpleolt-wrap .simpleolt-equal-row > [class*="col-"] > .box {
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .simpleolt-wrap .simpleolt-equal-row > [class*="col-"] > .box > .box-body {
        flex: 1 1 auto;
    }
}

@media (hover: hover) {
    .simpleolt-wrap .table-hover > tbody > tr:hover {
        transition: background-color 120ms ease;
    }
}

@media (max-width: 767px) {
    .simpleolt-wrap input.form-control,
    .simpleolt-wrap select.form-control,
    .simpleolt-wrap textarea.form-control {
        font-size: 16px;
        min-height: 44px;
    }

    .simpleolt-wrap .btn {
        min-height: 26px;
        padding: 3px 7px;
        font-size: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
    }

    .simpleolt-wrap .btn-xs,
    .simpleolt-wrap .box-tools .btn {
        min-height: 24px;
        padding: 2px 6px;
    }

    .simpleolt-wrap .box-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px 10px;
    }

    .simpleolt-wrap .box-header > .box-title {
        flex: 1 1 auto;
        min-width: 0;
    }

    .simpleolt-wrap .box-header > .box-tools {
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

    .simpleolt-wrap .simpleolt-nav {
        gap: 8px;
    }

    .simpleolt-wrap .simpleolt-nav-tabs {
        width: 100%;
    }

    .simpleolt-wrap .simpleolt-nav-meta {
        width: 100%;
        margin-inline-start: 0;
    }

    .simpleolt-wrap .simpleolt-nav-meta > .btn {
        width: 100%;
    }

    #simpleolt_footer_brand {
        position: static !important;
        transform: none !important;
        display: block;
        margin-top: 4px;
        text-align: center;
    }
}

@media (prefers-reduced-motion: reduce) {
    .simpleolt-wrap * {
        animation: none !important;
        transition: none !important;
    }
}
{/literal}</style>
<div class="simpleolt-wrap">
    <nav class="simpleolt-nav" aria-label="{Lang::T('Simple OLT Navigation')}">
        <div class="simpleolt-nav-tabs">
            {if $simpleolt_tab neq 'dashboard'}
                <a href="{$_url}plugin/simpleolt" class="btn btn-sm btn-default" onclick="if (window.history.length > 1) { window.history.back(); return false; }">
                    <i class="fa fa-arrow-left" aria-hidden="true"></i> {Lang::T('Back')}
                </a>
            {/if}
            <a href="{$_url}plugin/simpleolt" class="btn btn-sm btn-primary{if $simpleolt_tab eq 'dashboard'} active{/if}">
                <i class="fa fa-dashboard" aria-hidden="true"></i> {Lang::T('Dashboard')}
            </a>
            <button type="button" class="btn btn-sm btn-success simpleolt-btn-icon" id="simpleolt-global-search-btn" data-toggle="modal" data-target="#simpleolt-search-modal">
                <i class="fa fa-search" aria-hidden="true"></i>{Lang::T('Search')}
            </button>
            <a href="{$_url}plugin/simpleolt_alerts" class="btn btn-sm btn-danger{if $simpleolt_tab eq 'alerts'} active{/if}">
                <i class="fa fa-bell" aria-hidden="true"></i> {Lang::T('Alerts')}
                {if $simpleolt_open_alerts > 0}
                    <span class="badge simpleolt-num" style="background:#fff; color:#c9302c;">{$simpleolt_open_alerts}</span>
                {/if}
            </a>
            {if $simpleolt_is_admin}
                <a href="{$_url}plugin/simpleolt_olts" class="btn btn-sm btn-info{if $simpleolt_tab eq 'olts'} active{/if}">
                    <i class="fa fa-server" aria-hidden="true"></i> {Lang::T('OLTs')}
                </a>
                <a href="{$_url}plugin/simpleolt_isps" class="btn btn-sm btn-info{if $simpleolt_tab eq 'isps'} active{/if}">
                    <i class="fa fa-tags" aria-hidden="true"></i> {Lang::T('VLANs')}
                </a>
                <a href="{$_url}plugin/simpleolt_ports" class="btn btn-sm btn-info{if $simpleolt_tab eq 'ports'} active{/if}">
                    <i class="fa fa-plug" aria-hidden="true"></i> {Lang::T('Ports')}
                </a>
                <a href="{$_url}plugin/simpleolt_logs" class="btn btn-sm btn-info{if $simpleolt_tab eq 'logs'} active{/if}">
                    <i class="fa fa-list-alt" aria-hidden="true"></i> {Lang::T('Logs')}
                </a>
                <a href="{$_url}plugin/simpleolt_settings" class="btn btn-sm btn-warning{if $simpleolt_tab eq 'settings'} active{/if}">
                    <i class="fa fa-cog" aria-hidden="true"></i> {Lang::T('Settings')}
                </a>
            {/if}
        </div>
    </nav>

    <div class="modal fade" id="simpleolt-search-modal" tabindex="-1" role="dialog" aria-labelledby="simpleolt-search-modal-title">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{Lang::T('Close')}"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="simpleolt-search-modal-title">{Lang::T('Search ONU')}</h4>
                </div>
                <div class="modal-body">
                    <label for="simpleolt-live-q" class="sr-only">{Lang::T('MAC or Description')}</label>
                    <input id="simpleolt-live-q" type="text" class="form-control simpleolt-mono" placeholder="ONU MAC, router MAC, or description (min 2 chars)" autocomplete="off">
                    <div id="simpleolt-live-results" style="margin-top:10px; max-height:340px; overflow-y:auto; overscroll-behavior:contain;"></div>
                </div>
            </div>
        </div>
    </div>

    <div id="simpleolt-overlay" class="simpleolt-overlay" role="status" aria-live="polite" aria-hidden="true">
        <div class="simpleolt-overlay-box">
            <i class="fa fa-spinner fa-spin" aria-hidden="true"></i>
            <span>{Lang::T('Processing…')}</span>
        </div>
    </div>

    <div id="simpleolt-live-status" class="sr-only" role="status" aria-live="polite"></div>

    <script>
    (function () {
        var overlay = document.getElementById('simpleolt-overlay');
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

        var wrap = overlay ? overlay.closest('.simpleolt-wrap') : null;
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
        var searchUrl = '{$_url}plugin/simpleolt_onus&format=json&q=';
        var input = document.getElementById('simpleolt-live-q');
        var box = document.getElementById('simpleolt-live-results');
        var timer = null;
        function esc(v) {
            return String(v == null ? '' : v)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }
        if (window.jQuery) {
            jQuery('#simpleolt-search-modal').on('shown.bs.modal', function () {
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
                                    '<td class="simpleolt-num" style="white-space:nowrap"><strong>' + esc(it.olt_name) + '</strong> · ' + it.pon + ':' + it.onu_id + '</td>' +
                                    '<td>' + esc(it.description || '—') + '</td>' +
                                    '<td class="simpleolt-mono">' + esc(it.mac) + '</td>' +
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

        function injectSimpleOltIcon() {
            var icons = document.querySelectorAll('i.simpleolt-menu-icon');
            if (!icons.length) return;
            var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="16" height="16" fill="currentColor" style="vertical-align:-3px; margin-right:6px; display:inline-block;" aria-hidden="true">' +
                '<defs><mask id="solt-m"><rect width="1024" height="1024" fill="#fff"/>' +
                '<path d="M128 456h136q16 0 16 16v128q0 16-16 16h-24v32H152v-32H128q-16 0-16-16v-128q0-16 16-16zm208 0h136q16 0 16 16v128q0 16-16 16h-24v32h-88v-32h-24q-16 0-16-16v-128q0-16 16-16zm216 0h136q16 0 16 16v128q0 16-16 16h-24v32h-88v-32h-24q-16 0-16-16v-128q0-16 16-16zm216 0h136q16 0 16 16v128q0 16-16 16h-24v32h-88v-32h-24q-16 0-16-16v-128q0-16 16-16z" fill="#000"/>' +
                '<circle cx="196" cy="384" r="24" fill="#000"/><circle cx="404" cy="384" r="24" fill="#000"/><circle cx="620" cy="384" r="24" fill="#000"/><circle cx="836" cy="384" r="24" fill="#000"/>' +
                '</mask></defs><rect x="48" y="288" width="928" height="448" rx="56" ry="56" fill="currentColor" mask="url(#solt-m)"/></svg>';
            icons.forEach(function (el) {
                if (el.getAttribute('data-solt-svg')) return;
                el.setAttribute('data-solt-svg', '1');
                el.outerHTML = svg;
            });
        }

        function injectSimpleOltFooter() {
            var footer = document.querySelector('.main-footer, .theme-footer, footer');
            if (!footer || document.getElementById('simpleolt_footer_brand')) return;
            var span = document.createElement('span');
            span.id = 'simpleolt_footer_brand';
            span.innerHTML = '<b>Simple OLT</b> | <a href="https://t.me/mhmd_3010" target="_blank" rel="noopener noreferrer">Mahmud</a> | V {$simpleolt_version|escape:'javascript'}';
            if (footer.classList.contains('main-footer')) {
                if (window.getComputedStyle(footer).position === 'static') footer.style.position = 'relative';
                span.style.cssText = 'position:absolute; right:20px; top:50%; transform:translateY(-50%); z-index:2;';
            } else {
                span.style.cssText = 'margin-left:auto;';
            }
            footer.appendChild(span);
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () {
                injectSimpleOltIcon();
                injectSimpleOltFooter();
            });
        } else {
            injectSimpleOltIcon();
            injectSimpleOltFooter();
        }
    })();
    </script>
