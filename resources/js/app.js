import './bootstrap';

const state = {
    accessToken: sessionStorage.getItem('ems_access_token') ?? '',
    user: null,
    sidebarCollapsed: false,
    modalAction: null,
    studentsPage: 1,
    studentsQuery: '',
    studentsSort: 'created_at:desc',
    references: { students: [], courses: [], subjects: [], sections: [], reports: null },
};

const app = document.querySelector('#app');
const routes = new Set(['/login', '/signup', '/forgot-password', '/dashboard', '/students', '/courses', '/subjects', '/sections', '/enrollment', '/reports']);

document.addEventListener('DOMContentLoaded', async () => {
    bindEvents();
    await hydrateRoute();
});

function bindEvents() {
    window.addEventListener('popstate', hydrateRoute);

    document.addEventListener('click', async (event) => {
        const link = event.target.closest('[data-link]');
        if (link) {
            event.preventDefault();
            history.pushState({}, '', link.getAttribute('href'));
            await hydrateRoute();
        }

        const button = event.target.closest('[data-action]');
        if (!button) {
            return;
        }

        const action = button.dataset.action;

        if (action === 'toggle-sidebar') {
            state.sidebarCollapsed = !state.sidebarCollapsed;
            renderShell(window.location.pathname);
            await renderCurrentPage();
        }

        if (action === 'logout') {
            await logout();
        }

        if (action === 'close-modal') {
            closeModal();
        }

        if (action === 'confirm-modal' && typeof state.modalAction === 'function') {
            await state.modalAction();
            closeModal();
        }

        if (action === 'refresh-page') {
            await renderCurrentPage();
        }

        if (action === 'open-student') {
            await openStudentModal(button.dataset.id ?? '');
        }

        if (action === 'delete-student') {
            openConfirmModal('Delete this student record?', async () => {
                await api(`/students/${button.dataset.id}`, { method: 'DELETE' });
                toast('Student deleted successfully.');
                await renderStudentsPage();
            });
        }

        if (action === 'open-course') {
            await openCourseModal(button.dataset.id ?? '');
        }

        if (action === 'delete-course') {
            openConfirmModal('Delete this course?', async () => {
                await api(`/courses/${button.dataset.id}`, { method: 'DELETE' });
                toast('Course deleted successfully.');
                await renderCoursesPage();
            });
        }

        if (action === 'open-subject') {
            await openSubjectModal(button.dataset.id ?? '');
        }

        if (action === 'delete-subject') {
            openConfirmModal('Delete this subject?', async () => {
                await api(`/subjects/${button.dataset.id}`, { method: 'DELETE' });
                toast('Subject deleted successfully.');
                await renderSubjectsPage();
            });
        }

        if (action === 'open-section') {
            await openSectionModal(button.dataset.id ?? '');
        }

        if (action === 'delete-section') {
            openConfirmModal('Delete this section?', async () => {
                await api(`/sections/${button.dataset.id}`, { method: 'DELETE' });
                toast('Section deleted successfully.');
                await renderSectionsPage();
            });
        }

        if (action === 'open-enrollment') {
            await openEnrollmentModal(button.dataset.id ?? '');
        }

        if (action === 'assign-subject') {
            await openAssignSubjectModal(button.dataset.id ?? '');
        }

        if (action === 'delete-enrollment') {
            openConfirmModal('Delete this enrollment?', async () => {
                await api(`/enrollments/${button.dataset.id}`, { method: 'DELETE' });
                toast('Enrollment deleted successfully.');
                await renderEnrollmentPage();
            });
        }

        if (action === 'remove-assigned-subject') {
            openConfirmModal('Remove this assigned subject?', async () => {
                await api(`/enrollments/${button.dataset.enrollmentId}/subjects/${button.dataset.id}`, { method: 'DELETE' });
                toast('Assigned subject removed successfully.');
                await renderEnrollmentPage();
            });
        }

        if (action === 'page') {
            state.studentsPage = Number(button.dataset.page);
            await renderStudentsPage();
        }

        if (action === 'toggle-password') {
            const input = document.querySelector(button.dataset.target);
            if (input) {
                input.type = input.type === 'password' ? 'text' : 'password';
                button.textContent = input.type === 'password' ? 'Show' : 'Hide';
            }
        }
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;

        if (form.matches('[data-form="login"]')) {
            event.preventDefault();
            await submitLogin(form);
        }

        if (form.matches('[data-form="signup"]')) {
            event.preventDefault();
            await submitSignup(form);
        }

        if (form.matches('[data-form="forgot-password"]')) {
            event.preventDefault();
            await submitForgotPassword(form);
        }

        if (form.matches('[data-form="student"]')) {
            event.preventDefault();
            await submitEntityForm(form, 'student');
        }

        if (form.matches('[data-form="course"]')) {
            event.preventDefault();
            await submitEntityForm(form, 'course');
        }

        if (form.matches('[data-form="subject"]')) {
            event.preventDefault();
            await submitEntityForm(form, 'subject');
        }

        if (form.matches('[data-form="section"]')) {
            event.preventDefault();
            await submitEntityForm(form, 'section');
        }

        if (form.matches('[data-form="enrollment"]')) {
            event.preventDefault();
            await submitEntityForm(form, 'enrollment');
        }

        if (form.matches('[data-form="assign-subject"]')) {
            event.preventDefault();
            await submitEntityForm(form, 'assign-subject');
        }
    });

    document.addEventListener('input', async (event) => {
        if (event.target.matches('[name="student-search"]')) {
            state.studentsQuery = event.target.value;
            state.studentsPage = 1;
            await renderStudentsPage();
        }
    });

    document.addEventListener('change', async (event) => {
        if (event.target.matches('[name="student-sort"]')) {
            state.studentsSort = event.target.value;
            await renderStudentsPage();
        }
    });
}

