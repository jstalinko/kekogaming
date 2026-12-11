<button class="btn btn-primary rounded-circle position-fixed bottom-0 end-0 m-4 d-flex align-items-center justify-content-center d-md-none nav-toggler"
    style="width: 52px; height: 52px; z-index: 1050;">
    <i class="fa fa-bars"></i>
</button>
</div>
<!-- End Wrapper -->

<!-- All Jquery -->
<script src="{{ asset('assets/backend/plugins/bower_components/jquery/dist/jquery.min.js') }}"></script>
<!-- Bootstrap tether Core JavaScript -->
<script src="{{ asset('assets/backend/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/backend/js/app-style-switcher.js') }}"></script>
<script src="{{ asset('assets/backend/plugins/bower_components/jquery-sparkline/jquery.sparkline.min.js') }}"></script>
<script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.1/js/dataTables.bootstrap5.min.js"></script>

<script n:syntax="off">
    $(document).ready(function() {
        $('.table').DataTable({
            responsive: true,
            order: [
                [0, 'desc']
            ]
        });
    });
</script>
@yield('js')
<!--Wave Effects -->
<script src="{{ asset('assets/backend/js/waves.js') }}"></script>
<!--Menu sidebar -->
<script src="{{ asset('assets/backend/js/sidebarmenu.js') }}"></script>
<!--Custom JavaScript -->
<script src="{{ asset('assets/backend/js/custom.js') }}"></script>
<!--chartis chart-->
<script src="{{ asset('assets/backend/plugins/bower_components/chartist/dist/chartist.min.js') }}"></script>
<script src="{{ asset('assets/backend/plugins/bower_components/chartist-plugin-tooltips/dist/chartist-plugin-tooltip.min.js') }}"></script>
<script src="{{ asset('assets/backend/js/pages/dashboards/dashboard1.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@if (session('error'))
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Oops...',
            text: "{{ session('error') }}",
            background: '#13131d',
            color: '#fff',
            confirmButtonColor: '#ff2a85'
        });
    </script>
@endif
@if (session('success'))
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: "{{ session('success') }}",
            background: '#13131d',
            color: '#fff',
            confirmButtonColor: '#ff2a85'
        });
    </script>
@endif
@if (session('warning'))
    <script>
        Swal.fire({
            icon: 'warning',
            title: 'Warning',
            text: "{{ session('warning') }}",
            background: '#13131d',
            color: '#fff',
            confirmButtonColor: '#ff2a85'
        });
    </script>
@endif

@if (auth()->check() && !auth()->user()->hasPin() && !request()->is('adminpanel*'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var pinModalEl = document.getElementById('forcePinSetupModal');
            if (pinModalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                var pinModal = new bootstrap.Modal(pinModalEl, {
                    backdrop: 'static',
                    keyboard: false
                });
                pinModal.show();
            }
        });
    </script>
@endif

</body>

</html>
