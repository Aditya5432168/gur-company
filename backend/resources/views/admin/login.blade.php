@extends('admin.layout')

@section('title', 'Admin sign in')

@section('body')
    <main class="login-shell">
        <p class="brand">THE GUR COMPANY</p>
        <section class="panel">
            <h1>Admin sign in</h1>
            <p class="muted">Sign in to manage the products shown in your collection.</p>
            @if ($errors->any())
                <p class="error" role="alert">{{ $errors->first() }}</p>
            @endif
            <form method="post" action="{{ route('login') }}">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    @error('password') <p class="error">{{ $message }}</p> @enderror
                </div>
                <button class="button" type="submit">Sign in</button>
            </form>
        </section>
    </main>
@endsection
