<x-layouts.app title="Student Details">
    <div class="mx-auto w-full max-w-4xl">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 md:text-3xl">Student Details</h1>
                <p class="mt-1 text-sm text-gray-500">Full information about this student.</p>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row">
                <a href="{{ route('students.index') }}"
                   class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">Back to Students</a>
                <a href="{{ route('students.edit', $student) }}"
                   class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Edit Student</a>
            </div>
        </div>

        {{-- One column on mobile, two columns from the medium breakpoint up. --}}
        <dl class="mt-6 grid grid-cols-1 gap-x-6 gap-y-5 rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6 md:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-gray-500">ID</dt>
                <dd class="mt-1 text-gray-900">{{ $student->id }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-500">Name</dt>
                <dd class="mt-1 font-semibold text-gray-900">{{ $student->name }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-500">Email</dt>
                <dd class="mt-1 break-all text-gray-900">{{ $student->email }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-500">Phone</dt>
                <dd class="mt-1 text-gray-900">{{ $student->phone }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-500">Date of Birth</dt>
                <dd class="mt-1 text-gray-900">{{ $student->date_of_birth?->format('d M Y') }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-gray-500">Age</dt>
                <dd class="mt-1 text-gray-900">{{ $student->age ?? 'Not available' }}</dd>
            </div>
            <div class="md:col-span-2">
                <dt class="text-sm font-medium text-gray-500">Address</dt>
                <dd class="mt-1 text-gray-900">{{ $student->address }}</dd>
            </div>
        </dl>
    </div>
</x-layouts.app>
