<nav class="navbar">
    <a class="navbar-brand" href="{{ auth()->check() ? route('courses.index') : route('login') }}">Training Institute</a>
    <div class="navbar-links">
        @auth
            <a class="{{ request()->routeIs('courses.*') ? 'active' : '' }}" href="{{ route('courses.index') }}">Courses</a>
            <a class="{{ request()->routeIs('students.*') ? 'active' : '' }}" href="{{ route('students.index') }}">Students</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="navbar-link-button" type="submit">Logout</button>
            </form>
        @else
            <a class="{{ request()->routeIs('login') ? 'active' : '' }}" href="{{ route('login') }}">Login</a>
            <a class="{{ request()->routeIs('register') ? 'active' : '' }}" href="{{ route('register') }}">Register</a>
        @endauth
    </div>
</nav>