async function hydrateRoute() {
    const path = routes.has(window.location.pathname) ? window.location.pathname : '/dashboard';

    if (!['/login', '/signup', '/forgot-password'].includes(path)) {
        const ok = await ensureAuth();
        if (!ok) {
            history.replaceState({}, '', '/login');
            return renderLogin();
        }
    }

    if (path === '/login') {
        renderLogin();
        return;
    }

    if (path === '/signup') {
        renderSignup();
        return;
    }

    if (path === '/forgot-password') {
        renderForgotPassword();
        return;
    }

    renderShell(path);
    await renderCurrentPage();
}

async function ensureAuth() {
    if (!state.accessToken) {
        const refreshed = await refresh();
        if (!refreshed) {
            return false;
        }
    }

    if (!state.user) {
        try {
            const response = await api('/auth/user');
            state.user = response.data.user;
        } catch {
            return false;
        }
    }

    return true;
}

function renderLogin() {
    document.title = 'Enrollment Management System | Login';
    app.innerHTML = `
        <section class="auth-screen">
            <div class="auth-card auth-card-wide">
                <div class="auth-visual">
                    <div class="auth-visual-overlay">
                        <p class="eyebrow">Campus Access</p>
                        <h2>Secure, modern enrollment workflows for students and administrators.</h2>
                        <p>Professional access with reusable APIs, responsive dashboards, and a campus-inspired interface.</p>
                    </div>
                </div>
                <div class="auth-panel">
                <div class="brand-mark">EMS</div>
                <h1>Enrollment Management System</h1>
                <p>Professional, secure, and ready for web or mobile API reuse.</p>
                <form class="stack" data-form="login" autocomplete="off">
                    <label class="field">
                        <span>Email</span>
                        <input type="email" name="login_email" autocomplete="off" autocapitalize="off" spellcheck="false" required />
                    </label>
                    <label class="field">
                        <span>Password</span>
                        <div class="password-field">
                            <input id="password" type="password" name="login_password" autocomplete="new-password" minlength="8" required />
                            <button type="button" class="ghost-button" data-action="toggle-password" data-target="#password">Show</button>
                        </div>
                    </label>
                    <label class="checkbox-row">
                        <input type="checkbox" name="remember" />
                        <span>Remember Me</span>
                    </label>
                    <button class="primary-button" type="submit">Login</button>
                    <div class="hint">Use an account that already exists in the API database.</div>
                    <div class="auth-links">
                        <a href="/signup" data-link>Create account</a>
                        <a href="/forgot-password" data-link>Forgot password?</a>
                    </div>
                    <div id="login-errors" class="form-errors"></div>
                </form>
                </div>
            </div>
            <div id="toast-root" class="toast-container"></div>
        </section>
    `;
}

function renderSignup() {
    document.title = 'Enrollment Management System | Sign Up';
    app.innerHTML = `
        <section class="auth-screen">
            <div class="auth-card auth-card-wide">
                <div class="auth-visual">
                    <div class="auth-visual-overlay">
                        <p class="eyebrow">Create Account</p>
                        <h2>Start with a valid account and enter the enrollment platform immediately.</h2>
                        <p>Your new user account will be created with basic validation and signed in automatically.</p>
                    </div>
                </div>
                <div class="auth-panel">
                    <div class="brand-mark">EMS</div>
                    <h1>Create Your Account</h1>
                    <p>Use your real email and a secure password to start.</p>
                    <form class="stack" data-form="signup" autocomplete="off">
                        <label class="field">
                            <span>Full Name</span>
                            <input type="text" name="name" autocomplete="off" required minlength="3" placeholder="Juan Dela Cruz" />
                        </label>
                        <label class="field">
                            <span>Email</span>
                            <input type="email" name="email" autocomplete="off" autocapitalize="off" spellcheck="false" required placeholder="you@example.com" />
                        </label>
                        <label class="field">
                            <span>Password</span>
                            <div class="password-field">
                                <input id="signup-password" type="password" name="password" autocomplete="new-password" minlength="8" required placeholder="Create a strong password" />
                                <button type="button" class="ghost-button" data-action="toggle-password" data-target="#signup-password">Show</button>
                            </div>
                        </label>
                        <label class="field">
                            <span>Confirm Password</span>
                            <div class="password-field">
                                <input id="signup-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required placeholder="Confirm your password" />
                                <button type="button" class="ghost-button" data-action="toggle-password" data-target="#signup-password-confirmation">Show</button>
                            </div>
                        </label>
                        <button class="primary-button" type="submit">Create Account</button>
                        <div class="auth-links">
                            <a href="/login" data-link>Already have an account? Log in</a>
                        </div>
                        <div id="signup-errors" class="form-errors"></div>
                    </form>
                </div>
            </div>
            <div id="toast-root" class="toast-container"></div>
        </section>
    `;
}

