<x-layouts.app title="Register">
    <h1>Register</h1>

    <form method="POST" action="{{ route('register.store') }}" class="form">
        @csrf
        <x-form-input name="name" label="Name" required />
        <x-form-input name="email" label="Email" type="email" required />
        <x-form-input name="password" label="Password" type="password" required />
        <x-form-input name="password_confirmation" label="Confirm Password" type="password" required />
        <div class="form-actions">
            <button type="submit" class="button">Register</button>
        </div>
    </form>
</x-layouts.app>
