@php($isAdmin = str_starts_with($variant, 'admin'))

@if ($isAdmin)
    <div class="pl-admin">
        <div class="pl-admin-topbar">
            <div class="pl-admin-topbar-start">
                <span class="skeleton sk-icon-box"></span>
                <span class="skeleton sk-brand"></span>
            </div>
            <div class="pl-admin-topbar-nav">
                <span class="skeleton sk-nav-pill"></span>
                <span class="skeleton sk-nav-pill"></span>
                <span class="skeleton sk-nav-pill"></span>
            </div>
            <div class="pl-admin-topbar-actions">
                <span class="skeleton sk-nav-pill"></span>
                <span class="skeleton sk-nav-pill"></span>
            </div>
        </div>
        <div class="pl-admin-body">
            <aside class="pl-admin-side">
                <div class="pl-admin-side-head">
                    <span class="skeleton sk-brand"></span>
                </div>
                @for ($i = 0; $i < 5; $i++)
                    <div class="pl-side-row">
                        <span class="skeleton sk-side-icon"></span>
                        <span class="skeleton sk-line {{ $i % 3 === 0 ? '' : 'sk-line-short' }}"></span>
                    </div>
                @endfor
                <span class="skeleton sk-side-label"></span>
                @for ($i = 0; $i < 3; $i++)
                    <div class="pl-side-row">
                        <span class="skeleton sk-side-icon"></span>
                        <span class="skeleton sk-line {{ $i === 1 ? 'sk-line-short' : '' }}"></span>
                    </div>
                @endfor
                <span class="skeleton sk-side-label"></span>
                @for ($i = 0; $i < 2; $i++)
                    <div class="pl-side-row">
                        <span class="skeleton sk-side-icon"></span>
                        <span class="skeleton sk-line"></span>
                    </div>
                @endfor
            </aside>
            <div class="pl-admin-main">
                @switch($variant)
                    @case('admin-dashboard')
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <span class="skeleton sk-btn sk-btn-sm"></span>
                        </div>
                        <div class="pl-stats-grid">
                            @for ($i = 0; $i < 4; $i++)
                                <div class="pl-stat-card">
                                    <span class="skeleton sk-line sk-line-short"></span>
                                    <span class="skeleton sk-stat-value"></span>
                                    <span class="skeleton sk-chip"></span>
                                </div>
                            @endfor
                        </div>
                        <div class="pl-split pl-split-admin">
                            <div class="pl-panel">
                                <div class="pl-panel-head">
                                    <span class="skeleton sk-subtitle"></span>
                                    <span class="skeleton sk-chip"></span>
                                </div>
                                <div class="pl-chart">
                                    @foreach ([42, 68, 55, 82, 62, 92, 74, 88] as $height)
                                        <span class="skeleton pl-bar" style="height: {{ $height }}%"></span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="pl-panel">
                                <div class="pl-panel-head">
                                    <span class="skeleton sk-subtitle"></span>
                                    <span class="skeleton sk-chip"></span>
                                </div>
                                @for ($i = 0; $i < 4; $i++)
                                    <div class="pl-activity-row">
                                        <span class="skeleton sk-avatar"></span>
                                        <div class="pl-activity-copy">
                                            <span class="skeleton sk-line"></span>
                                            <span class="skeleton sk-line sk-line-short"></span>
                                        </div>
                                        <span class="skeleton sk-chip"></span>
                                    </div>
                                @endfor
                            </div>
                        </div>
                        <div class="pl-panel">
                            <div class="pl-panel-head">
                                <span class="skeleton sk-subtitle"></span>
                                <span class="skeleton sk-chip"></span>
                            </div>
                            @for ($i = 0; $i < 5; $i++)
                                <div class="pl-table-row pl-table-row-dashboard">
                                    <span class="skeleton sk-chip"></span>
                                    <div class="pl-row-copy">
                                        <span class="skeleton sk-line"></span>
                                        <span class="skeleton sk-line sk-line-short"></span>
                                    </div>
                                    <span class="skeleton sk-chip sk-chip-right"></span>
                                    <span class="skeleton sk-line sk-line-price"></span>
                                </div>
                            @endfor
                        </div>
                        @break

                    @case('admin-table')
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <div class="pl-row">
                                <span class="skeleton sk-btn sk-btn-sm"></span>
                                <span class="skeleton sk-btn sk-btn-sm sk-btn-accent"></span>
                            </div>
                        </div>
                        <div class="pl-toolbar-card">
                            <span class="skeleton sk-input pl-toolbar-search"></span>
                            <span class="skeleton sk-input pl-toolbar-select"></span>
                            <span class="skeleton sk-input pl-toolbar-select"></span>
                            <span class="skeleton sk-btn sk-btn-sm"></span>
                        </div>
                        <div class="pl-panel pl-panel-flush">
                            <div class="pl-table-head">
                                <span class="skeleton sk-check"></span>
                                <span class="skeleton sk-chip"></span>
                                <span class="skeleton sk-chip"></span>
                                <span class="skeleton sk-chip"></span>
                                <span class="skeleton sk-chip"></span>
                                <span class="skeleton sk-chip"></span>
                            </div>
                            @for ($i = 0; $i < 7; $i++)
                                <div class="pl-table-row pl-table-row-admin">
                                    <span class="skeleton sk-check"></span>
                                    <div class="pl-row-media">
                                        <span class="skeleton sk-thumb"></span>
                                        <div class="pl-row-copy">
                                            <span class="skeleton sk-line"></span>
                                            <span class="skeleton sk-line sk-line-short"></span>
                                        </div>
                                    </div>
                                    <span class="skeleton sk-chip"></span>
                                    <span class="skeleton sk-line sk-line-short"></span>
                                    <span class="skeleton sk-chip sk-chip-right"></span>
                                    <div class="pl-row-actions">
                                        <span class="skeleton sk-chip"></span>
                                        <span class="skeleton sk-chip"></span>
                                    </div>
                                </div>
                            @endfor
                            <div class="pl-pagination">
                                <span class="skeleton sk-chip"></span>
                                <span class="skeleton sk-chip"></span>
                                <span class="skeleton sk-chip"></span>
                            </div>
                        </div>
                        @break

                    @case('admin-form')
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <span class="skeleton sk-btn sk-btn-sm"></span>
                        </div>
                        <div class="pl-form-layout">
                            <div class="pl-form-main">
                                @for ($p = 0; $p < 2; $p++)
                                    <div class="pl-panel">
                                        <div class="pl-panel-head">
                                            <span class="skeleton sk-subtitle"></span>
                                        </div>
                                        <div class="pl-fields-grid">
                                            @for ($i = 0; $i < 4; $i++)
                                                <div class="pl-field">
                                                    <span class="skeleton sk-label"></span>
                                                    <span class="skeleton sk-input"></span>
                                                </div>
                                            @endfor
                                            <div class="pl-field pl-field-wide">
                                                <span class="skeleton sk-label"></span>
                                                <span class="skeleton sk-textarea"></span>
                                            </div>
                                        </div>
                                    </div>
                                @endfor
                                <div class="pl-panel">
                                    <div class="pl-panel-head">
                                        <span class="skeleton sk-subtitle"></span>
                                    </div>
                                    <div class="pl-upload-grid">
                                        @for ($i = 0; $i < 4; $i++)
                                            <span class="skeleton sk-upload"></span>
                                        @endfor
                                    </div>
                                </div>
                            </div>
                            <aside class="pl-form-side">
                                <div class="pl-panel">
                                    <div class="pl-panel-head">
                                        <span class="skeleton sk-subtitle"></span>
                                    </div>
                                    <div class="pl-field">
                                        <span class="skeleton sk-label"></span>
                                        <span class="skeleton sk-input"></span>
                                    </div>
                                    <div class="pl-field">
                                        <span class="skeleton sk-label"></span>
                                        <span class="skeleton sk-input"></span>
                                    </div>
                                    <span class="skeleton sk-btn sk-btn-accent sk-btn-full"></span>
                                </div>
                                <div class="pl-panel">
                                    <span class="skeleton sk-line sk-line-short"></span>
                                    <span class="skeleton sk-line"></span>
                                    <span class="skeleton sk-btn sk-btn-sm sk-btn-danger"></span>
                                </div>
                            </aside>
                        </div>
                        @break

                    @case('admin-detail')
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <div class="pl-row">
                                <span class="skeleton sk-chip"></span>
                                <span class="skeleton sk-btn sk-btn-sm"></span>
                                <span class="skeleton sk-btn sk-btn-sm sk-btn-accent"></span>
                            </div>
                        </div>
                        <div class="pl-split pl-split-admin">
                            <div class="pl-panel">
                                <div class="pl-panel-head">
                                    <span class="skeleton sk-subtitle"></span>
                                    <span class="skeleton sk-chip"></span>
                                </div>
                                @for ($i = 0; $i < 4; $i++)
                                    <div class="pl-detail-row">
                                        <span class="skeleton sk-line sk-line-short"></span>
                                        <span class="skeleton sk-line"></span>
                                    </div>
                                @endfor
                                <div class="pl-divider"></div>
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="pl-row-media">
                                        <span class="skeleton sk-thumb"></span>
                                        <div class="pl-row-copy">
                                            <span class="skeleton sk-line"></span>
                                            <span class="skeleton sk-line sk-line-short"></span>
                                        </div>
                                        <span class="skeleton sk-line sk-line-price"></span>
                                    </div>
                                @endfor
                            </div>
                            <aside class="pl-form-side">
                                <div class="pl-panel">
                                    <div class="pl-panel-head">
                                        <span class="skeleton sk-subtitle"></span>
                                    </div>
                                    @for ($i = 0; $i < 4; $i++)
                                        <div class="pl-detail-row">
                                            <span class="skeleton sk-line sk-line-short"></span>
                                            <span class="skeleton sk-line"></span>
                                        </div>
                                    @endfor
                                    <div class="pl-divider"></div>
                                    <div class="pl-detail-row">
                                        <span class="skeleton sk-line sk-line-short"></span>
                                        <span class="skeleton sk-stat-value sk-stat-value-sm"></span>
                                    </div>
                                    <span class="skeleton sk-btn sk-btn-accent sk-btn-full"></span>
                                </div>
                                <div class="pl-panel">
                                    <div class="pl-panel-head">
                                        <span class="skeleton sk-subtitle"></span>
                                    </div>
                                    @for ($i = 0; $i < 3; $i++)
                                        <div class="pl-timeline-row">
                                            <span class="skeleton sk-dot"></span>
                                            <div class="pl-activity-copy">
                                                <span class="skeleton sk-line"></span>
                                                <span class="skeleton sk-line sk-line-short"></span>
                                            </div>
                                        </div>
                                    @endfor
                                </div>
                            </aside>
                        </div>
                        @break

                    @case('admin-report')
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <div class="pl-row">
                                <span class="skeleton sk-btn sk-btn-sm"></span>
                                <span class="skeleton sk-btn sk-btn-sm sk-btn-accent"></span>
                            </div>
                        </div>
                        <div class="pl-toolbar-card">
                            <div class="pl-field">
                                <span class="skeleton sk-label"></span>
                                <span class="skeleton sk-input"></span>
                            </div>
                            <div class="pl-field">
                                <span class="skeleton sk-label"></span>
                                <span class="skeleton sk-input"></span>
                            </div>
                            <div class="pl-field">
                                <span class="skeleton sk-label"></span>
                                <span class="skeleton sk-input"></span>
                            </div>
                            <span class="skeleton sk-btn sk-btn-sm sk-btn-accent"></span>
                        </div>
                        <div class="pl-stats-grid">
                            @for ($i = 0; $i < 4; $i++)
                                <div class="pl-stat-card">
                                    <span class="skeleton sk-line sk-line-short"></span>
                                    <span class="skeleton sk-stat-value"></span>
                                    <span class="skeleton sk-chip"></span>
                                </div>
                            @endfor
                        </div>
                        <div class="pl-split pl-split-admin">
                            <div class="pl-panel">
                                <div class="pl-panel-head">
                                    <span class="skeleton sk-subtitle"></span>
                                    <span class="skeleton sk-chip"></span>
                                </div>
                                <div class="pl-chart pl-chart-report">
                                    @foreach ([35, 52, 48, 70, 64, 86, 72, 95, 80, 68] as $height)
                                        <span class="skeleton pl-bar" style="height: {{ $height }}%"></span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="pl-panel">
                                <div class="pl-panel-head">
                                    <span class="skeleton sk-subtitle"></span>
                                </div>
                                @for ($i = 0; $i < 5; $i++)
                                    <div class="pl-activity-row">
                                        <span class="skeleton sk-side-icon"></span>
                                        <div class="pl-activity-copy">
                                            <span class="skeleton sk-line"></span>
                                            <span class="skeleton sk-line sk-line-short"></span>
                                        </div>
                                        <span class="skeleton sk-line sk-line-price"></span>
                                    </div>
                                @endfor
                            </div>
                        </div>
                        <div class="pl-panel pl-panel-flush">
                            <div class="pl-table-head pl-table-head-report">
                                <span class="skeleton sk-chip"></span>
                                <span class="skeleton sk-chip"></span>
                                <span class="skeleton sk-chip"></span>
                                <span class="skeleton sk-chip"></span>
                            </div>
                            @for ($i = 0; $i < 5; $i++)
                                <div class="pl-table-row pl-table-row-report">
                                    <span class="skeleton sk-line sk-line-short"></span>
                                    <span class="skeleton sk-line"></span>
                                    <span class="skeleton sk-line"></span>
                                    <span class="skeleton sk-line sk-line-price"></span>
                                </div>
                            @endfor
                        </div>
                        @break

                    @case('admin-logs')
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <span class="skeleton sk-btn sk-btn-sm"></span>
                        </div>
                        <div class="pl-panel pl-panel-flush">
                            <div class="pl-toolbar-card pl-toolbar-flush">
                                <span class="skeleton sk-input pl-toolbar-search"></span>
                                <span class="skeleton sk-input pl-toolbar-select"></span>
                                <span class="skeleton sk-btn sk-btn-sm"></span>
                            </div>
                            @for ($i = 0; $i < 7; $i++)
                                <div class="pl-log-row">
                                    <span class="skeleton sk-chip"></span>
                                    <span class="skeleton sk-chip sk-chip-level"></span>
                                    <div class="pl-row-copy">
                                        <span class="skeleton sk-line"></span>
                                        <span class="skeleton sk-line {{ $i % 2 === 0 ? 'sk-line-short' : '' }}"></span>
                                    </div>
                                </div>
                            @endfor
                        </div>
                        @break

                    @default
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                        </div>
                        <div class="pl-panel">
                            <span class="skeleton sk-line"></span>
                            <span class="skeleton sk-line"></span>
                            <span class="skeleton sk-line sk-line-short"></span>
                        </div>
                @endswitch
            </div>
        </div>
    </div>