function renderForgotPassword() {
    document.title = 'Enrollment Management System | Forgot Password';
    app.innerHTML = `
        <section class="auth-screen">
            <div class="auth-card auth-card-wide">
                <div class="auth-visual">
                    <div class="auth-visual-overlay">
                        <p class="eyebrow">Recover Access</p>
                        <h2>Reset your password and get back into the platform.</h2>
                        <p>Enter your registered email and choose a new password.</p>
                    </div>
                </div>
                <div class="auth-panel">
                    <div class="brand-mark">EMS</div>
                    <h1>Forgot Password</h1>
                    <p>We’ll update your password directly for this local system.</p>
                    <form class="stack" data-form="forgot-password" autocomplete="off">
                        <label class="field">
                            <span>Email</span>
                            <input type="email" name="email" autocomplete="off" autocapitalize="off" spellcheck="false" required placeholder="you@example.com" />
                        </label>
                        <label class="field">
                            <span>New Password</span>
                            <div class="password-field">
                                <input id="forgot-password" type="password" name="password" autocomplete="new-password" minlength="8" required placeholder="Enter a new password" />
                                <button type="button" class="ghost-button" data-action="toggle-password" data-target="#forgot-password">Show</button>
                            </div>
                        </label>
                        <label class="field">
                            <span>Confirm New Password</span>
                            <div class="password-field">
                                <input id="forgot-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required placeholder="Confirm your new password" />
                                <button type="button" class="ghost-button" data-action="toggle-password" data-target="#forgot-password-confirmation">Show</button>
                            </div>
                        </label>
                        <button class="primary-button" type="submit">Reset Password</button>
                        <div class="auth-links">
                            <a href="/login" data-link>Back to login</a>
                            <a href="/signup" data-link>Create account</a>
                        </div>
                        <div id="forgot-errors" class="form-errors"></div>
                    </form>
                </div>
            </div>
            <div id="toast-root" class="toast-container"></div>
        </section>
    `;
}

function renderShell(path) {
    document.title = `Enrollment Management System | ${path.slice(1).replace(/^./, (v) => v.toUpperCase())}`;
    app.innerHTML = `
        <div class="dashboard-shell ${state.sidebarCollapsed ? 'sidebar-collapsed' : ''}">
            <aside class="sidebar">
                <div class="sidebar-header">
                    <div>
                        <p class="eyebrow">Control Center</p>
                        <h2>EMS Admin</h2>
                    </div>
                    <button class="icon-button" data-action="toggle-sidebar" type="button">☰</button>
                </div>
                <nav class="sidebar-nav">
                    ${navLink('/dashboard', 'Dashboard', path)}
                    ${navLink('/students', 'Students', path)}
                    ${navLink('/enrollment', 'Enrollment', path)}
                    ${navLink('/courses', 'Courses', path)}
                    ${navLink('/subjects', 'Subjects', path)}
                    ${navLink('/sections', 'Sections', path)}
                    ${navLink('/reports', 'Reports', path)}
                </nav>
            </aside>
            <main class="content-area">
                <header class="topbar">
                    <div>
                        <p class="eyebrow">Welcome, ${escapeHtml(state.user?.name ?? 'Admin')}</p>
                        <h1>${escapeHtml(path === '/dashboard' ? 'Dashboard' : path.slice(1).replace(/^./, (v) => v.toUpperCase()))}</h1>
                    </div>
                    <div class="profile-chip">
                        <div>
                            <strong>${escapeHtml(state.user?.email ?? '')}</strong>
                            <span>${escapeHtml(state.user?.role ?? '')}</span>
                        </div>
                        <button class="secondary-button" data-action="logout" type="button">Logout</button>
                    </div>
                </header>
                <section id="page-content" class="page-content">
                    ${loadingCard()}
                </section>
            </main>
        </div>
        <div id="modal-overlay" class="modal-overlay hidden">
            <div class="modal-card">
                <div id="modal-content"></div>
            </div>
        </div>
        <div id="toast-root" class="toast-container"></div>
    `;
}

async function renderCurrentPage() {
    const path = window.location.pathname;
    if (path === '/dashboard') return renderDashboardPage();
    if (path === '/students') return renderStudentsPage();
    if (path === '/courses') return renderCoursesPage();
    if (path === '/subjects') return renderSubjectsPage();
    if (path === '/sections') return renderSectionsPage();
    if (path === '/enrollment') return renderEnrollmentPage();
    if (path === '/reports') return renderReportsPage();
}

async function renderDashboardPage() {
    const response = await api('/dashboard/stats');
    const stats = response.data;
    document.querySelector('#page-content').innerHTML = `
        <section class="hero-panel">
            <div>
                <p class="eyebrow">Modern Enrollment Platform</p>
                <h2>Secure administration with reusable APIs and a polished dashboard workflow.</h2>
            </div>
            <button class="secondary-button" data-action="refresh-page" type="button">Refresh</button>
        </section>
        <section class="stats-grid">
            ${statCard('Total Students', stats.total_students, 'Student records stored and ready for management.')}
            ${statCard('Enrolled', stats.enrolled, 'Confirmed enrollment records.')}
            ${statCard('Pending', stats.pending, 'Applications still in progress.')}
            ${statCard('Courses', stats.courses, 'Available courses and programs.')}
        </section>
        <section class="panel-grid">
            <article class="panel">
                <h3>Platform Features</h3>
                <ul class="feature-list">
                    <li>JWT access tokens with refresh token rotation</li>
                    <li>Protected frontend navigation and API route guards</li>
                    <li>Student, enrollment, and course modules with reusable REST endpoints</li>
                </ul>
            </article>
            <article class="panel">
                <h3>Quick Actions</h3>
                <div class="quick-actions">
                    <a href="/students" data-link class="primary-button">Manage Students</a>
                    <a href="/enrollment" data-link class="secondary-button">Open Enrollment</a>
                </div>
            </article>
        </section>
    `;
}

async function renderStudentsPage() {
    const [sort, direction] = state.studentsSort.split(':');
    const response = await api(`/students?search=${encodeURIComponent(state.studentsQuery)}&sort=${sort}&direction=${direction}&page=${state.studentsPage}`);
    const page = response.data;

    document.querySelector('#page-content').innerHTML = `
        <section class="toolbar">
            <div class="toolbar-row">
                <input class="search-input" type="search" name="student-search" value="${escapeHtml(state.studentsQuery)}" placeholder="Search students..." />
                <select class="select-input" name="student-sort">
                    <option value="created_at:desc" ${selected(state.studentsSort, 'created_at:desc')}>Newest</option>
                    <option value="full_name:asc" ${selected(state.studentsSort, 'full_name:asc')}>Name A-Z</option>
                    <option value="email:asc" ${selected(state.studentsSort, 'email:asc')}>Email</option>
                </select>
                <button class="primary-button" data-action="open-student" type="button">Add Student</button>
            </div>
        </section>
        <section class="panel">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID Number</th>
                            <th>Full Name</th>
                            <th>Status</th>
                            <th>Address</th>
                            <th>Contact</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${page.data.length ? page.data.map(studentRow).join('') : '<tr><td colspan="6" class="empty-state">No students found.</td></tr>'}
                    </tbody>
                </table>
            </div>
            ${pagination(page.current_page, page.last_page)}
        </section>
    `;
}

