@extends(Auth::user()->role === 'Admin' ? 'admin' : 'guest')

@section('title', 'Profil & Foto Profil - Nala Catering')
@section('page_title', 'Profil Saya')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">Pengaturan Profil & Foto Profil</h5>
                        <small class="text-muted">Perbarui informasi akun dan foto profil Anda (Laravel File Storage).</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary px-3 py-2">{{ $user->role }}</span>
                </div>

                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-sm-row align-items-center gap-4 p-3 bg-light rounded-3 border mb-4">
                        @if($user->profile_picture_url)
                            <img src="{{ $user->profile_picture_url }}"
                                 alt="{{ $user->name }}"
                                 class="rounded-circle border shadow-sm"
                                 style="width: 96px; height: 96px; object-fit: cover;">
                        @else
                            <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold border"
                                 style="width: 96px; height: 96px; font-size: 34px;">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif

                        <div class="flex-grow-1 text-center text-sm-start">
                            <h5 class="fw-bold mb-1 text-dark">{{ $user->name }}</h5>
                            <div class="text-muted small mb-2">{{ $user->email }}</div>
                            @if($user->profile_picture_url)
                                <form action="{{ route('profile.picture.destroy') }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Hapus foto profil saat ini?')">
                                        Hapus Foto Profil
                                    </button>
                                </form>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Belum ada foto profil</span>
                            @endif
                        </div>
                    </div>

                    <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text"
                                   name="name"
                                   id="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $user->name) }}"
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Alamat Email</label>
                            <input type="email"
                                   name="email"
                                   id="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email', $user->email) }}"
                                   required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="profile_picture" class="form-label fw-semibold">Unggah / Ganti Foto Profil</label>
                            <input type="file"
                                   name="profile_picture"
                                   id="profile_picture"
                                   class="form-control @error('profile_picture') is-invalid @enderror"
                                   accept="image/*"
                                   onchange="previewSelfProfilePicture(event)">
                            <div class="form-text">Format: JPG, PNG, WEBP. Maksimal 2MB.</div>
                            @error('profile_picture')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <div class="mt-3 d-none" id="selfProfilePreviewContainer">
                                <label class="form-label text-muted small d-block">Preview Foto Baru:</label>
                                <img id="selfProfilePreviewImg" src="#" alt="Preview Foto Baru" class="rounded-circle border shadow-sm" style="width: 96px; height: 96px; object-fit: cover;">
                            </div>
                        </div>

                        <div class="d-flex gap-2 pt-3 border-top">
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Simpan Perubahan</button>
                            <a href="{{ Auth::user()->role === 'Admin' ? route('admin.menu.index') : route('guest.home') }}" class="btn btn-light border px-4">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function previewSelfProfilePicture(event) {
        const input = event.target;
        const container = document.getElementById('selfProfilePreviewContainer');
        const img = document.getElementById('selfProfilePreviewImg');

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
