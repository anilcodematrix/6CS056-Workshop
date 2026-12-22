<x-layouts.app title="Courses">
    {{-- Page header: stacked on mobile, title and action side by side from the small breakpoint up. --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 md:text-3xl">Courses</h1>
            <p class="mt-1 text-sm text-gray-500">Browse, search and manage the courses offered by the institute.</p>
        </div>

        <a href="{{ route('courses.create') }}"
           class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Add Course</a>
    </div>

    <div class="mt-6 rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 p-4">
            <label for="course-search" class="mb-1 block text-sm font-medium text-gray-700">Search Courses</label>
            <input type="search" id="course-search" placeholder="Search by course name..."
                   class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30 sm:max-w-sm">
        </div>

        {{-- The table keeps a minimum width and scrolls sideways on narrow screens. --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-600">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Name</th>
                        @if(auth()->user()->isAdmin())
                            <th class="px-4 py-3">Owner</th>
                        @endif
                        <th class="px-4 py-3">Duration</th>
                        <th class="px-4 py-3">Fee</th>
                        <th class="px-4 py-3">Difficulty</th>
                        <th class="px-4 py-3">Active</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody id="course-results">
                    @forelse($courses as $course)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap border-t border-gray-100 px-4 py-3 text-gray-500">{{ $course->id }}</td>
                            <td class="whitespace-nowrap border-t border-gray-100 px-4 py-3 font-medium text-gray-900">{{ $course->name }}</td>
                            @if(auth()->user()->isAdmin())
                                <td class="whitespace-nowrap border-t border-gray-100 px-4 py-3">{{ $course->user->name }}</td>
                            @endif
                            <td class="whitespace-nowrap border-t border-gray-100 px-4 py-3">{{ $course->duration }} weeks</td>
                            <td class="whitespace-nowrap border-t border-gray-100 px-4 py-3">{{ number_format($course->fee, 2) }}</td>
                            <td class="whitespace-nowrap border-t border-gray-100 px-4 py-3">{{ $course->difficulty }}</td>
                            <td class="whitespace-nowrap border-t border-gray-100 px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $course->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">{{ $course->is_active ? 'Yes' : 'No' }}</span>
                            </td>
                            <td class="whitespace-nowrap border-t border-gray-100 px-4 py-3">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('courses.show', $course) }}" class="rounded-md px-2 py-1 text-sm font-medium text-blue-600 hover:bg-blue-50">View</a>
                                    <a href="{{ route('courses.edit', $course) }}" class="rounded-md px-2 py-1 text-sm font-medium text-blue-600 hover:bg-blue-50">Edit</a>
                                    <x-delete-form :action="route('courses.destroy', $course)" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 8 : 7 }}" class="border-t border-gray-100 px-4 py-6 text-center text-gray-500">No courses found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const coursesUrl = @json(url('courses'));
        const isAdmin = @json(auth()->user()->isAdmin());
        const columnCount = isAdmin ? 8 : 7;

        // Same Tailwind classes as the rows rendered by Blade.
        const cellClasses = 'whitespace-nowrap border-t border-gray-100 px-4 py-3';
        const actionLinkClasses = 'rounded-md px-2 py-1 text-sm font-medium text-blue-600 hover:bg-blue-50';

        let searchTimeout;
        let searchController = null;

        async function searchCourses(search) {
            // Cancel the previous request so an older response cannot overwrite newer results.
            searchController?.abort();
            searchController = new AbortController();

            const params = new URLSearchParams({ search });

            try {
                const response = await fetch(`${coursesUrl}/search?${params}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: searchController.signal,
                });

                if (!response.ok) {
                    throw new Error(`Server responded with status ${response.status}`);
                }

                const data = await response.json();

                courseResults.innerHTML = data.courses.length > 0
                    ? data.courses.map(buildTableRow).join('')
                    : buildMessageRow('No courses found.');
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error(error);
                courseResults.innerHTML = buildMessageRow('Could not load courses. Please try again.');
            }
        }

        // Debounce: only search once the user has stopped typing for 300 ms.
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);

            searchTimeout = setTimeout(() => searchCourses(this.value.trim()), 300);
        });

        function buildTableRow(course) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const activeBadgeClasses = course.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600';

            return `
                <tr class="hover:bg-gray-50">
                    <td class="${cellClasses} text-gray-500">${course.id}</td>
                    <td class="${cellClasses} font-medium text-gray-900">${escapeHtml(course.name)}</td>
                    ${isAdmin ? `<td class="${cellClasses}">${escapeHtml(course.user?.name)}</td>` : ''}
                    <td class="${cellClasses}">${course.duration} weeks</td>
                    <td class="${cellClasses}">${formatFee(course.fee)}</td>
                    <td class="${cellClasses}">${escapeHtml(course.difficulty)}</td>
                    <td class="${cellClasses}">
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium ${activeBadgeClasses}">${course.is_active ? 'Yes' : 'No'}</span>
                    </td>
                    <td class="${cellClasses}">
                        <div class="flex items-center gap-1">
                            <a href="${coursesUrl}/${course.id}" class="${actionLinkClasses}">View</a>
                            <a href="${coursesUrl}/${course.id}/edit" class="${actionLinkClasses}">Edit</a>
                            <form action="${coursesUrl}/${course.id}" method="POST" class="inline"
                                  onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="cursor-pointer rounded-md bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            `;
        }

        function buildMessageRow(message) {
            return `<tr><td colspan="${columnCount}" class="border-t border-gray-100 px-4 py-6 text-center text-gray-500">${message}</td></tr>`;
        }

        function formatFee(fee) {
            return Number(fee).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        // Course names are typed by users, so escape them before putting them into HTML.
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (character) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
            })[character]);
        }
    </script>
</x-layouts.app>
