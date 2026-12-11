<aside class="left-sidebar" data-sidebarbg="skin5">
    <div class="scroll-sidebar">
        <nav class="sidebar-nav mt-3">
            <ul id="sidebarnav">
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="/dashboard" aria-expanded="false">
                        <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
                        <span class="hide-menu">Dashboard</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="/riwayat" aria-expanded="false">
                        <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                        <span class="hide-menu">Riwayat Pesanan</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="/referral" aria-expanded="false">
                        <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>
                        <span class="hide-menu">Referral & Komisi</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect waves-dark" href="/leaderboard" aria-expanded="false">
                        <i class="fa-solid fa-trophy" aria-hidden="true"></i>
                        <span class="hide-menu">Leaderboard</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a class="sidebar-link waves-effect has-arrow waves-dark" href="javascript:void(0)" aria-expanded="false">
                        <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                        <span class="hide-menu">Saldo</span>
                    </a>
                    <ul aria-expanded="false" class="collapse first-level">
                        <li class="sidebar-item">
                            <a href="/saldo/deposit" class="sidebar-link waves-effect waves-dark">
                                <i class="fa-solid fa-circle-plus" aria-hidden="true"></i>
                                <span class="hide-menu">Deposit</span>
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="/saldo/mutasi" class="sidebar-link waves-effect waves-dark">
                                <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i>
                                <span class="hide-menu">Mutasi</span>
                            </a>
                        </li>
                    </ul>
                </li>

                @if (auth()->user()->level == 'reseller')
                    <li class="sidebar-item">
                        <a class="sidebar-link waves-effect waves-dark" href="/reseller" aria-expanded="false">
                            <i class="fa-solid fa-crown" aria-hidden="true"></i>
                            <span class="hide-menu">Reseller VIP</span>
                        </a>
                    </li>
                @else
                    <li class="sidebar-item">
                        <a class="sidebar-link waves-effect waves-dark"
                            href="https://api.whatsapp.com/send?phone=6285156090467&text=Halo%20Admin%20Saya%20Ingin%20Mendaftar%20Reseller"
                            target="_blank" aria-expanded="false">
                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                            <span class="hide-menu">Join Reseller</span>
                        </a>
                    </li>
                @endif
            </ul>
        </nav>
    </div>
</aside>
