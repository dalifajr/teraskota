@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Pengguna</li>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="card premium-card p-3">
            <div class="d-flex align-items-center">
                <div class="card-icon-wrapper bg-mint-soft me-3">
                    <i class="fa-solid fa-users-gear text-success"></i>
                </div>
                <div>
                    <div class="stat-value">{{ $users->count() }}</div>
                    <div class="stat-label">Total Akun</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card premium-card p-3">
            <div class="d-flex align-items-center">
                <div class="card-icon-wrapper bg-primary bg-opacity-10 me-3 text-primary">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
                <div>
                    <div class="stat-value text-primary">{{ $users->where('role', 'admin')->count() }}</div>
                    <div class="stat-label">Administrator</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card premium-card p-3">
            <div class="d-flex align-items-center">
                <div class="card-icon-wrapper bg-success bg-opacity-10 me-3 text-success">
                    <i class="fa-solid fa-cash-register"></i>
                </div>
                <div>
                    <div class="stat-value text-success">{{ $users->where('role', 'kasir')->count() }}</div>
                    <div class="stat-label">Kasir POS</div>
                </div>
            </div>
        </div>
    </div>
    @if(isset($userLimitInfo))
    <div class="col-md-6 col-xl-3">
        <div class="card premium-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <div class="card-icon-wrapper {{ $userLimitInfo['allowed'] ? 'bg-warning bg-opacity-10 text-warning' : 'bg-danger bg-opacity-10 text-danger' }} me-3">
                        <i class="fa-solid fa-crown"></i>
                    </div>
                    <div>
                        <div class="stat-value {{ $userLimitInfo['allowed'] ? 'text-dark' : 'text-danger' }}">
                            {{ $userLimitInfo['current'] }} / {{ $userLimitInfo['limit'] ?? '∞' }}
                        </div>
                        <div class="stat-label">Kuota Akun Paket</div>
                    </div>
                </div>
                @if(!$userLimitInfo['allowed'])
                    <a href="{{ route('billing.index') }}" class="btn btn-sm btn-warning fw-bold">Upgrade</a>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>