async function renderCoursesPage() {
    const response = await api('/courses');
    const courses = response.data;
    document.querySelector('#page-content').innerHTML = `
        <section class="toolbar">
            <div class="toolbar-row">
                <button class="primary-button" data-action="open-course" type="button">Add Course</button>
                <button class="secondary-button" data-action="refresh-page" type="button">Refresh</button>
            </div>
        </section>
        <section class="card-grid">
            ${courses.map((course) => `
                <article class="feature-card">
                    <h3>${escapeHtml(course.course_name)}</h3>
                    <p>${escapeHtml(course.description ?? 'No description yet.')}</p>
                    <div class="card-footer">
                        <span>${course.enrollments_count} enrollments</span>
                        <div class="actions-cell">
                            <button class="ghost-button" data-action="open-course" data-id="${course.id}" type="button">Edit</button>
                            <button class="danger-button" data-action="delete-course" data-id="${course.id}" type="button">Delete</button>
                        </div>
                    </div>
                </article>
            `).join('')}
        </section>
    `;
}

async function renderSubjectsPage() {
    const [subjectsResponse, coursesResponse] = await Promise.all([
        api('/subjects'),
        api('/courses'),
    ]);

    state.references.subjects = subjectsResponse.data;
    state.references.courses = coursesResponse.data;

    document.querySelector('#page-content').innerHTML = `
        <section class="toolbar">
            <div class="toolbar-row">
                <button class="primary-button" data-action="open-subject" type="button">Add Subject</button>
                <button class="secondary-button" data-action="refresh-page" type="button">Refresh</button>
            </div>
        </section>
        <section class="panel">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Subject</th>
                            <th>Course</th>
                            <th>Units</th>
                            <th>Sections</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${subjectsResponse.data.length ? subjectsResponse.data.map(subjectRow).join('') : '<tr><td colspan="6" class="empty-state">No subjects available.</td></tr>'}
                    </tbody>
                </table>
            </div>
        </section>
    `;
}

async function renderSectionsPage() {
    const [sectionsResponse, subjectsResponse] = await Promise.all([
        api('/sections'),
        api('/subjects'),
    ]);

    state.references.sections = sectionsResponse.data;
    state.references.subjects = subjectsResponse.data;

    document.querySelector('#page-content').innerHTML = `
        <section class="toolbar">
            <div class="toolbar-row">
                <button class="primary-button" data-action="open-section" type="button">Create Section</button>
                <button class="secondary-button" data-action="refresh-page" type="button">Refresh</button>
            </div>
        </section>
        <section class="panel">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Section</th>
                            <th>Subject</th>
                            <th>Schedule</th>
                            <th>Room</th>
                            <th>Capacity</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${sectionsResponse.data.length ? sectionsResponse.data.map(sectionRow).join('') : '<tr><td colspan="6" class="empty-state">No sections available.</td></tr>'}
                    </tbody>
                </table>
            </div>
        </section>
    `;
}

async function renderEnrollmentPage() {
    const [enrollmentsResponse, studentsResponse, coursesResponse, subjectsResponse, sectionsResponse] = await Promise.all([
        api('/enrollments'),
        api('/students?per_page=100'),
        api('/courses'),
        api('/subjects'),
        api('/sections'),
    ]);

    state.references.students = studentsResponse.data.data;
    state.references.courses = coursesResponse.data;
    state.references.subjects = subjectsResponse.data;
    state.references.sections = sectionsResponse.data;

    document.querySelector('#page-content').innerHTML = `
        <section class="toolbar">
            <div class="toolbar-row">
                <button class="primary-button" data-action="open-enrollment" type="button">New Enrollment</button>
                <button class="secondary-button" data-action="refresh-page" type="button">Refresh</button>
            </div>
        </section>
        <section class="panel">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Subjects</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${enrollmentsResponse.data.length ? enrollmentsResponse.data.map(enrollmentRow).join('') : '<tr><td colspan="6" class="empty-state">No enrollments available.</td></tr>'}
                    </tbody>
                </table>
            </div>
        </section>
    `;
}

async function renderReportsPage() {
    const response = await api('/reports/overview');
    state.references.reports = response.data;

    document.querySelector('#page-content').innerHTML = `
        <section class="stats-grid">
            ${statCard('Enrolled', response.data.student_status_summary.enrolled, 'Students currently marked enrolled.')}
            ${statCard('Pending', response.data.student_status_summary.pending, 'Students waiting for full enrollment.')}
            ${statCard('Inactive', response.data.student_status_summary.inactive, 'Student records not currently active.')}
            ${statCard('Active', response.data.student_status_summary.active, 'Active student profiles in the system.')}
        </section>
        <section class="panel-grid">
            <article class="panel">
                <h3>Latest Enrollments</h3>
                <div class="report-list">
                    ${response.data.latest_enrollments.length ? response.data.latest_enrollments.map((item) => `
                        <div class="report-item">
                            <strong>${escapeHtml(item.student?.full_name ?? '')}</strong>
                            <span>${escapeHtml(item.course?.course_name ?? '')} • ${escapeHtml(item.status ?? '')}</span>
                        </div>
                    `).join('') : '<p>No enrollment records yet.</p>'}
                </div>
            </article>
            <article class="panel">
                <h3>Class List Per Section</h3>
                <div class="report-list">
                    ${response.data.class_lists.length ? response.data.class_lists.map((item) => `
                        <div class="report-item">
                            <strong>${escapeHtml(item.section_code ?? '')}</strong>
                            <span>${escapeHtml(item.subject?.subject_name ?? '')} • ${item.enrollment_subjects?.length ?? 0} students</span>
                        </div>
                    `).join('') : '<p>No section records yet.</p>'}
                </div>
            </article>
        </section>
    `;
}

