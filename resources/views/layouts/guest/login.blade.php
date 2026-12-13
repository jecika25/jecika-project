@extends('layouts.guest.index') {{-- Sesuaikan master layout kamu --}}

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <h3 class="fw-bold mb-4 text-center">Login</h3>

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form action="{{ route('login.process') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="username" class="form-label font-weight-semibold">Email atau Username</label>
                            <input type="text" name="username" id="username" class="form-control" placeholder="Masukkan email atau username" value="{{ old('username') }}" required autofocus>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="password" class="form-label font-weight-semibold mb-0">Password</label>
                                <a href="{{ route('password.request') }}" class="small text-primary text-decoration-none">Lupa Password?</a>
                            </div>
                            <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password" required>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember">
                            <label class="form-check-label small text-muted" for="remember">
                                Ingat Saya (Remember me)
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mb-2">Login</button>

                        <a href="{{ route('redirect.google') }}" class="btn btn-secondary w-100 py-2 fw-semibold mb-3">
                            <i class="fab fa-google me-2"></i>Login with Google
                        </a>

                        <!-- TOMBOL / LINK REGISTER DI BAWAH BUTTON LOGIN -->
                        <div class="text-center">
                            <small class="text-muted">Belum punya akun? 
                                <a href="{{ route('register') }}" class="text-primary fw-semibold text-decoration-none">Daftar / Register di sini</a>
                            </small>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection