<x-layouts.app title="Courses">
    <h1>Courses</h1>
    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>

    <div class="form-group search-group">
        <label for="course-search">Search Courses</label>
        <input type="search" id="course-search" placeholder="Search by course name...">
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                @if(auth()->user()->isAdmin())
                    <th>Owner</th>
                @endif
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    @if(auth()->user()->isAdmin())
                        <td>{{ $course->user->name }}</td>
                    @endif
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ auth()->user()->isAdmin() ? 8 : 7 }}">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const coursesUrl = @json(url('courses'));
        const isAdmin = @json(auth()->user()->isAdmin());
        const columnCount = isAdmin ? 8 : 7;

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

            return `
                <tr>
                    <td>${course.id}</td>
                    <td>${escapeHtml(course.name)}</td>
                    ${isAdmin ? `<td>${escapeHtml(course.user?.name)}</td>` : ''}
                    <td>${course.duration} weeks</td>
                    <td>${formatFee(course.fee)}</td>
                    <td>${escapeHtml(course.difficulty)}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>
                    <td>
                        <a href="${coursesUrl}/${course.id}">View</a>
                        <a href="${coursesUrl}/${course.id}/edit">Edit</a>
                        <form action="${coursesUrl}/${course.id}" method="POST" class="inline-form"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }

        function buildMessageRow(message) {
            return `<tr><td colspan="${columnCount}">${message}</td></tr>`;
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
