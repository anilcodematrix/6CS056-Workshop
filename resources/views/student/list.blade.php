<x-layouts.app title="Students">
    <h1>Students</h1>
    <a href="{{ route('students.create') }}" class="btn">Create Student</a>

    <div class="form-group search-group">
        <label for="student-search">Search Students</label>
        <input type="search" id="student-search" placeholder="Search students...">
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="student-table-body">
            {{-- Students will be loaded using Fetch API --}}
        </tbody>
    </table>

    <div id="student-pagination" class="pagination">
        <button type="button" id="student-previous" class="btn" disabled>Previous</button>
        <span id="student-page">Page 1</span>
        <button type="button" id="student-next" class="btn">Next</button>
    </div>

    <script>
        const studentSearchInput = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');
        const studentsUrl = @json(url('students'));

        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout;

        async function loadStudents(page = 1) {
            const search = studentSearchInput.value.trim();

            const params = new URLSearchParams();
            if (search !== '') {
                params.set('search', search);
            }
            params.set('page', page);

            // Cancel the previous request so an older response cannot overwrite newer results.
            studentController?.abort();
            studentController = new AbortController();

            try {
                const response = await fetch(`${studentsUrl}/data?${params}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: studentController.signal,
                });

                if (!response.ok) {
                    throw new Error(`Server responded with status ${response.status}`);
                }

                const data = await response.json();

                studentTableBody.innerHTML = renderStudents(data);

                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error(error);
                studentTableBody.innerHTML = `
                    <tr>
                        <td colspan="5">Could not load students. Please try again.</td>
                    </tr>
                `;
            }
        }

        function renderStudents(data) {
            let studentTableRows = '';

            if (data.students.length === 0) {
                studentTableRows = `
                    <tr>
                        <td colspan="5">No students found.</td>
                    </tr>
                `;

                return studentTableRows;
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            data.students.forEach(student => {
                studentTableRows += `
                    <tr>
                        <td>${student.id}</td>
                        <td>${escapeHtml(student.name)}</td>
                        <td>${escapeHtml(student.email)}</td>
                        <td>${escapeHtml(student.phone)}</td>
                        <td>
                            <a href="${studentsUrl}/${student.id}">View</a>
                            <a href="${studentsUrl}/${student.id}/edit">Edit</a>
                            <form action="${studentsUrl}/${student.id}" method="POST" class="inline-form"
                                  onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn">Delete</button>
                            </form>
                        </td>
                    </tr>
                `;
            });

            return studentTableRows;
        }

        function updateStudentPagination(currentStudentPage, lastStudentPage) {
            const previousButton = document.querySelector('#student-previous');
            const nextButton = document.querySelector('#student-next');
            const pageLabel = document.querySelector('#student-page');

            // Disable Previous on the first page.
            previousButton.disabled = currentStudentPage === 1;

            // Disable Next on the last page.
            nextButton.disabled = currentStudentPage === lastStudentPage;

            // Display the current page.
            pageLabel.textContent = `Page ${currentStudentPage} of ${lastStudentPage}`;
        }

        // Student details are typed by users, so escape them before putting them into HTML.
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (character) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
            })[character]);
        }

        document.addEventListener('DOMContentLoaded', function () {
            loadStudents(1);
        });

        document.querySelector('#student-next').addEventListener('click', function () {
            if (currentStudentPage < lastStudentPage) {
                loadStudents(currentStudentPage + 1);
            }
        });

        document.querySelector('#student-previous').addEventListener('click', function () {
            if (currentStudentPage > 1) {
                loadStudents(currentStudentPage - 1);
            }
        });

        // Debounce: wait until typing stops, then always search from page 1.
        studentSearchInput.addEventListener('input', function () {
            clearTimeout(studentSearchTimeout);

            studentSearchTimeout = setTimeout(() => loadStudents(1), 300);
        });
    </script>
</x-layouts.app>
