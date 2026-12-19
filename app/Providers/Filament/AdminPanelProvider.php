<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\ActivityLogWidget;
use App\Filament\Widgets\JadwalHariIniWidget;
use App\Filament\Widgets\PettyCashWidget;
use App\Filament\Widgets\SiswaJatuhTempoWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Althinect\FilamentSpatieRolesPermissions\FilamentSpatieRolesPermissionsPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('behindpelita')
            ->login(\App\Filament\Pages\Auth\Login::class)
            ->brandName('Pelita Ilmu Bimbel')
            ->brandLogo(asset('images/logo-bimbel.png'))
            ->brandLogoHeight('6rem')
            ->homeUrl('/')
            ->favicon(asset('images/logo-bimbel-removebg.png'))
            ->darkMode(false)
            ->font('Plus Jakarta Sans')
            ->globalSearch(\App\Filament\GlobalSearch\ComprehensiveGlobalSearchProvider::class)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->renderHook(
                \Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn () => new \Illuminate\Support\HtmlString('
                    <div class="mt-4 text-center">
                        <a href="' . route('password.request-change') . '"
                           class="login-request-pw-link">
                            <span>Lupa / Ajukan Ubah Password ke Admin?</span>
                        </a>
                    </div>
                '),
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn () => view('filament.components.notification-bell'),
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_END,
                fn () => view('filament.components.onboarding-tour'),
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::SIDEBAR_FOOTER,
                fn () => view('filament.components.sidebar-logout'),
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER,
                fn (): \Illuminate\Contracts\View\View => view('filament.resources.pembayaran-resource.components.sticky-scrollbar'),
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_START,
                fn () => new \Illuminate\Support\HtmlString('
                    <link rel="icon" type="image/png" href="' . asset('images/logo-bimbel-removebg.png') . '">
                    <style>
                        :root, html, body {
                            color-scheme: light !important;
                        }
                        .login-request-pw-link {
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            gap: 6px;
                            font-size: 12px;
                            font-weight: 600;
                            color: #0f766e;
                            padding: 6px 12px;
                            border-radius: 8px;
                            text-decoration: none;
                        }
                        .login-request-pw-link:hover span:first-child {
                            color: #134e4a;
                            text-decoration: underline;
                        }
                        /* ===== LOGIN PAGE BRAND LOGO (6rem) ===== */
                        .fi-simple-layout .fi-logo,
                        .fi-simple-main .fi-logo,
                        .fi-simple-header .fi-logo,
                        .fi-simple-page .fi-logo,
                        .fi-simple-layout img.fi-logo,
                        .fi-simple-main img.fi-logo,
                        .fi-simple-header img.fi-logo,
                        .fi-simple-header .fi-logo img {
                            height: 6rem !important;
                            max-height: 6rem !important;
                            width: auto !important;
                            max-width: 100% !important;
                            object-fit: contain !important;
                            margin: 0 auto !important;
                            display: block !important;
                        }

                        @media (max-width: 1023px) {
                            .fi-main {
                                max-width: 100vw !important;
                                overflow-x: hidden !important;
                            }
                            .fi-sidebar {
                                z-index: 35 !important;
                            }
                            .fi-sidebar-close-overlay {
                                z-index: 34 !important;
                            }
                        }

                        /* ===== TOPBAR / NAVBAR: Putih Gradasi Hijau Tosca + Aksen Kuning + Hijau Gelap ===== */
                        .fi-topbar {
                            background: linear-gradient(90deg, #ffffff 0%, #f0fdfa 45%, #e6f4f3 100%) !important;
                            border-bottom: 2.5px solid #FFE500 !important;
                            box-shadow: 0 2px 10px rgba(25, 56, 54, 0.06) !important;
                        }
                        .fi-topbar nav,
                        .fi-topbar header {
                            background: transparent !important;
                        }
                        .fi-topbar .fi-icon-btn,
                        .fi-topbar button,
                        .fi-topbar svg {
                            color: #193836 !important;
                        }
                        .fi-topbar .fi-topbar-item {
                            color: #193836 !important;
                        }
                        /* ===== TOPBAR SEARCH BAR: Clean, Minimalis, Modern, Perfectly Aligned ===== */
                        .fi-topbar .fi-global-search-ctn {
                            display: flex !important;
                            align-items: center !important;
                        }
                        .fi-topbar .fi-global-search {
                            position: relative !important;
                            display: flex !important;
                            align-items: center !important;
                            width: 100% !important;
                            max-width: 280px !important;
                        }
                        .fi-topbar .fi-global-search-field {
                            position: relative !important;
                            width: 100% !important;
                            display: flex !important;
                            align-items: center !important;
                        }
                        .fi-topbar .fi-global-search-field .fi-input-wrp {
                            position: relative !important;
                            display: flex !important;
                            align-items: center !important;
                            background-color: #f8fafc !important;
                            border: 1px solid #e2e8f0 !important;
                            border-radius: 0.5rem !important;
                            height: 36px !important;
                            min-height: 36px !important;
                            max-height: 36px !important;
                            width: 100% !important;
                            padding: 0 !important;
                            box-shadow: none !important;
                            outline: none !important;
                            transition: all 0.15s ease-in-out !important;
                            --tw-ring-color: transparent !important;
                            --tw-ring-shadow: none !important;
                        }
                        .fi-topbar .fi-global-search-field .fi-input-wrp:hover {
                            background-color: #ffffff !important;
                            border-color: #cbd5e1 !important;
                        }
                        .fi-topbar .fi-global-search-field .fi-input-wrp:focus-within {
                            background-color: #ffffff !important;
                            border-color: #0f766e !important;
                            box-shadow: 0 0 0 1px #0f766e !important;
                        }
                        /* Kontainer prefix & ikon search: Center vertical, padding proporsional */
                        .fi-topbar .fi-global-search-field .fi-input-wrp-prefix {
                            position: absolute !important;
                            left: 0.65rem !important;
                            top: 50% !important;
                            transform: translateY(-50%) !important;
                            display: flex !important;
                            align-items: center !important;
                            justify-content: center !important;
                            padding: 0 !important;
                            margin: 0 !important;
                            border: none !important;
                            pointer-events: none !important;
                            z-index: 5 !important;
                            color: #94a3b8 !important;
                        }
                        .fi-topbar .fi-global-search-field .fi-input-wrp:focus-within .fi-input-wrp-prefix {
                            color: #0f766e !important;
                        }
                        .fi-topbar .fi-global-search-field .fi-input-wrp-prefix svg,
                        .fi-topbar .fi-global-search-field .fi-input-wrp > svg {
                            width: 15px !important;
                            height: 15px !important;
                            color: inherit !important;
                        }
                        .fi-topbar .fi-global-search-field .fi-input-wrp-content-ctn {
                            width: 100% !important;
                            height: 100% !important;
                            display: flex !important;
                            align-items: center !important;
                        }
                        /* Input text field: Jarak proporsional dari ikon ke placeholder */
                        .fi-topbar .fi-global-search-field input.fi-input {
                            width: 100% !important;
                            height: 100% !important;
                            border: none !important;
                            outline: none !important;
                            background: transparent !important;
                            padding-left: 2rem !important;
                            padding-right: 0.75rem !important;
                            padding-top: 0 !important;
                            padding-bottom: 0 !important;
                            line-height: 36px !important;
                            font-size: 0.8125rem !important;
                            color: #1e293b !important;
                            font-weight: 450 !important;
                            box-shadow: none !important;
                            --tw-ring-shadow: none !important;
                            --tw-ring-color: transparent !important;
                            border-radius: 0.5rem !important;
                        }
                        .fi-topbar .fi-global-search-field input.fi-input::placeholder {
                            color: #94a3b8 !important;
                            font-size: 0.8125rem !important;
                            font-weight: 400 !important;
                        }

                        /* Dropdown Hasil Pencarian Global (Selalu dropdown ke bawah input field) */
                        .fi-topbar .fi-global-search-results-ctn {
                            position: absolute !important;
                            top: calc(100% + 0.5rem) !important;
                            left: 0 !important;
                            right: auto !important;
                            bottom: auto !important;
                            width: 380px !important;
                            max-width: 90vw !important;
                            max-height: 420px !important;
                            overflow-y: auto !important;
                            z-index: 9999 !important;
                            border-radius: 0.75rem !important;
                            background: #ffffff !important;
                            border: 1px solid #e2e8f0 !important;
                            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05) !important;
                        }
                        @media (max-width: 640px) {
                            .fi-topbar .fi-global-search-results-ctn {
                                width: calc(100vw - 2rem) !important;
                                left: 50% !important;
                                transform: translateX(-50%) !important;
                            }
                        }

                        .fi-topbar .pelita-bell-btn {
                            color: #193836 !important;
                        }
                        .fi-topbar .pelita-bell-btn:hover {
                            color: #0f766e !important;
                        }

                        /* ===== CHOICES / MULTI-SELECT BADGES (Solid Hijau #0f766e, Kontras Jelas) ===== */
                        .choices__list--multiple .choices__item,
                        .fi-fo-select .choices__list--multiple .choices__item,
                        .fi-fo-select .fi-badge,
                        .fi-select-input-ctn .fi-badge,
                        .fi-select-input-badge,
                        .fi-fo-tags-entry-badge {
                            background-color: #0f766e !important;
                            border: 1px solid #0f766e !important;
                            color: #ffffff !important;
                            font-weight: 700 !important;
                            border-radius: 0.375rem !important;
                            padding: 0.25rem 0.5rem !important;
                        }
                        .choices__list--multiple .choices__item button,
                        .choices__list--multiple .choices__item .choices__button,
                        .fi-fo-select .fi-badge button,
                        .fi-fo-select .fi-badge svg {
                            border-left: 1px solid rgba(255, 255, 255, 0.4) !important;
                            color: #ffffff !important;
                        }
                        .fi-fo-select .fi-badge button,
                        .fi-select-input-ctn .fi-badge button {
                            border-left: none !important;
                            padding-left: 0.2rem !important;
                        }

                        /* ===== SIDEBAR / TOPBAR BRAND LOGO (Diperbesar) ===== */
                        .fi-sidebar-header .fi-logo,
                        .fi-sidebar-header img.fi-logo,
                        .fi-topbar .fi-logo,
                        .fi-topbar img.fi-logo {
                            height: 3.35rem !important;
                            max-height: 3.35rem !important;
                            width: auto !important;
                            object-fit: contain !important;
                        }

                        /* ===== TABLE HEADER: Search + Title + Buttons di 1 Baris Sejajar ===== */
                        .fi-ta-header-ctn {
                            display: flex !important;
                            flex-direction: row !important;
                            align-items: center !important;
                            justify-content: space-between !important;
                            flex-wrap: wrap !important;
                            gap: 0.75rem !important;
                            padding: 0.85rem 1.25rem !important;
                            border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
                        }
                        .fi-ta-header {
                            display: flex !important;
                            flex-direction: row !important;
                            align-items: center !important;
                            padding: 0 !important;
                            margin: 0 !important;
                            border: none !important;
                            box-shadow: none !important;
                            flex-grow: 1 !important;
                        }
                        .fi-ta-header-heading-group {
                            margin: 0 !important;
                            padding: 0 !important;
                            flex-shrink: 0 !important;
                        }
                        .fi-ta-header-heading {
                            font-size: 1.05rem !important;
                            font-weight: 800 !important;
                            color: #193836 !important;
                            margin: 0 !important;
                            white-space: nowrap !important;
                        }
                        .fi-ta-header-toolbar {
                            margin: 0 !important;
                            margin-left: auto !important;
                            padding: 0 !important;
                            border: none !important;
                            display: flex !important;
                            align-items: center !important;
                            justify-content: flex-end !important;
                            gap: 0.5rem !important;
                            flex-wrap: nowrap !important;
                        }
                        .fi-ta-actions {
                            margin: 0 !important;
                            display: flex !important;
                            align-items: center !important;
                            gap: 0.5rem !important;
                        }
                        /* Search field & Button perfect height & vertical centering */
                        .fi-ta-search-field {
                            margin: 0 !important;
                            align-self: center !important;
                            min-width: 220px !important;
                        }
                        .fi-ta-search-field input {
                            border-radius: 0.75rem !important;
                            font-size: 0.825rem !important;
                            height: 2.35rem !important;
                            padding-top: 0 !important;
                            padding-bottom: 0 !important;
                        }
                        .fi-ta-header-toolbar button, .fi-ta-header-toolbar a, .fi-ta-header-toolbar .fi-icon-btn {
                            align-self: center !important;
                            margin: 0 !important;
                        }

                        /* ===== SOLID & BOLD STATUS BADGES ===== */
                        .fi-badge {
                            background-color: #0f766e !important;
                            color: #ffffff !important;
                            font-weight: 800 !important;
                            font-size: 0.7rem !important;
                            padding: 0.2rem 0.6rem !important;
                            border-radius: 0.45rem !important;
                            letter-spacing: 0.03em !important;
                            text-transform: uppercase !important;
                            border: none !important;
                            box-shadow: 0 1px 2px 0 rgba(0,0,0,0.15) !important;
                        }
                        .fi-badge span, .fi-badge div, .fi-badge button, .fi-badge svg { color: #ffffff !important; font-weight: 800 !important; }
                        .fi-badge.fi-color-success, .fi-badge-color-success, [class*="fi-badge-color-success"] { background-color: #16a34a !important; color: #ffffff !important; }
                        .fi-badge.fi-color-danger,  .fi-badge-color-danger,  [class*="fi-badge-color-danger"]  { background-color: #dc2626 !important; color: #ffffff !important; }
                        .fi-badge.fi-color-warning, .fi-badge-color-warning, [class*="fi-badge-color-warning"] { background-color: #d97706 !important; color: #ffffff !important; }
                        .fi-badge.fi-color-info,    .fi-badge-color-info,    [class*="fi-badge-color-info"]    { background-color: #2563eb !important; color: #ffffff !important; }
                        .fi-badge.fi-color-primary, .fi-badge-color-primary, [class*="fi-badge-color-primary"] { background-color: #0f766e !important; color: #ffffff !important; }
                        .fi-badge.fi-color-gray,    .fi-badge-color-gray,    [class*="fi-badge-color-gray"]    { background-color: #475569 !important; color: #ffffff !important; }

                        /* ===== ACTIVE TABLE FILTER INDICATORS (Filter Aktif) ===== */
                        .fi-ta-filter-indicators .fi-badge {
                            background-color: #0f766e !important;
                            border: 1px solid #0f766e !important;
                            border-radius: 0.375rem !important;
                            box-shadow: 0 1px 2px rgba(15, 118, 110, 0.2) !important;
                        }
                        .fi-ta-filter-indicators .fi-badge span,
                        .fi-ta-filter-indicators .fi-badge div {
                            color: #ffffff !important;
                            font-weight: 700 !important;
                        }
                        .fi-ta-filter-indicators .fi-badge button,
                        .fi-ta-filter-indicators .fi-badge svg {
                            color: #ffffff !important;
                            stroke: currentColor !important;
                        }
                        .fi-ta-filter-indicators .fi-badge button:hover svg {
                            color: #fca5a5 !important;
                        }

                        /* ===== ICON BUTTONS ===== */
                        .fi-icon-btn { border-radius: 0.5rem !important; transition: transform 0.15s ease !important; }
                        .fi-icon-btn:hover { transform: scale(1.12) !important; }

                        /* ===== DASHBOARD STATS CARD: More Premium ===== */
                        .fi-wi-stats-overview-stat {
                            border-radius: 1rem !important;
                            border: 1.5px solid rgba(25,56,54,0.1) !important;
                            box-shadow: 0 4px 16px -2px rgba(0,150,136,0.10), 0 1px 4px -1px rgba(0,0,0,0.06) !important;
                            transition: box-shadow 0.2s, transform 0.2s !important;
                            background: linear-gradient(135deg, #fff 70%, #e6f4f3 100%) !important;
                        }
                        .fi-wi-stats-overview-stat:hover {
                            box-shadow: 0 8px 24px -4px rgba(0,150,136,0.18), 0 2px 8px -1px rgba(0,0,0,0.08) !important;
                            transform: translateY(-2px) !important;
                        }
                        .fi-wi-stats-overview-stat-value {
                            font-weight: 900 !important;
                            font-size: 1.7rem !important;
                            color: #193836 !important;
                        }
                        .fi-wi-stats-overview-stat-description {
                            font-size: 0.78rem !important;
                            color: #64748b !important;
                        }

                        /* ===== SIDEBAR: Style Premium ===== */
                        .fi-sidebar-nav-group-label {
                            font-size: 0.65rem !important;
                            font-weight: 700 !important;
                            letter-spacing: 0.1em !important;
                            text-transform: uppercase !important;
                            color: #94a3b8 !important;
                            padding: 0.5rem 0.75rem 0.2rem !important;
                        }
                        .fi-sidebar-item-button {
                            border-radius: 0.6rem !important;
                            transition: background 0.15s, color 0.15s !important;
                        }
                        .fi-sidebar-item-button:hover { background: rgba(0,150,136,0.08) !important; }
                        .fi-sidebar-item-active .fi-sidebar-item-button {
                            background: linear-gradient(90deg, rgba(0,150,136,0.15) 0%, rgba(0,150,136,0.05) 100%) !important;
                            border-left: 3px solid #009688 !important;
                        }

                        /* ===== WIDGET TABLE: Card style & Anti Horizontal Bloat ===== */
                        .fi-ta-wrp {
                            border-radius: 1rem !important;
                            overflow: hidden !important;
                            border: 1.5px solid rgba(25,56,54,0.08) !important;
                            box-shadow: 0 2px 12px -2px rgba(0,0,0,0.07) !important;
                        }
                        .fi-ta-table th:not(.fi-ta-actions-header-cell):not(.fi-ta-selection-cell),
                        .fi-ta-table td:not(:has(> .fi-ta-actions)):not(.fi-ta-selection-cell) {
                            overflow-wrap: break-word;
                        }
                        .fi-ta-table td:has(> .fi-ta-actions),
                        .fi-ta-table th.fi-ta-actions-header-cell,
                        .fi-ta-table td.fi-ta-selection-cell,
                        .fi-ta-table th.fi-ta-selection-cell {
                            white-space: nowrap !important;
                            width: 1% !important;
                        }
                        .fi-ta-table td:has(> .fi-ta-actions) {
                            padding-left: 1rem !important;
                        }
                        .fi-ta-table td:has(> .fi-ta-actions) > .fi-ta-actions {
                            width: max-content !important;
                            min-width: max-content !important;
                            max-width: none !important;
                            flex-wrap: nowrap !important;
                            justify-content: flex-end !important;
                            margin-left: auto !important;
                        }

                        /* ===== MOBILE ACCORDION FAQ CARDS FOR TABLES ===== */
                        @media (max-width: 1023px) {
                            .fi-ta-header-ctn {
                                padding: 0.75rem !important;
                                display: flex !important;
                                flex-direction: column !important;
                                align-items: stretch !important;
                                gap: 0.65rem !important;
                            }
                            .fi-ta-search-field {
                                width: 100% !important;
                                min-width: 100% !important;
                                margin: 0 !important;
                            }
                            .fi-ta-search-field input {
                                width: 100% !important;
                                text-align: left !important;
                                padding-left: 2.25rem !important;
                            }
                            .fi-ta-header { flex-direction: column !important; align-items: stretch !important; }
                            .fi-ta-header-toolbar { margin-left: 0 !important; width: 100% !important; justify-content: space-between !important; }
                            
                            /* Khusus tabel siswa yang dijadikan accordion */
                            .pelita-accordion .fi-ta-table { display: block !important; width: 100% !important; }
                            .pelita-accordion .fi-ta-table > thead { display: none !important; }
                            .pelita-accordion .fi-ta-table > tbody { display: flex !important; flex-direction: column !important; gap: 0.5rem !important; padding: 0.4rem 0.2rem !important; }
                            
                            .pelita-accordion .fi-ta-table > tbody > tr {
                                position: relative !important;
                                cursor: pointer !important;
                                display: flex !important;
                                flex-direction: column !important;
                                background: #ffffff !important;
                                border: 1.5px solid #cbd5e1 !important;
                                border-radius: 0.65rem !important;
                                padding: 0.55rem 0.85rem !important;
                                box-shadow: 0 1px 4px -1px rgba(0, 0, 0, 0.05) !important;
                                transition: all 0.2s ease !important;
                            }
                            
                            /* Chevron Indicator */
                            .pelita-accordion .fi-ta-table > tbody > tr::after {
                                content: "\\25BC";
                                position: absolute;
                                right: 0.85rem;
                                top: 0.65rem;
                                font-size: 0.7rem;
                                font-weight: 800;
                                color: #0f766e;
                                transition: transform 0.2s ease;
                            }
                            .pelita-accordion .fi-ta-table > tbody > tr.is-expanded::after {
                                transform: rotate(180deg);
                            }

                            /* Baris awal: Hanya Nama Lengkap siswa yang muncul (handle tabel dengan/tanpa kolom checkbox) */
                            .pelita-accordion .fi-ta-table > tbody > tr:has(> td.fi-ta-selection-cell) > td:nth-child(2),
                            .pelita-accordion .fi-ta-table > tbody > tr:not(:has(> td.fi-ta-selection-cell)) > td:first-child {
                                display: block !important;
                                padding: 0.1rem 1.5rem 0.1rem 0 !important;
                                border-bottom: none !important;
                                font-size: 0.875rem !important;
                                font-weight: 800 !important;
                                color: #193836 !important;
                                width: 100% !important;
                            }
                            .pelita-accordion .fi-ta-table > tbody > tr:has(> td.fi-ta-selection-cell) > td:nth-child(2) *,
                            .pelita-accordion .fi-ta-table > tbody > tr:not(:has(> td.fi-ta-selection-cell)) > td:first-child * {
                                color: #193836 !important;
                            }

                            /* Detail lain (termasuk checkbox seleksi) sembunyi sampai kartu di-klik */
                            .pelita-accordion .fi-ta-table > tbody > tr:has(> td.fi-ta-selection-cell):not(.is-expanded) > td:not(:nth-child(2)),
                            .pelita-accordion .fi-ta-table > tbody > tr:not(:has(> td.fi-ta-selection-cell)):not(.is-expanded) > td:not(:first-child) {
                                display: none !important;
                            }

                            /* Ketika di-klik / expanded: Buka detail ke bawah */
                            .pelita-accordion .fi-ta-table > tbody > tr.is-expanded:has(> td.fi-ta-selection-cell) > td:nth-child(2),
                            .pelita-accordion .fi-ta-table > tbody > tr.is-expanded:not(:has(> td.fi-ta-selection-cell)) > td:first-child {
                                border-bottom: 1.5px solid #e2e8f0 !important;
                                padding-bottom: 0.45rem !important;
                                margin-bottom: 0.4rem !important;
                            }
                            .pelita-accordion .fi-ta-table > tbody > tr.is-expanded > td:not(.fi-ta-selection-cell) {
                                display: block !important;
                                padding: 0.35rem 0 !important;
                                border-bottom: 1px dashed #e2e8f0 !important;
                                font-size: 0.8rem !important;
                                color: #0f172a !important;
                                width: 100% !important;
                            }
                            .pelita-accordion .fi-ta-table > tbody > tr.is-expanded > td:not(.fi-ta-selection-cell) :not(.fi-badge):not(.fi-badge *):not(svg):not(svg *) {
                                color: #0f172a !important;
                            }
                            .pelita-accordion .fi-ta-table > tbody > tr.is-expanded > td.fi-ta-selection-cell {
                                display: none !important;
                            }
                            .pelita-accordion .fi-ta-table > tbody > tr.is-expanded > td:last-child {
                                border-bottom: none !important;
                                padding-top: 0.55rem !important;
                                display: flex !important;
                                align-items: center !important;
                                justify-content: flex-end !important;
                                flex-wrap: wrap !important;
                                width: 100% !important;
                                gap: 0.5rem !important;
                            }
                            .pelita-accordion .fi-ta-table > tbody > tr.is-expanded > td:has(> .fi-ta-actions) > .fi-ta-actions {
                                width: 100% !important;
                                flex-wrap: wrap !important;
                            }
                        }

                        /* ===== SCROLLABLE CUSTOM SELECTS (Prevent OS select popup scroll-lock) ===== */
                        .pelita-cs-hidden-native {
                            position: absolute !important;
                            width: 1px !important;
                            height: 1px !important;
                            padding: 0 !important;
                            margin: 0 !important;
                            overflow: hidden !important;
                            clip: rect(0, 0, 0, 0) !important;
                            white-space: nowrap !important;
                            border: 0 !important;
                            opacity: 0 !important;
                            pointer-events: none !important;
                        }
                        .pelita-cs-root {
                            position: relative;
                            width: 100%;
                        }
                        .pelita-cs-root--chip {
                            width: auto;
                            display: inline-flex;
                            align-items: center;
                        }
                        .pelita-cs-trigger {
                            width: 100%;
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            gap: 0.5rem;
                            text-align: left;
                            cursor: pointer;
                            user-select: none;
                        }
                        .pelita-cs-trigger:disabled {
                            opacity: 0.55;
                            cursor: not-allowed;
                        }
                        .pelita-cs-trigger--rp {
                            height: 2.35rem;
                            padding: 0.375rem 0.75rem;
                            font-size: 0.8125rem;
                            color: #1f2937;
                            background: #ffffff;
                            border: 1px solid #d1d5db;
                            border-radius: 0.5rem;
                            transition: border-color 0.15s, box-shadow 0.15s;
                        }
                        .pelita-cs-trigger--rp:focus {
                            outline: none;
                            border-color: #0f766e;
                            box-shadow: 0 0 0 2px rgba(15, 118, 110, 0.15);
                        }
                        .pelita-cs-trigger--chip {
                            background: transparent;
                            border: none;
                            color: #ffffff;
                            font-size: 0.75rem;
                            font-weight: 800;
                            padding: 0.1rem 0.25rem;
                            border-radius: 0.25rem;
                        }
                        .pelita-cs-trigger--chip:focus {
                            outline: none;
                        }
                        .pelita-cs-trigger--pagination {
                            padding: 0.375rem 0.65rem;
                            font-size: 0.875rem;
                            line-height: 1.25rem;
                            color: #0f172a;
                            background: transparent;
                            border: none;
                            min-width: 4.25rem;
                        }
                        .pelita-cs-label {
                            overflow: hidden;
                            text-overflow: ellipsis;
                            white-space: nowrap;
                        }
                        .pelita-cs-chevron {
                            width: 0.9rem;
                            height: 0.9rem;
                            flex-shrink: 0;
                            transition: transform 0.15s ease;
                        }
                        .pelita-cs-chevron.is-open {
                            transform: rotate(180deg);
                        }
                        .pelita-cs-menu {
                            position: absolute;
                            left: 0;
                            right: 0;
                            top: calc(100% + 5px);
                            z-index: 80;
                            background: #ffffff;
                            border: 1px solid #cbd5e1;
                            border-radius: 0.65rem;
                            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.14), 0 8px 10px -6px rgba(0, 0, 0, 0.08);
                            max-height: 15.5rem;
                            overflow-y: auto;
                            padding: 0.25rem 0;
                        }
                        .pelita-cs-menu--chip {
                            right: auto;
                            min-width: 13.5rem;
                        }
                        .pelita-cs-menu--up {
                            top: auto;
                            bottom: calc(100% + 6px);
                            min-width: 5.5rem;
                        }
                        .pelita-cs-menu.is-hidden {
                            display: none;
                        }
                        .pelita-cs-group {
                            padding: 0.4rem 0.75rem 0.2rem;
                            font-size: 0.6875rem;
                            font-weight: 800;
                            text-transform: uppercase;
                            letter-spacing: 0.04em;
                            color: #0f766e;
                            background: #f8fafc;
                            border-top: 1px solid #e2e8f0;
                            border-bottom: 1px solid #e2e8f0;
                        }
                        .pelita-cs-group:first-child {
                            border-top: none;
                        }
                        .pelita-cs-option {
                            width: 100%;
                            text-align: left;
                            padding: 0.45rem 0.75rem;
                            font-size: 0.8125rem;
                            color: #1e293b;
                            background: transparent;
                            border: none;
                            cursor: pointer;
                            display: block;
                            transition: background-color 0.12s;
                        }
                        .pelita-cs-option--indented {
                            padding-left: 1.15rem;
                        }
                        .pelita-cs-option:hover:not(:disabled) {
                            background: #f1f5f9;
                        }
                        .pelita-cs-option.is-selected {
                            background: #0f766e;
                            color: #ffffff;
                            font-weight: 700;
                        }
                        .pelita-cs-option:disabled {
                            opacity: 0.45;
                            cursor: not-allowed;
                        }
                        .fi-pagination .fi-input-wrp,
                        .fi-pagination .fi-input-wrp-content-ctn {
                            overflow: visible !important;
                        }
                    </style>
                    <script>
                        function syncPelitaPageClasses() {
                            document.documentElement.classList.remove("dark");
                            try { localStorage.setItem("theme", "light"); } catch (e) {}
                            if (window.innerWidth < 1024 && window.Alpine && window.Alpine.store("sidebar")) {
                                window.Alpine.store("sidebar").close();
                            }
                        }
                        function pelitaMarkOverflowTables() {
                            document.querySelectorAll(".fi-ta").forEach(function(root) {
                                const table = root.querySelector(".fi-ta-table");
                                if (!table || !table.parentElement) return;
                                root.classList.remove("pelita-accordion");
                                if (window.innerWidth > 1023) return;
                                if (table.scrollWidth > table.parentElement.clientWidth + 2) {
                                    root.classList.add("pelita-accordion");
                                }
                            });
                        }
                        let pelitaResizeTimer = null;
                        document.addEventListener("DOMContentLoaded", function() { syncPelitaPageClasses(); pelitaMarkOverflowTables(); });
                        document.addEventListener("livewire:navigated", function() { syncPelitaPageClasses(); pelitaMarkOverflowTables(); });
                        window.addEventListener("resize", function() {
                            clearTimeout(pelitaResizeTimer);
                            pelitaResizeTimer = setTimeout(pelitaMarkOverflowTables, 150);
                            if (window.innerWidth < 1024 && window.Alpine && window.Alpine.store("sidebar")) {
                                window.Alpine.store("sidebar").close();
                            }
                        });
                        document.addEventListener("click", function(e) {
                            if (window.innerWidth > 1023) return;
                            const row = e.target.closest(".pelita-accordion .fi-ta-table > tbody > tr");
                            if (!row) return;
                            if (e.target.closest("button, a, input, select, textarea, .fi-icon-btn, .fi-btn, .choices")) {
                                return;
                            }
                            row.classList.toggle("is-expanded");
                        });
                        function closePelitaCustomSelects(exceptMenu = null) {
                            document.querySelectorAll(".pelita-cs-menu").forEach(menu => {
                                if (menu !== exceptMenu) {
                                    menu.classList.add("is-hidden");
                                    const chevron = menu.parentElement?.querySelector(".pelita-cs-chevron");
                                    if (chevron) chevron.classList.remove("is-open");
                                }
                            });
                        }

                        function enhancePelitaSelect(selectEl) {
                            if (!selectEl || selectEl.dataset.pelitaCsEnhanced === "1") {
                                selectEl?._pelitaCsSync?.();
                                return;
                            }

                            const isRp = selectEl.classList.contains("rp-select");
                            const isChip = !!selectEl.closest(".po-period-chip");
                            const isPagination = !!selectEl.closest(".fi-pagination");
                            if (!isRp && !isChip && !isPagination) return;

                            selectEl.dataset.pelitaCsEnhanced = "1";
                            selectEl.classList.add("pelita-cs-hidden-native");
                            selectEl.setAttribute("aria-hidden", "true");
                            selectEl.tabIndex = -1;

                            if (selectEl.parentElement) {
                                selectEl.parentElement.style.position = "relative";
                            }

                            const root = document.createElement("div");
                            root.setAttribute("wire:ignore", "");
                            root.className = "pelita-cs-root" + (isChip ? " pelita-cs-root--chip" : "");

                            const trigger = document.createElement("button");
                            trigger.type = "button";
                            trigger.className = "pelita-cs-trigger " + (isChip ? "pelita-cs-trigger--chip" : (isPagination ? "pelita-cs-trigger--pagination" : "pelita-cs-trigger--rp"));

                            const label = document.createElement("span");
                            label.className = "pelita-cs-label";

                            const chevron = document.createElementNS("http://www.w3.org/2000/svg", "svg");
                            chevron.setAttribute("viewBox", "0 0 24 24");
                            chevron.setAttribute("fill", "none");
                            chevron.setAttribute("stroke", "currentColor");
                            chevron.setAttribute("stroke-width", "2.5");
                            chevron.setAttribute("class", "pelita-cs-chevron");
                            chevron.innerHTML = "<path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M19 9l-7 7-7-7\" />";

                            trigger.appendChild(label);
                            trigger.appendChild(chevron);

                            const menu = document.createElement("div");
                            menu.className = "pelita-cs-menu is-hidden" + (isChip ? " pelita-cs-menu--chip" : "") + (isPagination ? " pelita-cs-menu--up" : "");
                            menu.setAttribute("role", "listbox");

                            root.appendChild(trigger);
                            root.appendChild(menu);
                            selectEl.insertAdjacentElement("afterend", root);

                            function syncUI() {
                                trigger.disabled = selectEl.disabled;
                                const activeOption = selectEl.options[selectEl.selectedIndex] || selectEl.options[0];
                                label.textContent = activeOption ? activeOption.textContent.trim() : "";

                                function appendOpt(opt, indented) {
                                    const btn = document.createElement("button");
                                    btn.type = "button";
                                    btn.setAttribute("role", "option");
                                    btn.disabled = opt.disabled;
                                    const isSelected = opt.value === selectEl.value;
                                    btn.className = "pelita-cs-option" + (indented ? " pelita-cs-option--indented" : "") + (isSelected ? " is-selected" : "");
                                    btn.textContent = opt.textContent.trim();
                                    btn.addEventListener("click", function(ev) {
                                        ev.stopPropagation();
                                        if (opt.disabled) return;
                                        selectEl.value = opt.value;
                                        closePelitaCustomSelects();
                                        syncUI();
                                        selectEl.dispatchEvent(new Event("change", { bubbles: true }));
                                    });
                                    menu.appendChild(btn);
                                }

                                menu.innerHTML = "";
                                Array.from(selectEl.children).forEach(child => {
                                    if (child.tagName === "OPTGROUP") {
                                        const header = document.createElement("div");
                                        header.className = "pelita-cs-group";
                                        header.textContent = child.label;
                                        menu.appendChild(header);
                                        Array.from(child.children).forEach(opt => {
                                            if (opt.tagName === "OPTION") appendOpt(opt, true);
                                        });
                                    } else if (child.tagName === "OPTION") {
                                        appendOpt(child, false);
                                    }
                                });
                            }

                            trigger.addEventListener("click", function(ev) {
                                ev.stopPropagation();
                                if (selectEl.disabled) return;
                                const willOpen = menu.classList.contains("is-hidden");
                                closePelitaCustomSelects(willOpen ? menu : null);
                                menu.classList.toggle("is-hidden", !willOpen);
                                chevron.classList.toggle("is-open", willOpen);
                            });

                            selectEl.addEventListener("change", syncUI);
                            const observer = new MutationObserver(() => syncUI());
                            observer.observe(selectEl, {
                                childList: true,
                                subtree: true,
                                attributes: true,
                                attributeFilter: ["disabled", "selected"]
                            });

                            selectEl._pelitaCsSync = syncUI;
                            syncUI();
                        }

                        function pelitaEnhanceNativeSelects() {
                            document.querySelectorAll("select.rp-select, .po-period-chip select, .fi-pagination select").forEach(enhancePelitaSelect);
                        }

                        document.addEventListener("DOMContentLoaded", pelitaEnhanceNativeSelects);
                        document.addEventListener("livewire:navigated", pelitaEnhanceNativeSelects);
                        document.addEventListener("livewire:init", function() {
                            if (window.Livewire && typeof window.Livewire.hook === "function") {
                                window.Livewire.hook("morph.updated", () => {
                                    requestAnimationFrame(pelitaEnhanceNativeSelects);
                                    requestAnimationFrame(pelitaMarkOverflowTables);
                                });
                            }
                        });
                        document.addEventListener("click", function(ev) {
                            if (!ev.target.closest(".pelita-cs-root")) {
                                closePelitaCustomSelects();
                            }
                        });
                        document.addEventListener("keydown", function(ev) {
                            if (ev.key === "Escape") {
                                closePelitaCustomSelects();
                            }
                        });
                    </script>
                ')
            )
            ->colors([
                'primary' => [
                    50 => '#e6f4f3',
                    100 => '#b3e0dc',
                    200 => '#80ccc5',
                    300 => '#4db8ae',
                    400 => '#26a99b',
                    500 => '#009688',
                    600 => '#00887a',
                    700 => '#007769',
                    800 => '#006558',
                    900 => '#00463b',
                    950 => '#193836',
                ],
                'gray' => Color::Slate,
                'warning' => [
                    50 => '#fefce8',
                    100 => '#fef9c3',
                    200 => '#fef08a',
                    300 => '#fde047',
                    400 => '#facc15',
                    500 => '#FFE500',
                    600 => '#ca8a04',
                    700 => '#a16207',
                    800 => '#854d0e',
                    900 => '#713f12',
                    950 => '#422006',
                ],
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                StatsOverviewWidget::class,
                PettyCashWidget::class,
                SiswaJatuhTempoWidget::class,
                JadwalHariIniWidget::class,
                ActivityLogWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                \App\Http\Middleware\SecurityHeadersMiddleware::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->plugin(FilamentSpatieRolesPermissionsPlugin::make());
    }
}
