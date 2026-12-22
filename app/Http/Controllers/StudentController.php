<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    private const int STUDENTS_PER_PAGE = 10;

    /**
     * Return only the page; the students are loaded afterwards by data() using Fetch.
     */
    public function index(): View
    {
        return view('student.list');
    }

    /**
     * Return one page of students, filtered by the optional search term, as JSON.
     */
    public function data(Request $request): JsonResponse
    {
        $search = $request->string('search')->trim()->toString();

        $query = Student::query()->when(
            $search !== '',
            fn (Builder $builder) => $builder->where(fn (Builder $condition) => $condition
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")),
        );

        // e.g. 47 students / 10 per page = 5 pages. An empty result still counts as one page.
        $lastPage = max(1, (int) ceil($query->count() / self::STUDENTS_PER_PAGE));
        $page = min(max(1, $request->integer('page', 1)), $lastPage);

        $students = $query
            ->orderBy('id')
            ->skip(($page - 1) * self::STUDENTS_PER_PAGE)
            ->take(self::STUDENTS_PER_PAGE)
            ->get(['id', 'name', 'email', 'phone']);

        return response()->json([
            'students' => $students,
            'current_page' => $page,
            'last_page' => $lastPage,
        ]);
    }

    public function create(): View
    {
        return view('student.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $student = Student::create($request->validate($this->rules()));

        return redirect()
            ->route('students.index')
            ->with('success', "Student {$student->name} created successfully!");
    }

    public function show(Student $student): View
    {
        return view('student.detail', ['student' => $student]);
    }

    public function edit(Student $student): View
    {
        return view('student.edit', ['student' => $student]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $student->update($request->validate($this->rules($student)));

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student updated successfully!');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully!');
    }

    private function rules(?Student $student = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('students')->ignore($student?->id),
            ],
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date',
        ];
    }
}
