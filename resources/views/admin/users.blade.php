@extends('_lyt.app')

@section('content')
    <style>
        .users-bulk-bar {
            background: rgba(255, 255, 255, 0.025);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            padding: 0.85rem 1rem;
            margin-bottom: 1rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .users-bulk-bar.has-selection {
            background: rgba(255, 42, 133, 0.08);
            border-color: rgba(255, 42, 133, 0.45);
            box-shadow: 0 0 20px rgba(255, 42, 133, 0.12);
        }

        .user-check-input {
            width: 1.1rem;
            height: 1.1rem;
            cursor: pointer;
            background-color: #161624;
            border: 1px solid rgba(255, 255, 255, 0.28);
        }

        .user-check-input:checked,
        .user-check-input:indeterminate {
            background-color: #ff2a85;
            border-color: #ff2a85;
        }

        .user-check-input:disabled {
            cursor: not-allowed;
            opacity: 0.35;
        }

        #usersTable tbody tr.user-row-selected > td {
            background-color: rgba(255, 42, 133, 0.1) !important;
        }
    </style>

    @if (session('success'))
        <div class="alert alert-success rounded-3 border-0 mb-3" style="background: rgba(25, 135, 84, 0.2); color: #75b798;">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger rounded-3 border-0 mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ea868f;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger rounded-3 border-0 mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ea868f;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    <div class="cyber-step-card">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-users"></i></span>
                <div>
                    <h5 class="cyber-step-title">All Users Management</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Kelola daftar pengguna, saldo, dan level akses (User / Reseller / Admin / Banned)</small>
                </div>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <!-- Bulk Actions Bar -->
            <div id="usersBulkBar" class="users-bulk-bar d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge rounded-pill px-3 py-2" style="background: rgba(255, 42, 133, 0.18); color: #ff7ab8; border: 1px solid rgba(255, 42, 133, 0.35);">
                        <i class="fa-solid fa-check-double me-1"></i>
                        <span id="selectedUsersCount">0</span> user dipilih
                    </span>
                    <button type="button" id="btnSelectAllFiltered" class="btn btn-sm btn-outline-light rounded-pill px-3" style="border-color: rgba(255,255,255,0.2);">
                        <i class="fa-solid fa-list-check me-1"></i>Pilih Semua
                    </button>
                    <button type="button" id="btnClearSelection" class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-none">
                        <i class="fa-solid fa-xmark me-1"></i>Batal Pilih
                    </button>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <select id="bulkTargetLevel" class="form-select form-select-sm" style="width: auto; min-width: 175px;" aria-label="Pilih level tujuan">
                            <option value="reseller">Move to Reseller</option>
                            <option value="user">Move to User</option>
                            <option value="admin">Move to Admin</option>
                            <option value="banned">Move to Banned</option>
                        </select>
                        <button type="button" id="btnBulkMoveLevel" class="btn btn-sm btn-primary rounded-pill px-3" disabled>
                            <i class="fa-solid fa-arrows-turn-right me-1"></i>Pindah Level
                        </button>
                    </div>
                    <button type="button" id="btnBulkDelete" class="btn btn-sm btn-danger rounded-pill px-3" disabled>
                        <i class="fa-solid fa-trash me-1"></i>Hapus Terpilih
                    </button>
                </div>
            </div>

            <form id="bulkUserActionForm" method="POST" action="{{ route('adminpanel.users.bulk') }}" class="d-none">
                @csrf
                <input type="hidden" name="action" id="bulkActionInput" value="">
                <div id="bulkUserIdsContainer"></div>
            </form>

            <div class="table-responsive">
                <table id="usersTable" class="table table-hover align-middle text-white">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 42px;" class="text-center">
                                <input type="checkbox" class="form-check-input user-check-input" id="selectAllUsers" aria-label="Pilih semua user di halaman ini" title="Pilih semua di halaman ini">
                            </th>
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
                            @php
                                $isCurrentAdmin = (int) $u->id === (int) auth()->id();
                            @endphp
                            <tr data-user-id="{{ $u->id }}">
                                <td class="text-center">
                                    <input
                                        type="checkbox"
                                        class="form-check-input user-check-input user-select-checkbox"
                                        value="{{ $u->id }}"
                                        aria-label="Pilih user {{ $u->name }}"
                                        @if ($isCurrentAdmin)
                                            disabled
                                            title="Akun Anda sendiri tidak dapat diubah atau dihapus lewat aksi massal"
                                        @endif
                                    >
                                </td>
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="fw-bold text-white">
                                        {{ $u->name }}
                                        @if ($isCurrentAdmin)
                                            <span class="badge rounded-pill ms-1" style="background: rgba(255,255,255,0.12); color: #d8d8e8; font-size: 0.68rem;">Anda</span>
                                        @endif
                                    </div>
                                    <small class="text-muted">{{ $u?->email }}</small>
                                </td>
                                <td>{{ $u?->phone }}</td>
                                <td class="fw-bold text-pink-light">{{ rupiah($u->balance) }}</td>
                                <td>
                                    @if ($u->level == 'admin')
                                        <span class="badge rounded-pill bg-primary px-3">ADMIN</span>
                                    @elseif ($u->level == 'reseller')
                                        <span class="badge rounded-pill px-3" style="background: rgba(255,42,133,0.2); color: #ff7ab8;">RESELLER</span>
                                    @elseif ($u->level == 'banned')
                                        <span class="badge rounded-pill bg-danger px-3">BANNED</span>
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
                                            <li>
                                                <form method="POST" action="{{ route('adminpanel.users.level') }}">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $u->id }}">
                                                    <input type="hidden" name="s" value="user">
                                                    <button type="submit" class="dropdown-item"><i class="fa fa-user text-muted me-2"></i>Set User</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST" action="{{ route('adminpanel.users.level') }}">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $u->id }}">
                                                    <input type="hidden" name="s" value="reseller">
                                                    <button type="submit" class="dropdown-item"><i class="fa fa-star text-warning me-2"></i>Set Reseller</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST" action="{{ route('adminpanel.users.level') }}">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $u->id }}">
                                                    <input type="hidden" name="s" value="admin">
                                                    <button type="submit" class="dropdown-item"><i class="fa fa-shield-halved text-pink me-2"></i>Set Admin</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST" action="{{ route('adminpanel.users.level') }}">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $u->id }}">
                                                    <input type="hidden" name="s" value="banned">
                                                    <button type="submit" class="dropdown-item text-warning"><i class="fa fa-ban me-2"></i>Set Banned</button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.08);"></li>
                                            <li>
                                                <form method="POST" action="{{ route('adminpanel.users.level') }}" onsubmit="return confirm('Yakin ingin menghapus user ini?')">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $u->id }}">
                                                    <input type="hidden" name="s" value="delete">
                                                    <button type="submit" class="dropdown-item text-danger"><i class="fa fa-trash me-2"></i>Delete User</button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            var $table = $('#usersTable');
            var usersTable = null;
            var selectedIds = new Set();

            if ($.fn.DataTable) {
                if ($.fn.DataTable.isDataTable('#usersTable')) {
                    $table.DataTable().destroy();
                }

                usersTable = $table.DataTable({
                    responsive: true,
                    order: [],
                    columnDefs: [
                        { orderable: false, searchable: false, targets: [0, -1] }
                    ]
                });
            }

            function getPageCheckboxes() {
                if (usersTable) {
                    return $(usersTable.rows({ page: 'current', search: 'applied' }).nodes()).find('.user-select-checkbox:not(:disabled)');
                }
                return $table.find('tbody .user-select-checkbox:not(:disabled)');
            }

            function getAllFilteredCheckboxes() {
                if (usersTable) {
                    return $(usersTable.rows({ search: 'applied' }).nodes()).find('.user-select-checkbox:not(:disabled)');
                }
                return $table.find('tbody .user-select-checkbox:not(:disabled)');
            }

            function getAllCheckboxes() {
                if (usersTable) {
                    return $(usersTable.rows().nodes()).find('.user-select-checkbox:not(:disabled)');
                }
                return $table.find('tbody .user-select-checkbox:not(:disabled)');
            }

            function updateSelectionUI() {
                var count = selectedIds.size;
                $('#selectedUsersCount').text(count);
                $('#btnBulkMoveLevel').prop('disabled', count === 0);
                $('#btnBulkDelete').prop('disabled', count === 0);
                $('#btnClearSelection').toggleClass('d-none', count === 0);
                $('#usersBulkBar').toggleClass('has-selection', count > 0);

                var $pageBoxes = getPageCheckboxes();
                var totalPage = $pageBoxes.length;
                var checkedPage = 0;

                $pageBoxes.each(function() {
                    var id = String($(this).val());
                    var isChecked = selectedIds.has(id);
                    $(this).prop('checked', isChecked);
                    $(this).closest('tr').toggleClass('user-row-selected', isChecked);
                    if (isChecked) {
                        checkedPage++;
                    }
                });

                var $selectAll = $('#selectAllUsers');
                if (totalPage === 0) {
                    $selectAll.prop('checked', false).prop('indeterminate', false);
                } else if (checkedPage === 0) {
                    $selectAll.prop('checked', false).prop('indeterminate', false);
                } else if (checkedPage === totalPage) {
                    $selectAll.prop('checked', true).prop('indeterminate', false);
                } else {
                    $selectAll.prop('checked', false).prop('indeterminate', true);
                }
            }

            // Individual row checkbox toggle
            $table.on('change', '.user-select-checkbox', function() {
                var id = String($(this).val());
                if ($(this).is(':checked')) {
                    selectedIds.add(id);
                } else {
                    selectedIds.delete(id);
                }
                updateSelectionUI();
            });

            // Header checkbox toggles all selectable rows on the current page
            $('#selectAllUsers').on('change', function() {
                var shouldCheck = $(this).is(':checked');
                getPageCheckboxes().each(function() {
                    var id = String($(this).val());
                    if (shouldCheck) {
                        selectedIds.add(id);
                    } else {
                        selectedIds.delete(id);
                    }
                });
                updateSelectionUI();
            });

            // Select all matching rows across all pages
            $('#btnSelectAllFiltered').on('click', function() {
                getAllFilteredCheckboxes().each(function() {
                    selectedIds.add(String($(this).val()));
                });
                updateSelectionUI();
            });

            // Clear all selections
            $('#btnClearSelection').on('click', function() {
                selectedIds.clear();
                getAllCheckboxes().each(function() {
                    $(this).prop('checked', false);
                    $(this).closest('tr').removeClass('user-row-selected');
                });
                updateSelectionUI();
            });

            if (usersTable) {
                usersTable.on('draw', function() {
                    updateSelectionUI();
                });
            }

            function submitBulkAction(action, confirmTitle, confirmText, confirmBtnText, confirmBtnColor) {
                if (selectedIds.size === 0) {
                    return;
                }

                var doSubmit = function() {
                    var $container = $('#bulkUserIdsContainer');
                    $container.empty();
                    selectedIds.forEach(function(id) {
                        $container.append(
                            $('<input>', {
                                type: 'hidden',
                                name: 'user_ids[]',
                                value: id
                            })
                        );
                    });
                    $('#bulkActionInput').val(action);
                    $('#bulkUserActionForm').trigger('submit');
                };

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: action === 'delete' ? 'warning' : 'question',
                        title: confirmTitle,
                        text: confirmText,
                        showCancelButton: true,
                        confirmButtonText: confirmBtnText,
                        cancelButtonText: 'Batal',
                        background: '#13131d',
                        color: '#fff',
                        confirmButtonColor: confirmBtnColor,
                        cancelButtonColor: '#3a3a4d'
                    }).then(function(result) {
                        if (result.isConfirmed) {
                            doSubmit();
                        }
                    });
                } else if (window.confirm(confirmText)) {
                    doSubmit();
                }
            }

            // Bulk move level
            $('#btnBulkMoveLevel').on('click', function() {
                var level = $('#bulkTargetLevel').val();
                var labelMap = {
                    reseller: 'RESELLER',
                    user: 'USER',
                    admin: 'ADMIN',
                    banned: 'BANNED'
                };
                var label = labelMap[level] || String(level).toUpperCase();
                var count = selectedIds.size;

                submitBulkAction(
                    level,
                    'Ubah Level User?',
                    'Pindahkan ' + count + ' user terpilih ke level ' + label + '?',
                    'Ya, Pindahkan',
                    '#ff2a85'
                );
            });

            // Bulk delete
            $('#btnBulkDelete').on('click', function() {
                var count = selectedIds.size;

                submitBulkAction(
                    'delete',
                    'Hapus User Terpilih?',
                    'Hapus ' + count + ' user terpilih secara permanen? Tindakan ini tidak dapat dibatalkan.',
                    'Ya, Hapus',
                    '#dc3545'
                );
            });

            updateSelectionUI();
        });
    </script>
@endsection
