<x-layouts.app title="Login">
    <h1>Login</h1>

    <form method="POST" action="{{ route('login.store') }}" class="form">
        @csrf
        <x-form-input name="email" label="Email" type="email" required />
        <x-form-input name="password" label="Password" type="password" required />
        <div class="form-actions">
            <button type="submit" class="button">Login</button>
        </div>
    </form>
</x-layouts.app>