<div class="card premium-card">
    <div class="premium-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="m-0 fw-semibold text-dark">
            <i class="fa-solid fa-user-group text-success me-2"></i> Daftar Akun Pengguna
        </h5>
        <button type="button" class="btn btn-primary-green" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fa-solid fa-user-plus me-1"></i> Tambah Pengguna
        </button>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 60px;">No</th>
                        <th>Nama & Profil</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Peran (Role)</th>
                        <th>Aktivitas Bulan Ini</th>
                        <th>Dibuat Tanggal</th>
                        <th class="text-end" style="width: 72px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $index => $u)
                        @php
                            $uStat = ($userStats ?? collect())->get($u->id);
                            $uTxCount = (int) ($uStat->tx_count ?? 0);
                            $uSales = (float) ($uStat->total_sales ?? 0);
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img
                                        src="https://ui-avatars.com/api/?name={{ urlencode($u->name) }}&background=11361b&color=ffffff"
                                        alt="Avatar"
                                        style="width: 36px; height: 36px; border-radius: 50%;"
                                    >
                                    <div>
                                        <div class="fw-semibold text-dark">{{ $u->name }}</div>
                                        @if($u->id === Auth::id())
                                            <span class="badge bg-info text-dark" style="font-size: 0.65rem;">Akun Anda</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><code>{{ $u->username }}</code></td>
                            <td>{{ $u->email }}</td>
                            <td>
                                @if($u->role === 'admin')
                                    <span class="badge bg-primary px-3 py-1 rounded-pill">
                                        <i class="fa-solid fa-user-shield me-1"></i> Admin
                                    </span>
                                @else
                                    <span class="badge bg-success px-3 py-1 rounded-pill">
                                        <i class="fa-solid fa-cash-register me-1"></i> Kasir POS
                                    </span>
                                @endif
                            </td>
                            <td style="font-variant-numeric: tabular-nums;">
                                @if($uTxCount > 0)
                                    <div class="fw-semibold text-dark small">{{ number_format($uTxCount, 0, ',', '.') }} nota</div>
                                    <small class="text-success fw-semibold">Rp{{ number_format($uSales, 0, ',', '.') }}</small>
                                @else
                                    <span class="text-muted small">Belum ada transaksi</span>
                                @endif
                            </td>
                            <td>{{ $u->created_at->format('d M Y') }}</td>
                            <td class="text-end">
                                <div class="dropdown kl-action-dropdown d-inline-block">
                                    <button type="button" class="btn kl-action-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu Aksi {{ $u->name }}" title="Menu Aksi">
                                        <i class="fa-solid fa-bars"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end kl-action-menu">
                                        <li>
                                            <button
                                                type="button"
                                                class="dropdown-item"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editUserModal{{ $u->id }}"
                                            >
                                                <i class="fa-solid fa-pen-to-square text-primary"></i>
                                                <span>Edit Pengguna</span>
                                            </button>
                                        </li>
                                        @if($u->id !== Auth::id())
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route('users.destroy', $u->id) }}" method="POST" data-confirm="Apakah Anda yakin ingin menghapus pengguna {{ $u->name }}?" class="m-0">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="fa-solid fa-trash"></i>
                                                        <span>Hapus Pengguna</span>
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Belum ada pengguna terdaftar</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach($users as $u)
<!-- Edit Modal -->
<div class="modal fade" id="editUserModal{{ $u->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('users.update', $u->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-user-pen text-success me-2"></i>Edit Pengguna: {{ $u->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="{{ $u->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Username</label>
                        <input type="text" name="username" class="form-control" value="{{ $u->username }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ $u->email }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Peran (Role)</label>
                        <select name="role" class="form-select" required>
                            <option value="kasir" {{ $u->role === 'kasir' ? 'selected' : '' }}>Kasir POS</option>
                            <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Administrator</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Kata Sandi Baru (Kosongkan jika tidak diubah)</label>
                        <div class="input-group">
                            <input type="password" name="password" id="editUserPwd{{ $u->id }}" class="form-control" placeholder="Minimal 6 karakter..." autocomplete="new-password">
                            <button type="button" class="btn btn-outline-secondary js-gen-pwd" data-target="editUserPwd{{ $u->id }}" title="Buat sandi acak kuat">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary js-toggle-pwd" data-target="editUserPwd{{ $u->id }}" title="Lihat / Sembunyikan">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-green">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<!-- Modal Tambah Pengguna -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="fa-solid fa-user-plus text-success me-2"></i> Tambah Pengguna Baru
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Siti Rahma" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="Contoh: sitikasir" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="Contoh: siti@tokoanda.id" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Peran (Role)</label>
                        <select name="role" class="form-select" required>
                            <option value="kasir" selected>Kasir POS (Hanya akses Terminal POS)</option>
                            <option value="admin">Administrator (Akses penuh sistem)</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Kata Sandi</label>
                        <div class="input-group">
                            <input type="password" name="password" id="addUserPwd" class="form-control" placeholder="Minimal 6 karakter..." autocomplete="new-password" required>
                            <button type="button" class="btn btn-outline-secondary js-gen-pwd" data-target="addUserPwd" title="Buat sandi acak kuat">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary js-toggle-pwd" data-target="addUserPwd" title="Lihat / Sembunyikan">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                        <small class="text-muted">Klik ikon tongkat untuk membuat sandi acak aman secara otomatis.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-green">Tambah Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        function generateSecurePassword(length) {
            const charset = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789@#';
            const arr = new Uint32Array(length);
            if (window.crypto && window.crypto.getRandomValues) {
                window.crypto.getRandomValues(arr);
            } else {
                for (let i = 0; i < length; i++) arr[i] = Math.floor(Math.random() * 100000);
            }
            let out = '';
            for (let i = 0; i < length; i++) {
                out += charset[arr[i] % charset.length];
            }
            return out;
        }

        document.querySelectorAll('.js-gen-pwd').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.getAttribute('data-target'));
                if (!input) return;
                input.value = generateSecurePassword(10);
                input.type = 'text';
                input.focus();
                input.select();
            });
        });

        document.querySelectorAll('.js-toggle-pwd').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.getAttribute('data-target'));
                if (!input) return;
                const isPwd = input.type === 'password';
                input.type = isPwd ? 'text' : 'password';
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.className = isPwd ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
                }
            });
        });
    })();
</script>
@endsection