async function submitLogin(form) {
    const errors = [];
    const email = form.login_email.value.trim();
    const password = form.login_password.value;

    if (!email) errors.push('Email is required.');
    if (!/\S+@\S+\.\S+/.test(email)) errors.push('Enter a valid email address.');
    if (!password) errors.push('Password is required.');
    if (password.length < 8) errors.push('Password must be at least 8 characters.');

    const errorBox = document.querySelector('#login-errors');
    if (errors.length) {
        errorBox.innerHTML = errors.map((error) => `<p>${escapeHtml(error)}</p>`).join('');
        return;
    }

    try {
        const response = await fetch('/api/auth/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                email,
                password,
                remember: form.remember.checked,
            }),
        });
        const payload = await response.json();
        if (!response.ok) throw new Error(payload.message ?? 'Login failed.');
        state.accessToken = payload.data.access_token;
        state.user = payload.data.user;
        sessionStorage.setItem('ems_access_token', state.accessToken);
        history.replaceState({}, '', '/dashboard');
        toast('Login successful.');
        await hydrateRoute();
    } catch (error) {
        errorBox.innerHTML = `<p>${escapeHtml(error.message)}</p>`;
    }
}

async function submitSignup(form) {
    const errors = [];
    if (!form.name.value.trim() || form.name.value.trim().length < 3) errors.push('Full name must be at least 3 characters.');
    if (!/\S+@\S+\.\S+/.test(form.email.value.trim())) errors.push('Enter a valid email address.');
    if (!form.password.value || form.password.value.length < 8) errors.push('Password must be at least 8 characters.');
    if (form.password.value !== form.password_confirmation.value) errors.push('Password confirmation does not match.');

    const errorBox = document.querySelector('#signup-errors');
    if (errors.length) {
        errorBox.innerHTML = errors.map((error) => `<p>${escapeHtml(error)}</p>`).join('');
        return;
    }

    try {
        const response = await fetch('/api/auth/register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                name: form.name.value.trim(),
                email: form.email.value.trim(),
                password: form.password.value,
                password_confirmation: form.password_confirmation.value,
            }),
        });
        const payload = await response.json();
        if (!response.ok) throw new Error((Object.values(payload.errors ?? {})[0] ?? [payload.message])[0] ?? 'Registration failed.');
        state.accessToken = payload.data.access_token;
        state.user = payload.data.user;
        sessionStorage.setItem('ems_access_token', state.accessToken);
        history.replaceState({}, '', '/dashboard');
        toast('Account created successfully.');
        await hydrateRoute();
    } catch (error) {
        errorBox.innerHTML = `<p>${escapeHtml(error.message)}</p>`;
    }
}

async function submitForgotPassword(form) {
    const errors = [];
    if (!/\S+@\S+\.\S+/.test(form.email.value.trim())) errors.push('Enter a valid email address.');
    if (!form.password.value || form.password.value.length < 8) errors.push('New password must be at least 8 characters.');
    if (form.password.value !== form.password_confirmation.value) errors.push('Password confirmation does not match.');

    const errorBox = document.querySelector('#forgot-errors');
    if (errors.length) {
        errorBox.innerHTML = errors.map((error) => `<p>${escapeHtml(error)}</p>`).join('');
        return;
    }

    try {
        const response = await fetch('/api/auth/forgot-password', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                email: form.email.value.trim(),
                password: form.password.value,
                password_confirmation: form.password_confirmation.value,
            }),
        });
        const payload = await response.json();
        if (!response.ok) throw new Error((Object.values(payload.errors ?? {})[0] ?? [payload.message])[0] ?? 'Password reset failed.');
        history.replaceState({}, '', '/login');
        renderLogin();
        toast(payload.message ?? 'Password updated successfully.');
    } catch (error) {
        errorBox.innerHTML = `<p>${escapeHtml(error.message)}</p>`;
    }
}

