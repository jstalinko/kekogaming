<aside class="left-sidebar" data-sidebarbg="skin5">
    <div class="scroll-sidebar">
        <nav class="sidebar-nav mt-3">
            <ul id="sidebarnav">
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="{{ route('adminpanel.home') }}" aria-expanded="false">
                        <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
                        <span class="hide-menu">Dashboard</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="{{ route('adminpanel.orders') }}" aria-expanded="false">
                        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                        <span class="hide-menu">Orders</span>
                    </a>
                </li>
                @php
                    $pendingDeposits = \App\Models\Mutasi::where('type', \App\Models\Mutasi::TYPE_IN)
                        ->where('status', \App\Models\Mutasi::STATUS_PENDING)
                        ->count();
                @endphp
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="{{ route('adminpanel.deposits') }}" aria-expanded="false">
                        <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                        <span class="hide-menu">
                            Deposits
                            @if ($pendingDeposits > 0)
                                <span class="badge rounded-pill bg-warning text-dark ms-1">{{ $pendingDeposits }}</span>
                            @endif
                        </span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="{{ route('adminpanel.payments') }}" aria-expanded="false">
                        <i class="fa-solid fa-credit-card" aria-hidden="true"></i>
                        <span class="hide-menu">Payment Gateway</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect has-arrow waves-dark" href="javascript:void(0)" aria-expanded="false">
                        <i class="fa-solid fa-gamepad" aria-hidden="true"></i>
                        <span class="hide-menu">Services</span>
                    </a>
                    <ul aria-expanded="false" class="collapse first-level">
                        <li class="sidebar-item">
                            <a href="{{ route('adminpanel.services.add') }}" class="sidebar-link waves-effect waves-dark">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span class="hide-menu">Add Service</span>
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="{{ route('adminpanel.services') }}" class="sidebar-link waves-effect waves-dark">
                                <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                                <span class="hide-menu">All Services</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect has-arrow waves-dark" href="javascript:void(0)" aria-expanded="false">
                        <i class="fa-solid fa-gem" aria-hidden="true"></i>
                        <span class="hide-menu">Products</span>
                    </a>
                    <ul aria-expanded="false" class="collapse first-level">
                        <li class="sidebar-item">
                            <a href="{{ route('adminpanel.products.add') }}" class="sidebar-link waves-effect waves-dark">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span class="hide-menu">Add Product</span>
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="{{ route('adminpanel.products.addbulk') }}" class="sidebar-link waves-effect waves-dark">
                                <i class="fa-solid fa-file-import" aria-hidden="true"></i>
                                <span class="hide-menu">Bulk Add</span>
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="{{ route('adminpanel.products.addapi') }}" class="sidebar-link waves-effect waves-dark">
                                <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                                <span class="hide-menu">Get API Product</span>
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="{{ route('adminpanel.products') }}" class="sidebar-link waves-effect waves-dark">
                                <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                                <span class="hide-menu">All Products</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="{{ route('adminpanel.provider') }}" aria-expanded="false">
                        <i class="fa-solid fa-server" aria-hidden="true"></i>
                        <span class="hide-menu">Providers</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="{{ route('adminpanel.voucher') }}" aria-expanded="false">
                        <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                        <span class="hide-menu">Voucher</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="{{ route('adminpanel.posts') }}" aria-expanded="false">
                        <i class="fa-solid fa-newspaper" aria-hidden="true"></i>
                        <span class="hide-menu">Posts</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="{{ route('adminpanel.users') }}" aria-expanded="false">
                        <i class="fa-solid fa-users" aria-hidden="true"></i>
                        <span class="hide-menu">Users</span>
                    </a>
                </li>
                @php
                    $pendingRefWithdrawals = \App\Models\ReferralWithdrawal::where('status', 'pending')->count();
                @endphp
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="{{ route('adminpanel.referrals') }}" aria-expanded="false">
                        <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>
                        <span class="hide-menu">
                            Referrals
                            @if ($pendingRefWithdrawals > 0)
                                <span class="badge rounded-pill bg-warning text-dark ms-1">{{ $pendingRefWithdrawals }}</span>
                            @endif
                        </span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="{{ route('adminpanel.websetting') }}" aria-expanded="false">
                        <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                        <span class="hide-menu">Web Setting</span>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</aside>
