<link rel="stylesheet" href="{$epon_css_url}">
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
                    <span class="badge epon-num">{$epon_open_alerts}</span>
                {/if}
            </a>
            {if $epon_is_admin}
                <a href="{$_url}plugin/eponmanager_olts" class="btn btn-sm {if $epon_tab eq 'olts'}btn-primary{else}btn-default{/if}">
                    <i class="fa fa-server" aria-hidden="true"></i> {Lang::T('OLTs')}
                </a>
                <a href="{$_url}plugin/eponmanager_isps" class="btn btn-sm {if $epon_tab eq 'isps'}btn-primary{else}btn-default{/if}">
                    <i class="fa fa-tags" aria-hidden="true"></i> {Lang::T('VLANs')}
                </a>
                <a href="{$_url}plugin/eponmanager_logs" class="btn btn-sm {if $epon_tab eq 'logs'}btn-primary{else}btn-default{/if}">
                    <i class="fa fa-list-alt" aria-hidden="true"></i> {Lang::T('Logs')}
                </a>
            {/if}
        </div>

        <div class="epon-nav-meta">
            <span class="label label-default epon-num">v{$epon_version}</span>
            {if $epon_is_admin}
                <a href="{$_url}plugin/eponmanager_update_check" class="btn btn-xs btn-default" title="{Lang::T('Check for updates')}">
                    <i class="fa fa-refresh" aria-hidden="true"></i> {Lang::T('Update Check')}
                </a>
            {/if}
        </div>
    </nav>

    {if $epon_is_admin && $epon_update && $epon_update.available}
        <div class="alert alert-info" role="status">
            <i class="fa fa-arrow-circle-up" aria-hidden="true"></i>
            {Lang::T('EPONManager update available:')} <strong class="epon-num">v{$epon_update.latest}</strong>
            ({Lang::T('installed')} <span class="epon-num">v{$epon_update.current}</span>).
            <a href="{$epon_update.url}" target="_blank" rel="noopener" class="alert-link">{Lang::T('View release')}</a>
        </div>
    {/if}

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