async function submitEntityForm(form, type) {
    try {
        const data = Object.fromEntries(new FormData(form).entries());
        const id = form.dataset.id;

        if (type === 'student') {
            await api(id ? `/students/${id}` : '/students', { method: id ? 'PUT' : 'POST', body: data });
            toast(id ? 'Student updated successfully.' : 'Student created successfully.');
            closeModal();
            await renderStudentsPage();
        }

        if (type === 'course') {
            await api(id ? `/courses/${id}` : '/courses', { method: id ? 'PUT' : 'POST', body: data });
            toast(id ? 'Course updated successfully.' : 'Course created successfully.');
            closeModal();
            await renderCoursesPage();
        }

        if (type === 'subject') {
            await api(id ? `/subjects/${id}` : '/subjects', { method: id ? 'PUT' : 'POST', body: data });
            toast(id ? 'Subject updated successfully.' : 'Subject created successfully.');
            closeModal();
            await renderSubjectsPage();
        }

        if (type === 'section') {
            const scheduleData = {
                day: data.day,
                start_time: data.start_time,
                end_time: data.end_time,
                room: data.room,
            };

            delete data.day;
            delete data.start_time;
            delete data.end_time;
            delete data.room;

            const sectionResponse = await api(id ? `/sections/${id}` : '/sections', { method: id ? 'PUT' : 'POST', body: data });
            const sectionId = sectionResponse.data.id;

            if (scheduleData.day && scheduleData.start_time && scheduleData.end_time) {
                const payload = { ...scheduleData, section_id: sectionId };
                if (form.dataset.scheduleId) {
                    await api(`/schedules/${form.dataset.scheduleId}`, { method: 'PUT', body: payload });
                } else {
                    await api('/schedules', { method: 'POST', body: payload });
                }
            }

            toast(id ? 'Section updated successfully.' : 'Section created successfully.');
            closeModal();
            await renderSectionsPage();
        }

        if (type === 'enrollment') {
            await api(id ? `/enrollments/${id}` : '/enrollments', { method: id ? 'PUT' : 'POST', body: data });
            toast(id ? 'Enrollment updated successfully.' : 'Enrollment created successfully.');
            closeModal();
            await renderEnrollmentPage();
        }

        if (type === 'assign-subject') {
            await api(`/enrollments/${form.dataset.enrollmentId}/subjects`, { method: 'POST', body: data });
            toast('Subject assigned successfully.');
            closeModal();
            await renderEnrollmentPage();
        }
    } catch (error) {
        toast(error.message);
    }
}

async function openStudentModal(id) {
    const student = id ? (await api(`/students/${id}`)).data : { student_number: '', full_name: '', status: 'active', gender: 'Male', birthdate: '', address: '', contact_number: '', email: '' };
    openModal(`
        <div class="modal-header">
            <h3>${id ? 'Edit Student' : 'Add Student'}</h3>
            <button class="icon-button" data-action="close-modal" type="button">×</button>
        </div>
        <form class="stack" data-form="student" data-id="${id}">
            ${field('Student ID Number', 'student_number', student.student_number ?? '')}
            ${field('Full Name', 'full_name', student.full_name)}
            ${selectField('Status', 'status', ['active', 'enrolled', 'pending', 'inactive'], student.status ?? 'active')}
            ${selectField('Gender', 'gender', ['Male', 'Female', 'Other'], student.gender)}
            ${field('Birthdate', 'birthdate', formatInputDate(student.birthdate), 'date')}
            ${field('Address', 'address', student.address)}
            ${field('Contact Number', 'contact_number', student.contact_number)}
            ${field('Email', 'email', student.email, 'email')}
            <button class="primary-button" type="submit">${id ? 'Save Changes' : 'Create Student'}</button>
        </form>
    `);
}

async function openCourseModal(id) {
    const courses = (await api('/courses')).data;
    const course = courses.find((item) => String(item.id) === String(id)) ?? { course_name: '', description: '' };
    openModal(`
        <div class="modal-header">
            <h3>${id ? 'Edit Course' : 'Add Course'}</h3>
            <button class="icon-button" data-action="close-modal" type="button">×</button>
        </div>
        <form class="stack" data-form="course" data-id="${id}">
            ${field('Course Name', 'course_name', course.course_name)}
            <label class="field">
                <span>Description</span>
                <textarea name="description" rows="4">${escapeHtml(course.description ?? '')}</textarea>
            </label>
            <button class="primary-button" type="submit">${id ? 'Save Changes' : 'Create Course'}</button>
        </form>
    `);
}

async function openSubjectModal(id) {
    const subjects = state.references.subjects.length ? state.references.subjects : (await api('/subjects')).data;
    const courses = state.references.courses.length ? state.references.courses : (await api('/courses')).data;
    state.references.subjects = subjects;
    state.references.courses = courses;
    const subject = subjects.find((item) => String(item.id) === String(id)) ?? { subject_code: '', subject_name: '', units: 3, course_id: '' };
    openModal(`
        <div class="modal-header">
            <h3>${id ? 'Edit Subject' : 'Add Subject'}</h3>
            <button class="icon-button" data-action="close-modal" type="button">×</button>
        </div>
        <form class="stack" data-form="subject" data-id="${id}">
            ${field('Subject Code', 'subject_code', subject.subject_code ?? '')}
            ${field('Subject Name', 'subject_name', subject.subject_name ?? '')}
            ${field('Units', 'units', subject.units ?? 3, 'number')}
            ${selectField('Course', 'course_id', state.references.courses.map((item) => ({ value: item.id, label: item.course_name })), subject.course_id ?? '', true)}
            <button class="primary-button" type="submit">${id ? 'Save Changes' : 'Create Subject'}</button>
        </form>
    `);
}

async function openSectionModal(id) {
    const sections = state.references.sections.length ? state.references.sections : (await api('/sections')).data;
    const subjects = state.references.subjects.length ? state.references.subjects : (await api('/subjects')).data;
    state.references.sections = sections;
    state.references.subjects = subjects;
    const section = sections.find((item) => String(item.id) === String(id)) ?? {
        subject_id: '',
        section_code: '',
        capacity: 40,
        semester: 'First Semester',
        school_year: currentSchoolYear(),
        schedules: [],
    };
    const schedule = section.schedules?.[0] ?? { day: '', start_time: '', end_time: '', room: '' };
    openModal(`
        <div class="modal-header">
            <h3>${id ? 'Edit Section' : 'Create Section'}</h3>
            <button class="icon-button" data-action="close-modal" type="button">×</button>
        </div>
        <form class="stack" data-form="section" data-id="${id}" data-schedule-id="${schedule.id ?? ''}">
            ${selectField('Subject', 'subject_id', state.references.subjects.map((item) => ({ value: item.id, label: `${item.subject_code} • ${item.subject_name}` })), section.subject_id ?? '', true)}
            ${field('Section Code', 'section_code', section.section_code ?? '')}
            ${field('Capacity', 'capacity', section.capacity ?? 40, 'number')}
            ${field('Semester', 'semester', section.semester ?? 'First Semester')}
            ${field('School Year', 'school_year', section.school_year ?? currentSchoolYear())}
            ${selectField('Day', 'day', ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], schedule.day ?? '')}
            ${field('Start Time', 'start_time', formatTime(schedule.start_time), 'time')}
            ${field('End Time', 'end_time', formatTime(schedule.end_time), 'time')}
            ${field('Room', 'room', schedule.room ?? '')}
            <button class="primary-button" type="submit">${id ? 'Save Changes' : 'Create Section'}</button>
        </form>
    `);
}

