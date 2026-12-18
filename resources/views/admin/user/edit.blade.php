@extends('layouts.admin.app')

@section('title', 'Edit Data User')

@section('content')
    <!-- start main content -->
    <main id="content" class="content">
        <div class="container-fluid p-0">

            <!-- Flash Message Alerts -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 border-0 shadow-sm" role="alert">
                    <i class="ti ti-circle-check fs-4 text-success"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 border-0 shadow-sm" role="alert">
                    <i class="ti ti-alert-triangle fs-4 text-danger"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(isset($errors) && $errors->any())
                <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="ti ti-alert-circle fs-4 text-warning"></i>
                        <strong>Terdapat kesalahan pada input:</strong>
                    </div>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- BACK & HEADER -->
            <div class="row mb-3">
                <div class="col-12">
                    <a href="{{ route('admin.user.index') }}" class="btn btn-link text-decoration-none text-muted p-0 mb-2 d-inline-flex align-items-center gap-1">
                        <i class="ti ti-arrow-left"></i> Kembali ke Daftar User
                    </a>
                    <h3 class="fw-bold mb-1 text-dark">Edit Data User</h3>
                    <p class="text-muted small">Perbarui data profil atau ubah kata sandi akun pengguna <strong>{{ $user->name }}</strong>.</p>
                </div>
            </div>

            <!-- FORM CARD -->
            <div class="row">
                <div class="col-12 col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h5 class="card-title mb-0 fw-bold text-dark">Formulir Edit User</h5>
                        </div>
                        <div class="card-body p-4">
                            <form action="{{ route('admin.user.update', $user->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')

                                <!-- Name -->
                                <div class="mb-3">
                                    <label for="name" class="form-label fw-semibold">Nama Pengguna <span class="text-danger">*</span></label>
                                    <input type="text" 
                                           name="name" 
                                           id="name" 
                                           class="form-control @error('name') is-invalid @enderror" 
                                           value="{{ old('name', $user->name) }}" 
                                           placeholder="Contoh: Jessica Umairah" 
                                           required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Email -->
                                <div class="mb-3">
                                    <label for="email" class="form-label fw-semibold">Email Pengguna <span class="text-danger">*</span></label>
                                    <input type="email" 
                                           name="email" 
                                           id="email" 
                                           class="form-control @error('email') is-invalid @enderror" 
                                           value="{{ old('email', $user->email) }}" 
                                           placeholder="Contoh: user@nalacatering.com" 
                                           required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Role -->
                                <div class="mb-3">
                                    <label for="role" class="form-label fw-semibold">Role / Hak Akses <span class="text-danger">*</span></label>
                                    <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required>
                                        <option value="Admin" {{ old('role', $user->role) === 'Admin' ? 'selected' : '' }}>Admin (Pengelola Sistem)</option>
                                        <option value="Pelanggan" {{ old('role', $user->role) === 'Pelanggan' ? 'selected' : '' }}>Pelanggan (Customer)</option>
                                    </select>
                                    @error('role')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="row g-3 mb-4">
                                    <!-- Password -->
                                    <div class="col-12 col-md-6">
                                        <label for="password" class="form-label fw-semibold">Password Baru (Opsional)</label>
                                        <input type="password" 
                                               name="password" 
                                               id="password" 
                                               class="form-control @error('password') is-invalid @enderror" 
                                               placeholder="Kosongkan jika tidak diubah">
                                        <small class="text-muted d-block mt-1">Isi minimal 8 karakter jika ingin mengganti password.</small>
                                        @error('password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Confirm Password -->
                                    <div class="col-12 col-md-6">
                                        <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Password Baru</label>
                                        <input type="password" 
                                               name="password_confirmation" 
                                               id="password_confirmation" 
                                               class="form-control @error('password_confirmation') is-invalid @enderror" 
                                               placeholder="Ulangi password baru jika diubah">
                                        <small class="text-muted d-block mt-1">Harus sama dengan password baru jika diisi.</small>
                                        @error('password_confirmation')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Photo Profile (Single File Upload & Delete) -->
                                <div class="mb-4">
                                    <label class="form-label fw-semibold d-block">Foto Profil Saat Ini</label>
                                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 border mb-3">
                                        @if($user->profile_picture_url)
                                            <img src="{{ $user->profile_picture_url }}"
                                                 alt="{{ $user->name }}"
                                                 class="rounded-circle border shadow-sm"
                                                 style="width: 72px; height: 72px; object-fit: cover;">
                                            <div class="flex-grow-1">
                                                <div class="small fw-semibold text-dark">{{ basename($user->profile_picture) }}</div>
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" name="remove_profile_picture" id="remove_profile_picture" value="1">
                                                    <label class="form-check-label small text-danger" for="remove_profile_picture">
                                                        Hapus foto profil saat menyimpan
                                                    </label>
                                                </div>
                                            </div>
                                        @else
                                            <div class="avatar rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold border" style="width: 72px; height: 72px; font-size: 24px;">
                                                {{ strtoupper(substr($user->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="small fw-semibold text-muted">Belum ada foto profil</div>
                                                <small class="text-muted">Unggah gambar di bawah untuk menambahkan foto profil.</small>
                                            </div>
                                        @endif
                                    </div>

                                    <label for="profile_picture" class="form-label fw-semibold">Unggah / Ganti Foto Profil (Opsional)</label>
                                    <input type="file"
                                           name="profile_picture"
                                           id="profile_picture"
                                           class="form-control @error('profile_picture') is-invalid @enderror"
                                           accept="image/*"
                                           onchange="previewProfilePicture(event)">
                                    <div class="form-text">Format: JPG, PNG, WEBP. Maksimal 2MB.</div>
                                    @error('profile_picture')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror

                                    <div class="mt-3 d-none" id="profilePreviewContainer">
                                        <label class="form-label text-muted small d-block">Preview Foto Baru:</label>
                                        <img id="profilePreviewImg" src="#" alt="Preview Foto Baru" class="rounded-circle border shadow-sm" style="width: 96px; height: 96px; object-fit: cover;">
                                    </div>
                                </div>

                                <div class="d-flex gap-2 pt-3 border-top">
                                    <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2">
                                        <i class="ti ti-device-floppy"></i>
                                        <span>Perbarui User</span>
                                    </button>
                                    <a href="{{ route('admin.user.index') }}" class="btn btn-light border px-4 py-2">Batal</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <!-- end main content -->
    </main>
@endsection

@section('scripts')
<script>
    function previewProfilePicture(event) {
        const input = event.target;
        const container = document.getElementById('profilePreviewContainer');
        const img = document.getElementById('profilePreviewImg');

        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                img.src = e.target.result;
                container.classList.remove('d-none');
            };
            reader.readAsDataURL(input.files[0]);
        } else {
            img.src = '#';
            container.classList.add('d-none');
        }
    }
</script>
@endsection