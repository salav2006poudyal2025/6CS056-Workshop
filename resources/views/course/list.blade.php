<x-layouts.app title="Courses">
    <div class="page-heading">
        <h1>Courses</h1>
        <a class="button" href="{{ route('courses.create') }}">Create Course</a>
    </div>

    <div class="form-group">
        <label for="course-search">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
            aria-describedby="course-search-status"
        >
    </div>
    <p id="course-search-status" role="status" aria-live="polite"></p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody
            id="course-results"
            data-search-url="{{ route('courses.search') }}"
            data-show-url="{{ route('courses.show', ['course' => '__COURSE_ID__']) }}"
            data-edit-url="{{ route('courses.edit', ['course' => '__COURSE_ID__']) }}"
            data-destroy-url="{{ route('courses.destroy', ['course' => '__COURSE_ID__']) }}"
        >
            @forelse ($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }}</td>
                    <td>Rs. {{ number_format((float) $course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td class="actions">
                        @can('manage-course', $course)
                            <a class="button button-secondary" href="{{ route('courses.show', $course) }}">View</a>
                            <a class="button button-secondary" href="{{ route('courses.edit', $course) }}">Edit</a>
                            <x-delete-form
                                :action="route('courses.destroy', $course)"
                                label="Delete"
                            />
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No courses found.</td></tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const courseSearchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const courseSearchStatus = document.querySelector('#course-search-status');
        const courseSearchUrl = courseResults.dataset.searchUrl;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        let courseSearchTimeout;
        let courseController = null;
        let courseRequestId = 0;

        function courseUrl(template, courseId) {
            return template.replace('__COURSE_ID__', encodeURIComponent(String(courseId)));
        }

        function buildCourseDeleteForm(action) {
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

        function buildTableRow(course) {
            const row = document.createElement('tr');

            for (const value of [
                course.id,
                course.name,
                course.duration,
                `Rs. ${Number(course.fee).toFixed(2)}`,
                course.difficulty,
            ]) {
                const cell = document.createElement('td');
                cell.textContent = String(value);
                row.append(cell);
            }

            const actions = document.createElement('td');
            actions.className = 'actions';

            const viewLink = document.createElement('a');
            viewLink.className = 'button button-secondary';
            viewLink.href = courseUrl(courseResults.dataset.showUrl, course.id);
            viewLink.textContent = 'View';
            actions.append(viewLink);

            if (course.can_manage) {
                const editLink = document.createElement('a');
                editLink.className = 'button button-secondary';
                editLink.href = courseUrl(courseResults.dataset.editUrl, course.id);
                editLink.textContent = 'Edit';

                actions.append(
                    editLink,
                    buildCourseDeleteForm(
                        courseUrl(courseResults.dataset.destroyUrl, course.id)
                    )
                );
            }

            row.append(actions);

            return row;
        }

        function renderCourses(courses) {
            const rows = document.createDocumentFragment();

            if (courses.length === 0) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 6;
                cell.textContent = 'No courses found.';
                row.append(cell);
                rows.append(row);
            } else {
                for (const course of courses) {
                    rows.append(buildTableRow(course));
                }
            }

            courseResults.replaceChildren(rows);
        }

        function isCourse(course) {
            return course !== null
                && typeof course === 'object'
                && (typeof course.id === 'number' || typeof course.id === 'string')
                && typeof course.name === 'string'
                && (typeof course.duration === 'number' || typeof course.duration === 'string')
                && (typeof course.fee === 'number' || typeof course.fee === 'string')
                && typeof course.difficulty === 'string'
                && typeof course.can_manage === 'boolean';
        }

        async function searchCourses(search) {
            const requestId = ++courseRequestId;
            courseController?.abort();
            courseController = new AbortController();
            const controller = courseController;
            const parameters = new URLSearchParams();
            parameters.set('search', search.trim());
            const url = new URL(courseSearchUrl, window.location.href);
            url.search = parameters.toString();
            courseSearchStatus.textContent = 'Searching courses...';

            try {
                const response = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error(`Course search failed with HTTP ${response.status}.`);
                }

                const courses = await response.json();

                if (!Array.isArray(courses) || !courses.every(isCourse)) {
                    throw new Error('The course search response has an unexpected format.');
                }

                if (requestId !== courseRequestId) {
                    return;
                }

                renderCourses(courses);
                courseSearchStatus.textContent = '';
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                if (requestId === courseRequestId) {
                    courseSearchStatus.textContent =
                        'Unable to search courses. Please try again.';
                }
            } finally {
                if (courseController === controller) {
                    courseController = null;
                }
            }
        }

        courseSearchInput.addEventListener('input', () => {
            clearTimeout(courseSearchTimeout);
            courseRequestId++;
            courseController?.abort();
            courseController = null;
            courseSearchStatus.textContent = 'Waiting to search...';
            courseSearchTimeout = setTimeout(() => {
                searchCourses(courseSearchInput.value);
            }, 300);
        });
    </script>
</x-layouts.app>