async function openEnrollmentModal(id) {
    const enrollment = id ? (await api(`/enrollments/${id}`)).data : { student_id: '', course_id: '', status: 'pending', enrollment_date: new Date().toISOString().slice(0, 10), semester: 'First Semester', school_year: currentSchoolYear() };
    openModal(`
        <div class="modal-header">
            <h3>${id ? 'Edit Enrollment' : 'Create Enrollment'}</h3>
            <button class="icon-button" data-action="close-modal" type="button">×</button>
        </div>
        <form class="stack" data-form="enrollment" data-id="${id}">
            ${selectField('Student', 'student_id', state.references.students.map((item) => ({ value: item.id, label: `${item.student_number ?? 'N/A'} • ${item.full_name}` })), enrollment.student_id, true)}
            ${selectField('Course', 'course_id', state.references.courses.map((item) => ({ value: item.id, label: item.course_name })), enrollment.course_id, true)}
            ${selectField('Status', 'status', ['enrolled', 'pending', 'completed'], enrollment.status)}
            ${field('Enrollment Date', 'enrollment_date', formatInputDate(enrollment.enrollment_date), 'date')}
            ${field('Semester', 'semester', enrollment.semester ?? 'First Semester')}
            ${field('School Year', 'school_year', enrollment.school_year ?? currentSchoolYear())}
            <button class="primary-button" type="submit">${id ? 'Save Changes' : 'Create Enrollment'}</button>
        </form>
    `);
}

async function openAssignSubjectModal(id) {
    const subjects = state.references.subjects.length ? state.references.subjects : (await api('/subjects')).data;
    const sections = state.references.sections.length ? state.references.sections : (await api('/sections')).data;
    state.references.subjects = subjects;
    state.references.sections = sections;
    openModal(`
        <div class="modal-header">
            <h3>Assign Subject to Enrollment</h3>
            <button class="icon-button" data-action="close-modal" type="button">×</button>
        </div>
        <form class="stack" data-form="assign-subject" data-enrollment-id="${id}">
            ${selectField('Subject', 'subject_id', state.references.subjects.map((item) => ({ value: item.id, label: `${item.subject_code} • ${item.subject_name}` })), '', true)}
            ${selectField('Section', 'section_id', state.references.sections.map((item) => ({ value: item.id, label: `${item.section_code} • ${item.subject?.subject_code ?? ''}` })), '', true)}
            ${selectField('Status', 'status', ['active', 'dropped'], 'active')}
            <button class="primary-button" type="submit">Assign Subject</button>
        </form>
    `);
}

async function api(path, options = {}) {
    const headers = { Accept: 'application/json', 'Content-Type': 'application/json', ...(options.headers ?? {}) };
    if (state.accessToken) headers.Authorization = `Bearer ${state.accessToken}`;
    const response = await fetch(`/api${path}`, {
        method: options.method ?? 'GET',
        headers,
        credentials: 'same-origin',
        body: options.body ? JSON.stringify(options.body) : undefined,
    });
    const payload = await response.json().catch(() => ({}));

    if (response.status === 401 && path !== '/auth/refresh') {
        const refreshed = await refresh();
        if (refreshed) return api(path, options);
        throw new Error('Your session has expired. Please log in again.');
    }

    if (!response.ok) {
        const firstError = payload.errors ? Object.values(payload.errors)[0]?.[0] : null;
        throw new Error(firstError ?? payload.message ?? 'Request failed.');
    }

    return payload;
}

