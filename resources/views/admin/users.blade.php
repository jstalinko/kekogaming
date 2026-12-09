@extends('_lyt.app')

@section('content')
    @if (session('success'))
        <div class="alert alert-success rounded-3 border-0 mb-3" style="background: rgba(25, 135, 84, 0.2); color: #75b798;">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        </div>
    @endif

    <div class="cyber-step-card">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-users"></i></span>
                <div>
                    <h5 class="cyber-step-title">All Users Management</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Kelola daftar pengguna, saldo, dan level akses (User / Reseller / Admin)</small>
                </div>
            </div>
        </div>
        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Name (Email)</th>
                        <th>Phone</th>
                        <th>Balance</th>
                        <th>Level</th>
                        <th>Referral Code</th>
                        <th>ApiKey</th>
                        <th>Created at</th>
                        <th>Updated at</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-bold text-white">{{ $u->name }}</div>
                                <small class="text-muted">{{ $u?->email }}</small>
                            </td>
                            <td>{{ $u?->phone }}</td>
                            <td class="fw-bold text-pink-light">{{ rupiah($u->balance) }}</td>
                            <td>
                                @if ($u->level == 'admin')
                                    <span class="badge rounded-pill bg-primary px-3">ADMIN</span>
                                @elseif ($u->level == 'reseller')
                                    <span class="badge rounded-pill px-3" style="background: rgba(255,42,133,0.2); color: #ff7ab8;">RESELLER</span>
                                @else
                                    <span class="badge rounded-pill bg-secondary px-3">{{ strtoupper($u->level) }}</span>
                                @endif
                            </td>
                            <td><code class="text-pink-light">{{ $u->referral_code ?? '-' }}</code></td>
                            <td><code style="font-size: 0.72rem;">{{ $u->apikey }}</code></td>
                            <td class="small text-muted">{{ $u->created_at->diffForHumans() }}</td>
                            <td class="small text-muted">{{ $u->updated_at->diffForHumans() }}</td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-primary dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        Change Level
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="/adminpanel/users/level?s=user&id={{ $u->id }}"><i class="fa fa-user text-muted me-2"></i>Set User</a></li>
                                        <li><a class="dropdown-item" href="/adminpanel/users/level?s=reseller&id={{ $u->id }}"><i class="fa fa-star text-warning me-2"></i>Set Reseller</a></li>
                                        <li><a class="dropdown-item" href="/adminpanel/users/level?s=admin&id={{ $u->id }}"><i class="fa fa-shield-halved text-pink me-2"></i>Set Admin</a></li>
                                        <li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.08);"></li>
                                        <li><a class="dropdown-item text-danger" href="/adminpanel/users/level?s=delete&id={{ $u->id }}"><i class="fa fa-trash me-2"></i>Delete User</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
