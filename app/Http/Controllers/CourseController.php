<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $courses = $user->role === 'admin'
            ? Course::query()->latest()->get()
            : $user->courses()->latest()->get();

        return view('course.list', compact('courses'));
    }

    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        $searchInput = $request->query('search', '');
        $search = is_string($searchInput) ? trim($searchInput) : '';
        $query = $user->role === 'admin'
            ? Course::query()
            : $user->courses();

        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $courses = $query->latest()->get()->map(
            fn (Course $course): array => [
                'id' => $course->id,
                'name' => $course->name,
                'duration' => $course->duration,
                'fee' => $course->fee,
                'difficulty' => $course->difficulty,
                'can_manage' => $user->can('manage-course', $course),
            ]
        );

        return response()->json($courses->values());
    }

    public function create(): View
    {
        return view('course.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated['is_active'] = $request->boolean('is_active');

        $request->user()->courses()->create($validated);

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course created successfully.');
    }

    public function show(Course $course): View
    {
        Gate::authorize('manage-course', $course);

        return view('course.detail', compact('course'));
    }

    public function edit(Course $course): View
    {
        Gate::authorize('manage-course', $course);

        return view('course.edit', compact('course'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('manage-course', $course);

        $validated = $request->validate($this->rules());
        $validated['is_active'] = $request->boolean('is_active');

        $course->update($validated);

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Course updated successfully.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('manage-course', $course);

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully.');
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration' => ['required', 'integer', 'min:1'],
            'fee' => ['required', 'numeric', 'min:0'],
            'difficulty' => ['required', Rule::in(['Easy', 'Medium', 'Hard'])],
            'is_active' => ['boolean'],
        ];
    }
}