async function refresh() {
    const response = await fetch('/api/auth/refresh', {
        method: 'POST',
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    if (!response.ok) return false;
    const payload = await response.json();
    state.accessToken = payload.data.access_token;
    state.user = payload.data.user;
    sessionStorage.setItem('ems_access_token', state.accessToken);
    return true;
}

async function logout() {
    try {
        await api('/auth/logout', { method: 'POST' });
    } catch {
        // ignore cleanup errors
    }
    state.accessToken = '';
    state.user = null;
    sessionStorage.removeItem('ems_access_token');
    history.replaceState({}, '', '/login');
    renderLogin();
}

function openModal(content) {
    document.querySelector('#modal-content').innerHTML = content;
    document.querySelector('#modal-overlay').classList.remove('hidden');
}

function closeModal() {
    state.modalAction = null;
    const overlay = document.querySelector('#modal-overlay');
    if (overlay) overlay.classList.add('hidden');
}

function openConfirmModal(message, action) {
    state.modalAction = action;
    openModal(`
        <div class="modal-header">
            <h3>Confirm Action</h3>
            <button class="icon-button" data-action="close-modal" type="button">×</button>
        </div>
        <p class="modal-copy">${escapeHtml(message)}</p>
        <div class="modal-actions">
            <button class="secondary-button" data-action="close-modal" type="button">Cancel</button>
            <button class="danger-button" data-action="confirm-modal" type="button">Confirm</button>
        </div>
    `);
}

function toast(message) {
    const root = document.querySelector('#toast-root');
    if (!root) return;
    const item = document.createElement('div');
    item.className = 'toast';
    item.textContent = message;
    root.appendChild(item);
    setTimeout(() => {
        item.classList.add('leaving');
        setTimeout(() => item.remove(), 250);
    }, 2200);
}

function navLink(path, label, current) {
    return `<a href="${path}" data-link class="nav-link ${current === path ? 'active' : ''}">${label}</a>`;
}

function statCard(title, value, caption) {
    return `<article class="summary-card"><p>${title}</p><h3>${value}</h3><span>${caption}</span></article>`;
}

function studentRow(student) {
    return `
        <tr>
            <td>${escapeHtml(student.student_number ?? 'Auto')}</td>
            <td><strong>${escapeHtml(student.full_name)}</strong><div class="table-sub">${escapeHtml(student.email)}</div></td>
            <td><span class="status-pill status-${escapeHtml(student.status ?? 'active')}">${escapeHtml(student.status ?? 'active')}</span></td>
            <td>${escapeHtml(student.address ?? '')}</td>
            <td>${escapeHtml(student.contact_number)}</td>
            <td class="actions-cell">
                <button class="ghost-button" data-action="open-student" data-id="${student.id}" type="button">Edit</button>
                <button class="danger-button" data-action="delete-student" data-id="${student.id}" type="button">Delete</button>
            </td>
        </tr>
    `;
}

function subjectRow(subject) {
    return `
        <tr>
            <td>${escapeHtml(subject.subject_code ?? '')}</td>
            <td>${escapeHtml(subject.subject_name ?? '')}</td>
            <td>${escapeHtml(subject.course?.course_name ?? 'Unassigned')}</td>
            <td>${escapeHtml(subject.units ?? '')}</td>
            <td>${subject.sections?.length ?? 0}</td>
            <td class="actions-cell">
                <button class="ghost-button" data-action="open-subject" data-id="${subject.id}" type="button">Edit</button>
                <button class="danger-button" data-action="delete-subject" data-id="${subject.id}" type="button">Delete</button>
            </td>
        </tr>
    `;
}

function sectionRow(section) {
    const schedule = section.schedules?.[0];
    return `
        <tr>
            <td>${escapeHtml(section.section_code ?? '')}</td>
            <td>${escapeHtml(section.subject?.subject_name ?? '')}</td>
            <td>${schedule ? `${escapeHtml(schedule.day)} ${formatTime(schedule.start_time)} - ${formatTime(schedule.end_time)}` : 'No schedule'}</td>
            <td>${escapeHtml(schedule?.room ?? 'TBA')}</td>
            <td>${escapeHtml(section.capacity ?? '')}</td>
            <td class="actions-cell">
                <button class="ghost-button" data-action="open-section" data-id="${section.id}" type="button">Edit</button>
                <button class="danger-button" data-action="delete-section" data-id="${section.id}" type="button">Delete</button>
            </td>
        </tr>
    `;
}

function enrollmentRow(item) {
    return `
        <tr>
            <td>${escapeHtml(item.student?.full_name ?? '')}</td>
            <td>${escapeHtml(item.course?.course_name ?? '')}</td>
            <td><span class="status-pill status-${escapeHtml(item.status)}">${escapeHtml(item.status)}</span></td>
            <td>${formatDate(item.enrollment_date)}</td>
            <td>
                <div class="assignment-list">
                    ${(item.enrollment_subjects ?? []).map((subject) => `
                        <div class="assignment-chip">
                            <span>${escapeHtml(subject.subject?.subject_code ?? '')} • ${escapeHtml(subject.section?.section_code ?? '')}</span>
                            <button class="icon-button subtle-icon" data-action="remove-assigned-subject" data-enrollment-id="${item.id}" data-id="${subject.id}" type="button">×</button>
                        </div>
                    `).join('') || '<span class="table-sub">No subjects assigned</span>'}
                </div>
            </td>
            <td class="actions-cell">
                <button class="ghost-button" data-action="assign-subject" data-id="${item.id}" type="button">Assign Subject</button>
                <button class="ghost-button" data-action="open-enrollment" data-id="${item.id}" type="button">Edit</button>
                <button class="danger-button" data-action="delete-enrollment" data-id="${item.id}" type="button">Delete</button>
            </td>
        </tr>
    `;
}

function pagination(currentPage, lastPage) {
    if (lastPage <= 1) return '';
    return `
        <div class="pagination">
            ${Array.from({ length: lastPage }, (_, index) => index + 1).map((page) => `
                <button class="pagination-button ${page === currentPage ? 'active' : ''}" data-action="page" data-page="${page}" type="button">${page}</button>
            `).join('')}
        </div>
    `;
}

function field(label, name, value = '', type = 'text') {
    return `<label class="field"><span>${label}</span><input type="${type}" name="${name}" value="${escapeHtml(value ?? '')}" required /></label>`;
}

function selectField(label, name, options, selectedValue, objectOptions = false) {
    const list = objectOptions ? options : options.map((value) => ({ value, label: value }));
    return `
        <label class="field">
            <span>${label}</span>
            <select name="${name}" required>
                ${list.map((option) => `<option value="${escapeHtml(String(option.value))}" ${selected(String(selectedValue), String(option.value))}>${escapeHtml(option.label)}</option>`).join('')}
            </select>
        </label>
    `;
}

function loadingCard() {
    return `<section class="panel loading-panel"><div class="loader"></div><p>Loading module...</p></section>`;
}

function selected(a, b) {
    return a === b ? 'selected' : '';
}

function formatDate(value) {
    if (!value) return '—';
    return new Date(value).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
}

function formatInputDate(value) {
    if (!value) return '';
    return String(value).slice(0, 10);
}

function formatTime(value) {
    if (!value) return '';
    return String(value).slice(0, 5);
}

function currentSchoolYear() {
    const now = new Date();
    return `${now.getFullYear()}-${now.getFullYear() + 1}`;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