@else
    <div class="pl-store">
        <div class="pl-store-header">
            <div class="pl-store-header-inner">
                <span class="skeleton sk-brand sk-brand-lg"></span>
                <span class="skeleton sk-search-bar"></span>
                <div class="pl-store-nav">
                    <span class="skeleton sk-nav-pill"></span>
                    <span class="skeleton sk-nav-pill"></span>
                    <span class="skeleton sk-nav-pill sk-nav-pill-cart"></span>
                </div>
            </div>
        </div>
        <div class="pl-store-main">
            @switch($variant)
                @case('home')
                    <div class="pl-home">
                        <div class="pl-hero">
                            <div class="pl-hero-copy">
                                <span class="skeleton sk-pill-sm"></span>
                                <span class="skeleton sk-hero-title"></span>
                                <span class="skeleton sk-hero-title sk-hero-title-short"></span>
                                <span class="skeleton sk-line"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                                <div class="pl-row pl-hero-actions">
                                    <span class="skeleton sk-btn sk-btn-accent sk-btn-wide"></span>
                                    <span class="skeleton sk-btn sk-btn-wide"></span>
                                </div>
                                <div class="pl-row pl-row-sm">
                                    <span class="skeleton sk-chip"></span>
                                    <span class="skeleton sk-chip"></span>
                                    <span class="skeleton sk-chip"></span>
                                </div>
                            </div>
                            <div class="pl-hero-media">
                                <span class="skeleton sk-media-fill"></span>
                                <div class="pl-hero-caption">
                                    <span class="skeleton sk-line sk-line-short"></span>
                                    <span class="skeleton sk-chip"></span>
                                </div>
                            </div>
                        </div>
                        <div class="pl-benefits">
                            @for ($i = 0; $i < 4; $i++)
                                <div class="pl-benefit-card">
                                    <span class="skeleton sk-icon-box"></span>
                                    <div class="pl-activity-copy">
                                        <span class="skeleton sk-line"></span>
                                        <span class="skeleton sk-line sk-line-short"></span>
                                    </div>
                                </div>
                            @endfor
                        </div>
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <span class="skeleton sk-chip"></span>
                        </div>
                        <div class="pl-grid pl-grid-3">
                            @for ($i = 0; $i < 6; $i++)
                                <div class="pl-card">
                                    <span class="skeleton sk-card-media"></span>
                                    <span class="skeleton sk-line"></span>
                                    <span class="skeleton sk-line sk-line-short"></span>
                                    <div class="pl-card-foot">
                                        <span class="skeleton sk-price-line"></span>
                                        <span class="skeleton sk-btn sk-btn-sm sk-btn-round"></span>
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                    @break

                @case('catalog')
                    <div class="pl-catalog">
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title sk-title-lg"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <span class="skeleton sk-pill-sm"></span>
                        </div>
                        <div class="pl-pills">
                            @for ($i = 0; $i < 5; $i++)
                                <span class="skeleton sk-pill-sm {{ $i === 0 ? 'sk-pill-active' : '' }}"></span>
                            @endfor
                        </div>
                        <div class="pl-filter-card">
                            <div class="pl-filter-head">
                                <span class="skeleton sk-line sk-line-short"></span>
                                <span class="skeleton sk-chip"></span>
                            </div>
                            <div class="pl-filter-controls">
                                <span class="skeleton sk-input"></span>
                                <span class="skeleton sk-input"></span>
                                <span class="skeleton sk-input"></span>
                                <span class="skeleton sk-input"></span>
                                <span class="skeleton sk-btn sk-btn-sm sk-btn-accent"></span>
                            </div>
                        </div>
                        <div class="pl-grid pl-grid-3">
                            @for ($i = 0; $i < 6; $i++)
                                <div class="pl-card">
                                    <span class="skeleton sk-card-media"></span>
                                    <span class="skeleton sk-line"></span>
                                    <span class="skeleton sk-line sk-line-short"></span>
                                    <div class="pl-card-foot">
                                        <span class="skeleton sk-price-line"></span>
                                        <span class="skeleton sk-btn sk-btn-sm sk-btn-round"></span>
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                    @break

                @case('product')
                    <div class="pl-product">
                        <div class="pl-breadcrumb">
                            <span class="skeleton sk-chip"></span>
                            <span class="skeleton sk-chip"></span>
                            <span class="skeleton sk-chip"></span>
                        </div>
                        <div class="pl-product-grid">
                            <div class="pl-product-media">
                                <span class="skeleton sk-product-image"></span>
                                <div class="pl-thumbs">
                                    @for ($i = 0; $i < 4; $i++)
                                        <span class="skeleton sk-thumb"></span>
                                    @endfor
                                </div>
                            </div>
                            <div class="pl-product-info">
                                <span class="skeleton sk-title sk-title-lg"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                                <span class="skeleton sk-price-line sk-price-line-lg"></span>
                                <div class="pl-copy-block">
                                    <span class="skeleton sk-line"></span>
                                    <span class="skeleton sk-line"></span>
                                    <span class="skeleton sk-line sk-line-short"></span>
                                </div>
                                <div class="pl-row">
                                    @for ($i = 0; $i < 4; $i++)
                                        <span class="skeleton sk-choice"></span>
                                    @endfor
                                </div>
                                <div class="pl-row pl-product-actions">
                                    <span class="skeleton sk-qty"></span>
                                    <span class="skeleton sk-btn sk-btn-accent sk-btn-wide"></span>
                                </div>
                                <div class="pl-trust-row">
                                    <span class="skeleton sk-chip"></span>
                                    <span class="skeleton sk-chip"></span>
                                    <span class="skeleton sk-chip"></span>
                                </div>
                            </div>
                        </div>
                        <div class="pl-heading-row">
                            <span class="skeleton sk-title"></span>
                        </div>
                        <div class="pl-grid pl-grid-4">
                            @for ($i = 0; $i < 4; $i++)
                                <div class="pl-card">
                                    <span class="skeleton sk-card-media"></span>
                                    <span class="skeleton sk-line"></span>
                                    <span class="skeleton sk-line sk-line-short"></span>
                                </div>
                            @endfor
                        </div>
                    </div>
                    @break

                @case('cart')
                    <div class="pl-cart">
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title sk-title-lg"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                        </div>
                        <div class="pl-split pl-split-cart">
                            <div class="pl-panel">
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="pl-cart-row">
                                        <span class="skeleton sk-cart-thumb"></span>
                                        <div class="pl-row-copy">
                                            <span class="skeleton sk-line"></span>
                                            <span class="skeleton sk-line sk-line-short"></span>
                                            <span class="skeleton sk-chip"></span>
                                        </div>
                                        <span class="skeleton sk-qty"></span>
                                        <span class="skeleton sk-price-line"></span>
                                    </div>
                                @endfor
                            </div>
                            <aside class="pl-summary-card">
                                <span class="skeleton sk-subtitle"></span>
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="pl-summary-row">
                                        <span class="skeleton sk-line sk-line-short"></span>
                                        <span class="skeleton sk-line sk-line-price"></span>
                                    </div>
                                @endfor
                                <div class="pl-divider"></div>
                                <div class="pl-summary-row">
                                    <span class="skeleton sk-subtitle"></span>
                                    <span class="skeleton sk-stat-value sk-stat-value-sm"></span>
                                </div>
                                <span class="skeleton sk-btn sk-btn-accent sk-btn-full"></span>
                                <span class="skeleton sk-line sk-line-short pl-center"></span>
                            </aside>
                        </div>
                    </div>
                    @break

                @case('checkout')
                    <div class="pl-checkout">
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title sk-title-lg"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <span class="skeleton sk-chip"></span>
                        </div>
                        <div class="pl-split pl-split-checkout">
                            <div class="pl-checkout-form">
                                @for ($p = 0; $p < 2; $p++)
                                    <div class="pl-panel">
                                        <div class="pl-panel-head">
                                            <span class="skeleton sk-subtitle"></span>
                                        </div>
                                        <div class="pl-fields-grid">
                                            @for ($i = 0; $i < 4; $i++)
                                                <div class="pl-field">
                                                    <span class="skeleton sk-label"></span>
                                                    <span class="skeleton sk-input"></span>
                                                </div>
                                            @endfor
                                        </div>
                                    </div>
                                @endfor
                            </div>
                            <aside class="pl-summary-card">
                                <span class="skeleton sk-subtitle"></span>
                                @for ($i = 0; $i < 2; $i++)
                                    <div class="pl-row-media">
                                        <span class="skeleton sk-thumb"></span>
                                        <div class="pl-row-copy">
                                            <span class="skeleton sk-line"></span>
                                            <span class="skeleton sk-line sk-line-short"></span>
                                        </div>
                                        <span class="skeleton sk-line sk-line-price"></span>
                                    </div>
                                @endfor
                                <div class="pl-divider"></div>
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="pl-summary-row">
                                        <span class="skeleton sk-line sk-line-short"></span>
                                        <span class="skeleton sk-line sk-line-price"></span>
                                    </div>
                                @endfor
                                <span class="skeleton sk-btn sk-btn-accent sk-btn-full"></span>
                            </aside>
                        </div>
                    </div>
                    @break

                @case('checkout-success')
                    <div class="pl-success">
                        <div class="pl-success-card">
                            <span class="skeleton sk-success-icon"></span>
                            <span class="skeleton sk-title sk-title-lg"></span>
                            <span class="skeleton sk-line sk-line-short"></span>
                            <div class="pl-success-details">
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="pl-summary-row">
                                        <span class="skeleton sk-line sk-line-short"></span>
                                        <span class="skeleton sk-line sk-line-price"></span>
                                    </div>
                                @endfor
                            </div>
                            <div class="pl-row pl-center">
                                <span class="skeleton sk-btn sk-btn-accent"></span>
                                <span class="skeleton sk-btn"></span>
                            </div>
                        </div>
                    </div>
                    @break

                @case('auth')
                    <div class="pl-auth">
                        <div class="pl-auth-card">
                            <span class="skeleton sk-success-icon"></span>
                            <span class="skeleton sk-title sk-title-lg"></span>
                            <span class="skeleton sk-line sk-line-short pl-center"></span>
                            <span class="skeleton sk-social-btn"></span>
                            <div class="pl-auth-divider">
                                <span></span>
                                <span class="skeleton sk-chip"></span>
                                <span></span>
                            </div>
                            @for ($i = 0; $i < 2; $i++)
                                <div class="pl-field">
                                    <span class="skeleton sk-label"></span>
                                    <span class="skeleton sk-input"></span>
                                </div>
                            @endfor
                            <span class="skeleton sk-btn sk-btn-accent sk-btn-full"></span>
                            <span class="skeleton sk-line sk-line-short pl-center"></span>
                        </div>
                    </div>
                    @break

                @case('orders')
                    <div class="pl-orders">
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title sk-title-lg"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <span class="skeleton sk-chip"></span>
                        </div>
                        @for ($i = 0; $i < 3; $i++)
                            <div class="pl-panel pl-order-card">
                                <div class="pl-order-head">
                                    <span class="skeleton sk-subtitle"></span>
                                    <span class="skeleton sk-chip"></span>
                                </div>
                                <div class="pl-order-body">
                                    @for ($j = 0; $j < 2; $j++)
                                        <div class="pl-row-media">
                                            <span class="skeleton sk-thumb"></span>
                                            <div class="pl-row-copy">
                                                <span class="skeleton sk-line"></span>
                                                <span class="skeleton sk-line sk-line-short"></span>
                                            </div>
                                            <span class="skeleton sk-line sk-line-price"></span>
                                        </div>
                                    @endfor
                                </div>
                                <div class="pl-order-foot">
                                    <span class="skeleton sk-line sk-line-short"></span>
                                    <span class="skeleton sk-btn sk-btn-sm"></span>
                                </div>
                            </div>
                        @endfor
                    </div>
                    @break

                @case('order-detail')
                    <div class="pl-order-detail">
                        <div class="pl-breadcrumb">
                            <span class="skeleton sk-chip"></span>
                            <span class="skeleton sk-chip"></span>
                        </div>
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title sk-title-lg"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <span class="skeleton sk-chip"></span>
                        </div>
                        <div class="pl-split pl-split-cart">
                            <div class="pl-panel">
                                <div class="pl-panel-head">
                                    <span class="skeleton sk-subtitle"></span>
                                </div>
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="pl-row-media">
                                        <span class="skeleton sk-thumb"></span>
                                        <div class="pl-row-copy">
                                            <span class="skeleton sk-line"></span>
                                            <span class="skeleton sk-line sk-line-short"></span>
                                        </div>
                                        <span class="skeleton sk-line sk-line-price"></span>
                                    </div>
                                @endfor
                            </div>
                            <aside class="pl-form-side">
                                <div class="pl-summary-card">
                                    <span class="skeleton sk-subtitle"></span>
                                    @for ($i = 0; $i < 4; $i++)
                                        <div class="pl-summary-row">
                                            <span class="skeleton sk-line sk-line-short"></span>
                                            <span class="skeleton sk-line sk-line-price"></span>
                                        </div>
                                    @endfor
                                    <div class="pl-divider"></div>
                                    <span class="skeleton sk-btn sk-btn-full"></span>
                                </div>
                            </aside>
                        </div>
                    </div>
                    @break

                @case('wishlist')
                    <div class="pl-wishlist">
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title sk-title-lg"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                            <span class="skeleton sk-chip"></span>
                        </div>
                        <div class="pl-grid pl-grid-4">
                            @for ($i = 0; $i < 4; $i++)
                                <div class="pl-card">
                                    <span class="skeleton sk-card-media"></span>
                                    <span class="skeleton sk-line"></span>
                                    <span class="skeleton sk-line sk-line-short"></span>
                                    <div class="pl-card-foot">
                                        <span class="skeleton sk-price-line"></span>
                                        <span class="skeleton sk-btn sk-btn-sm sk-btn-round"></span>
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                    @break

                @case('account')
                    <div class="pl-account">
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title sk-title-lg"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                        </div>
                        <div class="pl-split pl-split-cart">
                            <div class="pl-form-main">
                                @for ($p = 0; $p < 2; $p++)
                                    <div class="pl-panel">
                                        <div class="pl-panel-head">
                                            <span class="skeleton sk-subtitle"></span>
                                        </div>
                                        <div class="pl-fields-grid">
                                            @for ($i = 0; $i < 2; $i++)
                                                <div class="pl-field">
                                                    <span class="skeleton sk-label"></span>
                                                    <span class="skeleton sk-input"></span>
                                                </div>
                                            @endfor
                                        </div>
                                    </div>
                                @endfor
                            </div>
                            <aside class="pl-summary-card">
                                <div class="pl-activity-row">
                                    <span class="skeleton sk-avatar"></span>
                                    <div class="pl-activity-copy">
                                        <span class="skeleton sk-line"></span>
                                        <span class="skeleton sk-line sk-line-short"></span>
                                    </div>
                                </div>
                                <div class="pl-divider"></div>
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="pl-side-row">
                                        <span class="skeleton sk-side-icon"></span>
                                        <span class="skeleton sk-line"></span>
                                    </div>
                                @endfor
                                <span class="skeleton sk-btn sk-btn-full"></span>
                            </aside>
                        </div>
                    </div>
                    @break

                @case('page')
                    <div class="pl-content-page">
                        <span class="skeleton sk-title sk-title-lg"></span>
                        <span class="skeleton sk-line sk-line-short"></span>
                        <div class="pl-copy-block pl-copy-block-lg">
                            @for ($i = 0; $i < 5; $i++)
                                <span class="skeleton sk-line {{ $i === 4 ? 'sk-line-short' : '' }}"></span>
                            @endfor
                        </div>
                        <span class="skeleton sk-content-media"></span>
                        <div class="pl-copy-block">
                            @for ($i = 0; $i < 3; $i++)
                                <span class="skeleton sk-line {{ $i === 2 ? 'sk-line-short' : '' }}"></span>
                            @endfor
                        </div>
                    </div>
                    @break

                @default
                    <div class="pl-fallback">
                        <div class="pl-heading-row">
                            <div class="pl-heading-copy">
                                <span class="skeleton sk-title sk-title-lg"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                        </div>
                        <div class="pl-panel">
                            <div class="pl-copy-block">
                                <span class="skeleton sk-line"></span>
                                <span class="skeleton sk-line"></span>
                                <span class="skeleton sk-line sk-line-short"></span>
                            </div>
                        </div>
                    </div>
            @endswitch
        </div>
    </div>
@endif
