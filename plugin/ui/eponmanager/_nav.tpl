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
    gap: 12px;
    padding: 16px;
}

.epon-wrap .epon-filter-bar .epon-filter-q {
    flex: 1 1 240px;
    min-width: 0;
}

.epon-wrap .epon-filter-bar .epon-filter-select {
    flex: 0 1 160px;
    min-width: 130px;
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
    padding: 10px 14px;
    font-size: 0.78em;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    white-space: nowrap;
    border-bottom-width: 1px;
}

.epon-wrap .epon-table > tbody > tr > td {
    padding: 10px 14px;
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
    flex-wrap: wrap;
    align-items: center;
    gap: 16px 24px;
    padding: 14px 16px;
    background: #1e2329;
    border-bottom: 1px solid #111418;
    color: #e6edf3;
}

.epon-wrap .epon-fp-brand {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 110px;
}

.epon-wrap .epon-fp-name {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #f0f6fc;
}

.epon-wrap .epon-fp-model {
    font-size: 11px;
    color: #8b949e;
}

.epon-wrap .epon-fp-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}

.epon-wrap .epon-fp-label {
    font-size: 10px;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #8b949e;
}

.epon-wrap .epon-fp-ports {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.epon-wrap .epon-fp-port {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    padding: 6px 8px;
    border-radius: 4px;
    background: #272d35;
    border: 1px solid #373f49;
    color: #c9d1d9;
    text-decoration: none;
    cursor: pointer;
    min-width: 56px;
}

.epon-wrap .epon-fp-port.is-up {
    border-color: #2ea043;
}

.epon-wrap .epon-fp-port.is-down {
    border-color: #484f58;
    opacity: 0.78;
}

.epon-wrap .epon-fp-led {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #da3633;
}

.epon-wrap .epon-fp-port.is-up .epon-fp-led {
    background: #3fb950;
    box-shadow: 0 0 6px rgba(63, 185, 80, 0.85);
}

.epon-wrap .epon-fp-port-name {
    font-size: 10px;
    line-height: 1;
    color: #e6edf3;
}

.epon-wrap .epon-fp-jack {
    width: 28px;
    height: 22px;
    display: block;
}

@media (hover: hover) {
    .epon-wrap .epon-fp-port:hover {
        background: #303841;
        text-decoration: none;
    }
}

.epon-wrap tr.epon-port-highlight > td {
    background-color: rgba(63, 185, 80, 0.14) !important;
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
        min-height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .epon-wrap .btn-xs {
        min-height: 30px;
    }

    .epon-wrap .epon-nav {
        gap: 6px;
    }

    .epon-wrap .epon-nav-tabs {
        width: 100%;
    }

    .epon-wrap .epon-nav-meta {
        width: 100%;
        justify-content: space-between;
        margin-inline-start: 0;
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
            <a href="{$_url}plugin/eponmanager" class="btn btn-sm {if $epon_tab eq 'dashboard'}btn-primary{else}btn-default{/if}">
                <i class="fa fa-dashboard" aria-hidden="true"></i> {Lang::T('Dashboard')}
            </a>
            <a href="{$_url}plugin/eponmanager_onus" class="btn btn-sm {if $epon_tab eq 'onus'}btn-primary{else}btn-default{/if}">
                <i class="fa fa-search" aria-hidden="true"></i> {Lang::T('ONUs')}
            </a>
            <a href="{$_url}plugin/eponmanager_alerts" class="btn btn-sm {if $epon_tab eq 'alerts'}btn-primary{else}btn-default{/if}">
                <i class="fa fa-bell" aria-hidden="true"></i> {Lang::T('Alerts')}
                {if $epon_open_alerts > 0}
                    <span class="badge bg-red epon-num">{$epon_open_alerts}</span>
                {/if}
            </a>
            {if $epon_is_admin}
                <a href="{$_url}plugin/eponmanager_olts" class="btn btn-sm {if $epon_tab eq 'olts'}btn-primary{else}btn-default{/if}">
                    <i class="fa fa-server" aria-hidden="true"></i> {Lang::T('OLTs')}
                </a>
                <a href="{$_url}plugin/eponmanager_isps" class="btn btn-sm {if $epon_tab eq 'isps'}btn-primary{else}btn-default{/if}">
                    <i class="fa fa-tags" aria-hidden="true"></i> {Lang::T('VLANs')}
                </a>
                <a href="{$_url}plugin/eponmanager_ports" class="btn btn-sm {if $epon_tab eq 'ports'}btn-primary{else}btn-default{/if}">
                    <i class="fa fa-plug" aria-hidden="true"></i> {Lang::T('Ports')}
                </a>
                <a href="{$_url}plugin/eponmanager_logs" class="btn btn-sm {if $epon_tab eq 'logs'}btn-primary{else}btn-default{/if}">
                    <i class="fa fa-list-alt" aria-hidden="true"></i> {Lang::T('Logs')}
                </a>
                <a href="{$_url}plugin/eponmanager_settings" class="btn btn-sm {if $epon_tab eq 'settings'}btn-primary{else}btn-default{/if}">
                    <i class="fa fa-cog" aria-hidden="true"></i> {Lang::T('Settings')}
                </a>
            {/if}
        </div>
    </nav>

    <div id="epon-live-status" class="sr-only" role="status" aria-live="polite"></div>

    <script>
    (function () {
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
