<x-layouts.app title="Students">
    <div class="page-heading">
        <h1>Students</h1>
        <a class="button" href="{{ route('students.create') }}">Create Student</a>
    </div>

    <div class="form-group">
        <label for="student-search">Search Students</label>
        <input
            type="search"
            id="student-search"
            placeholder="Search students..."
            aria-describedby="student-search-status"
        >
    </div>
    <p id="student-search-status" role="status" aria-live="polite"></p>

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
        <tbody
            id="student-table-body"
            data-data-url="{{ route('students.data') }}"
            data-show-url="{{ route('students.show', ['student' => '__STUDENT_ID__']) }}"
            data-edit-url="{{ route('students.edit', ['student' => '__STUDENT_ID__']) }}"
            data-destroy-url="{{ route('students.destroy', ['student' => '__STUDENT_ID__']) }}"
        ></tbody>
    </table>

    <div id="student-pagination">
        <button type="button" id="student-previous" disabled>Previous</button>
        <span id="student-page">Page 1</span>
        <button type="button" id="student-next" disabled>Next</button>
    </div>

    <script>
        const studentSearchInput = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');
        const studentSearchStatus = document.querySelector('#student-search-status');
        const studentPreviousButton = document.querySelector('#student-previous');
        const studentNextButton = document.querySelector('#student-next');
        const studentPageLabel = document.querySelector('#student-page');
        const studentDataUrl = studentTableBody.dataset.dataUrl;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout;
        let studentRequestId = 0;

        function studentUrl(template, studentId) {
            return template.replace('__STUDENT_ID__', encodeURIComponent(String(studentId)));
        }

        function buildStudentDeleteForm(action) {
            if (!csrfToken) {
                throw new Error('The CSRF token is unavailable.');
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = action;
            form.className = 'delete-form';
            form.addEventListener('submit', (event) => {
                if (!window.confirm('Are you sure you want to delete this item?')) {
                    event.preventDefault();
                }
            });

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = csrfToken;

            const methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = 'DELETE';

            const button = document.createElement('button');
            button.type = 'submit';
            button.className = 'button button-danger';
            button.textContent = 'Delete';

            form.append(tokenInput, methodInput, button);

            return form;
        }

        function buildStudentRow(student) {
            const row = document.createElement('tr');

            for (const value of [student.id, student.name, student.email, student.phone]) {
                const cell = document.createElement('td');
                cell.textContent = String(value);
                row.append(cell);
            }

            const actions = document.createElement('td');
            actions.className = 'actions';

            const viewLink = document.createElement('a');
            viewLink.className = 'button button-secondary';
            viewLink.href = studentUrl(studentTableBody.dataset.showUrl, student.id);
            viewLink.textContent = 'View';

            const editLink = document.createElement('a');
            editLink.className = 'button button-secondary';
            editLink.href = studentUrl(studentTableBody.dataset.editUrl, student.id);
            editLink.textContent = 'Edit';

            actions.append(
                viewLink,
                editLink,
                buildStudentDeleteForm(
                    studentUrl(studentTableBody.dataset.destroyUrl, student.id)
                )
            );
            row.append(actions);

            return row;
        }

        function renderStudents(students) {
            const rows = document.createDocumentFragment();

            if (students.length === 0) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 5;
                cell.textContent = 'No students found.';
                row.append(cell);
                rows.append(row);
            } else {
                for (const student of students) {
                    rows.append(buildStudentRow(student));
                }
            }

            studentTableBody.replaceChildren(rows);
        }

        function updateStudentPagination(currentPage, lastPage) {
            studentPreviousButton.disabled = currentPage <= 1;
            studentNextButton.disabled = currentPage >= lastPage;
            studentPageLabel.textContent = `Page ${currentPage}`;
        }

        function isStudent(student) {
            return student !== null
                && typeof student === 'object'
                && (typeof student.id === 'number' || typeof student.id === 'string')
                && typeof student.name === 'string'
                && typeof student.email === 'string'
                && typeof student.phone === 'string';
        }

        async function loadStudents(page = 1) {
            const requestId = ++studentRequestId;
            studentController?.abort();
            studentController = new AbortController();
            const controller = studentController;
            const parameters = new URLSearchParams();
            const search = studentSearchInput.value.trim();

            if (search !== '') {
                parameters.set('search', search);
            }

            parameters.set('page', String(page));
            const url = new URL(studentDataUrl, window.location.href);
            url.search = parameters.toString();
            studentPreviousButton.disabled = true;
            studentNextButton.disabled = true;
            studentSearchStatus.textContent = 'Loading students...';

            try {
                const response = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error(`Student request failed with HTTP ${response.status}.`);
                }

                const data = await response.json();

                if (
                    data === null
                    || typeof data !== 'object'
                    || !Array.isArray(data.students)
                    || !data.students.every(isStudent)
                    || !Number.isInteger(data.current_page)
                    || data.current_page < 1
                    || !Number.isInteger(data.last_page)
                    || data.last_page < 1
                ) {
                    throw new Error('The student response has an unexpected format.');
                }

                if (requestId !== studentRequestId) {
                    return;
                }

                renderStudents(data.students);
                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);
                studentSearchStatus.textContent = '';
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                if (requestId === studentRequestId) {
                    studentSearchStatus.textContent =
                        'Unable to load students. Please try again.';
                    updateStudentPagination(currentStudentPage, lastStudentPage);
                }
            } finally {
                if (studentController === controller) {
                    studentController = null;
                }
            }
        }

        studentSearchInput.addEventListener('input', () => {
            clearTimeout(studentSearchTimeout);
            studentRequestId++;
            studentController?.abort();
            studentController = null;
            studentPreviousButton.disabled = true;
            studentNextButton.disabled = true;
            studentSearchStatus.textContent = 'Waiting to search...';
            studentSearchTimeout = setTimeout(() => {
                loadStudents(1);
            }, 300);
        });

        studentNextButton.addEventListener('click', () => {
            if (currentStudentPage < lastStudentPage) {
                clearTimeout(studentSearchTimeout);
                loadStudents(currentStudentPage + 1);
            }
        });

        studentPreviousButton.addEventListener('click', () => {
            if (currentStudentPage > 1) {
                clearTimeout(studentSearchTimeout);
                loadStudents(currentStudentPage - 1);
            }
        });

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => loadStudents(1), { once: true });
        } else {
            loadStudents(1);
        }
    </script>
</x-layouts.app>
