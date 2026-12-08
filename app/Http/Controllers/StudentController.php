<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(): View
    {
        return view('student.list');
    }

    public function data(Request $request): JsonResponse
    {
        $searchInput = $request->query('search', '');
        $search = is_string($searchInput) ? trim($searchInput) : '';
        $pageInput = $request->query('page', 1);
        $requestedPage = filter_var($pageInput, FILTER_VALIDATE_INT);
        $page = is_int($requestedPage) && $requestedPage > 0
            ? $requestedPage
            : 1;
        $pageSize = 10;

        $query = Student::query();

        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('name', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhere('phone', 'like', $pattern);
            });
        }

        $totalStudents = $query->count();
        $lastPage = max(1, (int) ceil($totalStudents / $pageSize));
        $currentPage = min($page, $lastPage);
        $students = $query
            ->orderBy('id')
            ->skip(($currentPage - 1) * $pageSize)
            ->take($pageSize)
            ->get(['id', 'name', 'email', 'phone']);

        return response()->json([
            'students' => $students,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
        ]);
    }

    public function create()
    {
        return view('student.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        Student::create($validated);

        return redirect()
            ->route('students.index')
            ->with('success', 'Student created successfully.');
    }

    public function show(Student $student)
    {
        return view('student.detail', compact('student'));
    }

    public function edit(Student $student)
    {
        return view('student.edit', compact('student'));
    }

    public function update(Request $request, Student $student)
    {
        $validated = $request->validate($this->rules($student));

        $student->update($validated);

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student updated successfully.');
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully.');
    }

    private function rules(?Student $student = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                $student
                    ? Rule::unique('students', 'email')->ignore($student)
                    : Rule::unique('students', 'email'),
            ],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'date_of_birth' => ['nullable', 'date'],
        ];
    }
}
