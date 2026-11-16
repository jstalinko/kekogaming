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
                <span class="cyber-step-number"><i class="fa-solid fa-server"></i></span>
                <div>
                    <h5 class="cyber-step-title">API Providers</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Status koneksi & saldo provider H2H</small>
                </div>
            </div>
        </div>
        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
                        <th>Provider Name</th>
                        <th>Status</th>
                        <th>Account Data</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-bold text-white">VIPPAYMENT ( vip-reseller.co.id )</td>
                        <td><span class="badge rounded-pill bg-primary px-3">Active</span></td>
                        <td id="dataProfile" class="small text-pink-light">Memuat profil API...</td>
                        <td class="small text-muted">2021-05-01 00:00:00</td>
                        <td>
                            <a href="#" class="btn btn-sm btn-primary">Edit</a>
                            <a href="#" class="btn btn-sm btn-outline-danger">Delete</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            $.ajax({
                url: '/api/profile',
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    var msg = 'BALANCE : ' + data.data.balance + '<br>';
                    msg += 'POINT : ' + data.data.point + '<br>';
                    msg += 'USER : ' + data.data.username + '<br>';
                    $('#dataProfile').html(msg);
                }
            });
        });
    </script>
@endsection
