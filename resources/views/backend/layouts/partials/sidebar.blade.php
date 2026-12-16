<nav id="sidebar" aria-label="Main Navigation">
    <div class="content-header">
        <a class="fw-semibold text-dual" href="{{ route('dashboard') }}">
            <span class="smini-visible">
                <i class="fa fa-circle-notch text-primary"></i>
            </span>
            <span class="smini-hide fs-5 tracking-wider">{{ config('app.name') }}</span>
        </a>
        <div>
            <button type="button" class="btn btn-sm btn-alt-secondary" data-toggle="layout"
                data-action="dark_mode_toggle">
                <i class="far fa-moon"></i>
            </button>
            <div class="dropdown d-inline-block ms-1">
                <button type="button" class="btn btn-sm btn-alt-secondary" id="sidebar-themes-dropdown"
                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fa fa-brush"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end fs-sm smini-hide border-0"
                    aria-labelledby="sidebar-themes-dropdown">
                    <a class="dropdown-item fw-medium" data-toggle="layout" data-action="sidebar_style_light"
                        href="javascript:void(0)">
                        <span>{{ __('Sidebar Light') }}</span>
                    </a>
                    <a class="dropdown-item fw-medium" data-toggle="layout" data-action="sidebar_style_dark"
                        href="javascript:void(0)">
                        <span>{{ __('Sidebar Dark') }}</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item fw-medium" data-toggle="layout" data-action="header_style_light"
                        href="javascript:void(0)">
                        <span>{{ __('Header Light') }}</span>
                    </a>
                    <a class="dropdown-item fw-medium" data-toggle="layout" data-action="header_style_dark"
                        href="javascript:void(0)">
                        <span>{{ __('Header Dark') }}</span>
                    </a>
                </div>
            </div>
            <a class="d-lg-none btn btn-sm btn-alt-secondary ms-1" data-toggle="layout" data-action="sidebar_close"
                href="javascript:void(0)">
                <i class="fa fa-fw fa-times"></i>
            </a>
        </div>
    </div>
    <div class="js-sidebar-scroll">
        <div class="content-side">
            <ul class="nav-main">
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                        href="{{ route('dashboard') }}">
                        <i class="nav-main-link-icon si si-speedometer"></i>
                        <span class="nav-main-link-name">{{ __('navigation.dashboard') }}</span>
                    </a>
                </li>

                <li class="nav-main-heading">{{ __('navigation.company_accounts') }}</li>

                <li class="nav-main-item {{ request()->routeIs('companies.*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                        aria-expanded="false" href="#">
                        <i class="nav-main-link-icon fas fa-users"></i>
                        <span class="nav-main-link-name">{{ __('navigation.company') }}</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('companies.index') ? 'active' : '' }}"
                                href="{{ route('companies.index') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-list me-2"></i>{{ __('navigation.all_companies') }}
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('companies.create') ? 'active' : '' }}"
                                href="{{ route('companies.create') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-plus-circle me-2"></i>{{ __('navigation.new_company') }}
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('companies.trashed') ? 'active' : '' }}"
                                href="{{ route('companies.trashed') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-trash-alt me-2"></i>{{ __('navigation.deleted_companies') }}
                                </span>
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-main-item {{ request()->routeIs('invoices.*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                        aria-expanded="false" href="#">
                        <i class="nav-main-link-icon fas fa-file-invoice-dollar"></i>
                        <span class="nav-main-link-name">{{ __('navigation.purchase_invoices') }}</span>
                    </a>

                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('invoices.index') ? 'active' : '' }}"
                                href="{{ route('invoices.index') }}">
                                <i class="nav-main-link-icon fas fa-list-alt"></i>
                                <span class="nav-main-link-name">{{ __('navigation.all_invoices') }}</span>
                            </a>
                        </li>

                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('invoices.create') ? 'active' : '' }}"
                                href="{{ route('invoices.create') }}">
                                <i class="nav-main-link-icon fas fa-file-circle-plus"></i>
                                <span class="nav-main-link-name">{{ __('navigation.new_invoice') }}</span>
                            </a>
                        </li>

                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('invoices.trashed') ? 'active' : '' }}"
                                href="{{ route('invoices.trashed') }}">
                                <i class="nav-main-link-icon fas fa-trash-alt"></i>
                                <span class="nav-main-link-name">{{ __('navigation.deleted_invoices') }}</span>
                            </a>
                        </li>
                    </ul>
                </li>


                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('company-payments.*') ? 'active' : '' }}" href="{{ route('company-payments.index') }}">
                        <i class="nav-main-link-icon fas fa-money-bill"></i>
                        <span class="nav-main-link-name">{{ __('navigation.payments') }}</span>
                    </a>
                </li>
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('commission-receipts.*') ? 'active' : '' }}" href="{{ route('commission-receipts.index') }}">
                        <i class="nav-main-link-icon fas fa-hand-holding-usd"></i>
                        <span class="nav-main-link-name">{{ __('navigation.commission_receipts') }}</span>
                    </a>
                </li>
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('company-reports.*') ? 'active' : '' }}" href="{{ route('company-reports.index') }}">
                        <i class="nav-main-link-icon fas fa-chart-bar"></i>
                        <span class="nav-main-link-name">{{ __('navigation.company_report') }}</span>
                    </a>
                </li>
                <li class="nav-main-item {{ request()->routeIs('commission-reports.*') ? 'open' : '' }}">
                    <a class="nav-main-link {{ request()->routeIs('commission-reports.*') ? 'active' : '' }}"
                        href="{{ route('commission-reports.index') }}">
                        <i class="nav-main-link-icon fas fa-chart-line"></i>
                        <span class="nav-main-link-name">{{ __('navigation.year_end_commission') }}</span>
                    </a>
                </li>



                <li class="nav-main-heading">{{ __('navigation.product_management') }}</li>
                <li class="nav-main-item {{ request()->routeIs('groups.*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                        aria-expanded="false" href="#">
                        <i class="nav-main-link-icon fas fa-building"></i>
                        <span class="nav-main-link-name">{{ __('navigation.product_groups') }}</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('groups.index') ? 'active' : '' }}"
                                href="{{ route('groups.index') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-list me-2"></i>{{ __('navigation.all_groups') }}
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('groups.create') ? 'active' : '' }}"
                                href="{{ route('groups.create') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-plus-circle me-2"></i>{{ __('navigation.new_group') }}
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('groups.trashed') ? 'active' : '' }}"
                                href="{{ route('groups.trashed') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-trash-alt me-2"></i>{{ __('navigation.deleted_groups') }}
                                </span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="nav-main-item {{ request()->routeIs('products.*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                        aria-expanded="false" href="#">
                        <i class="nav-main-link-icon fas fa-box"></i>
                        <span class="nav-main-link-name">{{ __('navigation.products') }}</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('products.index') ? 'active' : '' }}"
                                href="{{ route('products.index') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-list me-2"></i>{{ __('navigation.all_products') }}
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('products.create') ? 'active' : '' }}"
                                href="{{ route('products.create') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-plus-circle me-2"></i>{{ __('navigation.new_product') }}
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('products.trashed') ? 'active' : '' }}"
                                href="{{ route('products.trashed') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-trash-alt me-2"></i>{{ __('navigation.deleted_products') }}
                                </span>
                            </a>
                        </li>
                    </ul>
                </li>

                @can('manage-users')
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                        <i class="nav-main-link-icon fas fa-users"></i>
                        <span class="nav-main-link-name">{{ __('navigation.users') }}</span>
                    </a>
                </li>
                @endcan
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('guide') ? 'active' : '' }}"
                        href="{{ route('guide') }}">
                        <i class="nav-main-link-icon fa fa-book"></i>
                        <span class="nav-main-link-name">{{ __('navigation.guide') }}</span>
                    </a>
                </li>

            </ul>
        </div>
    </div>
</nav>
