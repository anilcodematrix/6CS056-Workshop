<x-layouts.app title="Edit Student">
    <div class="mx-auto w-full max-w-2xl">
        <h1 class="text-2xl font-bold text-gray-900 md:text-3xl">Edit Student</h1>
        <p class="mt-1 text-sm text-gray-500">Update the details of {{ $student->name }}.</p>

        <form action="{{ route('students.update', $student) }}" method="POST"
              class="mt-6 space-y-5 rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            @csrf
            @method('PUT')

            <x-students.form :student="$student" />

            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('students.show', $student) }}"
                   class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">Cancel</a>
                <button type="submit"
                        class="inline-flex cursor-pointer items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Update Student</button>
            </div>
        </form>
    </div>
</x-layouts.app>
