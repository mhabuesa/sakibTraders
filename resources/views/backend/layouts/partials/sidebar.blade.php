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
                        <span>Sidebar Light</span>
                    </a>
                    <a class="dropdown-item fw-medium" data-toggle="layout" data-action="sidebar_style_dark"
                        href="javascript:void(0)">
                        <span>Sidebar Dark</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item fw-medium" data-toggle="layout" data-action="header_style_light"
                        href="javascript:void(0)">
                        <span>Header Light</span>
                    </a>
                    <a class="dropdown-item fw-medium" data-toggle="layout" data-action="header_style_dark"
                        href="javascript:void(0)">
                        <span>Header Dark</span>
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
                        <span class="nav-main-link-name">Dashboard</span>
                    </a>
                </li>

                <li class="nav-main-heading">Company Management</li>

                <li class="nav-main-item {{ request()->routeIs('companies.*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                        aria-expanded="false" href="#">
                        <i class="nav-main-link-icon fas fa-users"></i>
                        <span class="nav-main-link-name">Companies</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('companies.index') ? 'active' : '' }}"
                                href="{{ route('companies.index') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-list me-2"></i>All Companies
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('companies.create') ? 'active' : '' }}"
                                href="{{ route('companies.create') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-plus-circle me-2"></i>Add Company
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('companies.trashed') ? 'active' : '' }}"
                                href="{{ route('companies.trashed') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-trash-alt me-2"></i>Deleted Companies
                                </span>
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-main-item {{ request()->routeIs('invoices.*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                        aria-expanded="false" href="#">
                        <i class="nav-main-link-icon fas fa-file-invoice-dollar"></i>
                        <span class="nav-main-link-name">Purchase Invoices</span>
                    </a>

                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('invoices.index') ? 'active' : '' }}"
                                href="{{ route('invoices.index') }}">
                                <i class="nav-main-link-icon fas fa-list-alt"></i>
                                <span class="nav-main-link-name">All Invoices</span>
                            </a>
                        </li>

                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('invoices.create') ? 'active' : '' }}"
                                href="{{ route('invoices.create') }}">
                                <i class="nav-main-link-icon fas fa-file-circle-plus"></i>
                                <span class="nav-main-link-name">Add Invoice</span>
                            </a>
                        </li>

                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('invoices.trashed') ? 'active' : '' }}"
                                href="{{ route('invoices.trashed') }}">
                                <i class="nav-main-link-icon fas fa-trash-alt"></i>
                                <span class="nav-main-link-name">Deleted Invoices</span>
                            </a>
                        </li>
                    </ul>
                </li>


                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('company-payments.*') ? 'active' : '' }}" href="{{ route('company-payments.index') }}">
                        <i class="nav-main-link-icon fas fa-money-bill"></i>
                        <span class="nav-main-link-name">Company Payments</span>
                    </a>
                </li>
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('commission-receipts.*') ? 'active' : '' }}" href="{{ route('commission-receipts.index') }}">
                        <i class="nav-main-link-icon fas fa-hand-holding-usd"></i>
                        <span class="nav-main-link-name">Commission Receipts</span>
                    </a>
                </li>
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('company-reports.*') ? 'active' : '' }}" href="{{ route('company-reports.index') }}">
                        <i class="nav-main-link-icon fas fa-chart-bar"></i>
                        <span class="nav-main-link-name">Company Report</span>
                    </a>
                </li>
                <li class="nav-main-item {{ request()->routeIs('commission-reports.*') ? 'open' : '' }}">
                    <a class="nav-main-link {{ request()->routeIs('commission-reports.*') ? 'active' : '' }}"
                        href="{{ route('commission-reports.index') }}">
                        <i class="nav-main-link-icon fas fa-chart-line"></i>
                        <span class="nav-main-link-name">Commission Report</span>
                    </a>
                </li>



                <li class="nav-main-heading">Product Management</li>
                <li class="nav-main-item {{ request()->routeIs('groups.*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                        aria-expanded="false" href="#">
                        <i class="nav-main-link-icon fas fa-building"></i>
                        <span class="nav-main-link-name">Groups</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('groups.index') ? 'active' : '' }}"
                                href="{{ route('groups.index') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-list me-2"></i>All Groups
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('groups.create') ? 'active' : '' }}"
                                href="{{ route('groups.create') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-plus-circle me-2"></i>Add Group
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('groups.trashed') ? 'active' : '' }}"
                                href="{{ route('groups.trashed') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-trash-alt me-2"></i>Deleted Groups
                                </span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="nav-main-item {{ request()->routeIs('products.*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true"
                        aria-expanded="false" href="#">
                        <i class="nav-main-link-icon fas fa-box"></i>
                        <span class="nav-main-link-name">Products</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('products.index') ? 'active' : '' }}"
                                href="{{ route('products.index') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-list me-2"></i>All Products
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('products.create') ? 'active' : '' }}"
                                href="{{ route('products.create') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-plus-circle me-2"></i>Add Product
                                </span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('products.trashed') ? 'active' : '' }}"
                                href="{{ route('products.trashed') }}">
                                <span class="nav-main-link-name">
                                    <i class="fas fa-trash-alt me-2"></i>Deleted Products
                                </span>
                            </a>
                        </li>
                    </ul>
                </li>

            </ul>
        </div>
    </div>
</nav>
