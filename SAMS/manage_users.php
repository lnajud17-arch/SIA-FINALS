<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'superadmin') {
    header('Location: login.php');
    exit;
}
include 'db_connection.php';
// DO NOT close $conn here — the API and page need DB access later.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Manage Users - Superadmin - SAMS-PE</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css">
    <style>
        /* small local styles to ensure scroll and modal layout even if styles.css doesn't have them */
        .scroll-wrapper { overflow:auto; max-height:420px; border-radius:6px; border:1px solid #e6e9ee; padding:6px; background:#fff; }
        #editModal { display:none; position:fixed; left:0; top:0; width:100%; height:100%; align-items:center; justify-content:center; z-index:2000; background:rgba(0,0,0,0.35); }
        #editModal .modal-inner { width:520px; max-width:94%; background:#fff; padding:16px; border-radius:8px; }
        .form-grid { display:flex; gap:0.5rem; flex-wrap:wrap; }
        .form-col { flex:1 1 48%; min-width:160px; }
        .input-group label { display:block; margin-bottom:6px; font-size:13px; }
        .input-group input, .input-group select { width:100%; padding:8px; border:1px solid #e1e6ef; border-radius:6px; }
        .modal-actions { display:flex; gap:8px; justify-content:flex-end; margin-top:10px; }
        /* role-specific sections - hidden by default */
        .role-section { display:none; }

        /* inline action buttons */
        .row-actions { display:flex; gap:8px; }
        .btn-delete { background:#dc3545; color:#fff; border:1px solid rgba(0,0,0,0.05); padding:6px 8px; border-radius:6px; cursor:pointer; }
        .btn-delete:hover { opacity:0.95; }

        /* ticket table quick styles */
        .tickets-card .data-table th, .tickets-card .data-table td { font-size: 0.9rem; }
        .ticket-actions { display:flex; gap:0.5rem; align-items:center; }
        .btn-small { padding: 6px 8px; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="page-container">
        <?php include 'sidebar.php'; ?>
        <div class="main-content">
            <header class="main-header">
                <button id="menu-toggle" class="menu-toggle">&#9776;</button>
                <div class="header-text">
                    <h1>Manage Users</h1>
                    <p>Create and manage student, teacher, and admin accounts.</p>
                </div>
            </header>

            <div class="card">
                <h2 class="card-title">Students</h2>
                <div class="scroll-wrapper">
                    <table class="data-table" id="students-table">
                        <thead><tr><th>ID</th><th>Student ID</th><th>Name</th><th>Email</th><th>Section</th><th>Dept</th><th>Year</th><th>Actions</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div class="card" style="margin-top:1rem;">
                <h2 class="card-title">Teachers</h2>
                <div class="scroll-wrapper">
                    <table class="data-table" id="teachers-table">
                        <thead><tr><th>ID</th><th>Teacher ID</th><th>Name</th><th>Email</th><th>Dept</th><th>Role</th><th>Actions</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div class="card" style="margin-top:1rem;">
                <h2 class="card-title">Admins</h2>
                <div class="scroll-wrapper">
                    <table class="data-table" id="admins-table">
                        <thead><tr><th>Account ID</th><th>Username</th><th>Role</th><th>Name/Email</th><th>Dept</th><th>Actions</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- Password Reset Tickets -->
            <div class="card tickets-card" style="margin-top:1rem;">
                <h2 class="card-title">Password Reset Requests</h2>
                <p style="color:var(--text-secondary); margin-top:0.25rem;">Pending requests submitted via "Forgot Password". Click "Open" to view the requester and jump to the edit form.</p>
                <div style="overflow:auto; margin-top:0.75rem;">
                    <table class="data-table" id="tickets-table">
                        <thead><tr><th>Requested At</th><th>Email</th><th>Linked User</th><th>Expires</th><th>Actions</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

        </div>

        <div class="overlay"></div>
    </div>

    <!-- edit modal -->
    <div id="editModal" aria-hidden="true">
        <div class="modal-inner">
            <h3 id="editModalTitle" style="margin-top:0;margin-bottom:8px;">Edit user</h3>
            <form id="editForm" style="max-width:520px;margin:0 auto;background:#fff;padding:0;">
                <input type="hidden" name="role" id="edit_role">
                <input type="hidden" name="id" id="edit_id">

                <div class="input-group">
                    <label>Username (ID)</label>
                    <input type="text" name="new_username" id="edit_new_username" class="form-input" required>
                    <div id="username-error" class="error-message" style="display:none;"></div>
                </div>

                <div class="input-group">
                    <label>New Password (leave blank to keep current)</label>
                    <input type="password" name="new_password" id="edit_new_password" class="form-input">
                </div>

                <!-- Common fields (shown for teacher/student/admin where applicable) -->
                <div class="form-grid">
                    <div class="input-group form-col">
                        <label>First Name</label>
                        <input type="text" name="first_name" id="edit_first_name">
                    </div>
                    <div class="input-group form-col">
                        <label>Last Name</label>
                        <input type="text" name="last_name" id="edit_last_name">
                    </div>
                    <div class="input-group form-col">
                        <label>Gender</label>
                        <select name="gender" id="edit_gender">
                            <option value="">--</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="input-group form-col">
                        <label>Email</label>
                        <input type="email" name="email" id="edit_email">
                    </div>
                </div>

                <!-- Student-only fields -->
                <div class="role-section student-only" id="student_section" style="margin-top:8px;">
                    <div class="form-grid">
                        <div class="input-group form-col">
                            <label>Year Level</label>
                            <select name="year_level" id="edit_year_level" class="form-input"></select>
                        </div>
                        <div class="input-group form-col">
                            <label>Section</label>
                            <select name="section" id="edit_section" class="form-input"></select>
                        </div>
                        <div class="input-group form-col">
                            <label>College</label>
                            <select name="department" id="edit_department_student" class="form-input"></select>
                        </div>
                    </div>
                    <p class="muted" style="margin-top:6px;font-size:13px;">Student-specific fields (Year level, Section, College).</p>
                </div>

                <!-- Teacher-only fields -->
                <div class="role-section teacher-only" id="teacher_section" style="margin-top:8px;">
                    <div class="form-grid">
                        <div class="input-group form-col">
                            <label>College</label>
                            <select name="department" id="edit_department_teacher" class="form-input"></select>
                        </div>
                    </div>
                    <p class="muted" style="margin-top:6px;font-size:13px;">Teacher-specific fields (College).</p>
                </div>

                <!-- Admin-only fields -->
                <div class="role-section admin-only" id="admin_section" style="margin-top:8px;">
                    <div class="form-grid">
                        <div class="input-group form-col">
                            <label>College (if linked teacher profile)</label>
                            <select name="department" id="edit_department_admin" class="form-input"></select>
                        </div>
                    </div>
                    <p class="muted" style="margin-top:6px;font-size:13px;">Admin accounts may be linked to a teacher profile — edit linked details here if present.</p>
                </div>

                <div class="modal-actions">
                    <button type="button" id="cancelEdit" class="btn btn-secondary">Cancel</button>
                    <button type="submit" id="saveEditBtn" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // small escaping helper
        function esc(s) {
            if (s === null || s === undefined) return '';
            return String(s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        let usernameValidCache = {}; // cache by role+id+username => boolean
        let meta = { colleges: [], sections: [], year_levels: [] };

        async function loadMeta() {
            try {
                const res = await fetch('get_meta.php');
                const json = await res.json();
                if (json.success) meta = json;
            } catch (err) {
                console.error('Failed to load meta', err);
            }
        }

        async function loadUsers(){
            const res = await fetch('manage_users_api.php?action=list');
            const data = await res.json();
            if (!data) return;
            const stBody = document.querySelector('#students-table tbody');
            const tBody = document.querySelector('#teachers-table tbody');
            const aBody = document.querySelector('#admins-table tbody');
            stBody.innerHTML = '';
            tBody.innerHTML = '';
            aBody.innerHTML = '';

            (data.students || []).forEach(s => {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td>${esc(s.id)}</td>
                    <td>${esc(s.student_id)}</td>
                    <td>${esc(s.last_name)}, ${esc(s.first_name)}</td>
                    <td>${esc(s.email)}</td>
                    <td>${esc(s.section || '')}</td>
                    <td>${esc(s.department || '')}</td>
                    <td>${esc(s.year_level || '')}</td>
                    <td class="row-actions">
                        <button class="btn btn-secondary" onclick="openEdit('student', ${s.id})">Edit</button>
                        <button class="btn-delete" onclick="confirmDelete('student', ${s.id}, '${esc(s.student_id)}')">Delete</button>
                    </td>`;
                stBody.appendChild(tr);
            });

            (data.teachers || []).forEach(t => {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td>${esc(t.id)}</td>
                    <td>${esc(t.teacher_id)}</td>
                    <td>${esc(t.last_name)}, ${esc(t.first_name)}</td>
                    <td>${esc(t.email)}</td>
                    <td>${esc(t.department || '')}</td>
                    <td>${esc(t.role || 'teacher')}</td>
                    <td class="row-actions">
                        <button class="btn btn-secondary" onclick="openEdit('teacher', ${t.id})">Edit</button>
                        <button class="btn-delete" onclick="confirmDelete('teacher', ${t.id}, '${esc(t.teacher_id)}')">Delete</button>
                    </td>`;
                tBody.appendChild(tr);
            });

            (data.admins || []).forEach(a => {
                const display = (a.first_name && a.last_name) ? `${esc(a.last_name)}, ${esc(a.first_name)}` : esc(a.teacher_email || '');
                const tr = document.createElement('tr');
                tr.innerHTML = `<td>${esc(a.account_id)}</td>
                    <td>${esc(a.username)}</td>
                    <td>${esc(a.role)}</td>
                    <td>${display}</td>
                    <td>${esc(a.department || '')}</td>
                    <td class="row-actions">
                        <button class="btn btn-secondary" onclick="openEdit('admin', ${a.account_id})">Edit</button>
                        <button class="btn-delete" onclick="confirmDelete('admin', ${a.account_id}, '${esc(a.username)}')">Delete</button>
                    </td>`;
                aBody.appendChild(tr);
            });
        }

        // Load password reset tickets
        async function loadResetTickets() {
            const res = await fetch('manage_users_api.php?action=list_reset_tickets');
            const json = await res.json();
            const tbody = document.querySelector('#tickets-table tbody');
            tbody.innerHTML = '';
            if (!json.success || !Array.isArray(json.tickets) || json.tickets.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:1.25rem; color:var(--text-secondary)">No pending reset requests.</td></tr>`;
                return;
            }
            json.tickets.forEach(t => {
                const ownerLabel = t.owner ? `${t.owner.role} — ${esc(t.owner.username)} (${esc(t.owner.first_name || '')} ${esc(t.owner.last_name || '')})` : '<span style="color:var(--text-secondary)">No linked user</span>';
                const tr = document.createElement('tr');
                tr.innerHTML = `<td>${esc(t.created_at)}</td>
                                <td>${esc(t.email)}</td>
                                <td>${ownerLabel}</td>
                                <td>${esc(t.expires_at)}</td>
                                <td>
                                    <div class="ticket-actions">
                                        <button class="btn btn-secondary btn-small" onclick="openTicket('${encodeURIComponent(t.email)}')">Open</button>
                                        <button class="btn btn-secondary btn-small" onclick="clearTicket(${t.id})">Clear</button>
                                    </div>
                                </td>`;
                tbody.appendChild(tr);
            });
        }

        // Open ticket: if linked user exists, open edit modal for that user; otherwise open a small dialog showing email and allow manual edit
        async function openTicket(encodedEmail) {
            const email = decodeURIComponent(encodedEmail);
            try {
                const res = await fetch('manage_users_api.php?action=get_user_by_email&email=' + encodeURIComponent(email));
                const json = await res.json();
                if (json.success && json.user) {
                    const u = json.user;
                    if (u.role === 'student') openEdit('student', u.id);
                    else if (u.role === 'teacher') openEdit('teacher', u.id);
                    else if (u.role === 'admin') openEdit('admin', u.id);
                    setTimeout(() => {
                        document.getElementById('edit_email').value = u.email || email;
                    }, 200);
                } else {
                    const result = await Swal.fire({
                        title: 'Unlinked Request',
                        html: `No linked user found for <strong>${esc(email)}</strong>.<br><br>You can copy the email to look up the user manually or clear the ticket.`,
                        showCancelButton: true,
                        showDenyButton: true,
                        confirmButtonText: 'Copy Email',
                        denyButtonText: 'Clear Ticket'
                    });
                    if (result.isConfirmed) {
                        await navigator.clipboard.writeText(email);
                        Swal.fire('Copied', 'Email copied to clipboard', 'success');
                    } else if (result.isDenied) {
                        await clearTicket(null, email);
                        await loadResetTickets();
                    }
                }
            } catch (err) {
                console.error(err);
                Swal.fire('Error', 'Could not resolve ticket details.', 'error');
            }
        }

        async function clearTicket(id = null, email = '') {
            const body = new FormData();
            if (id) body.append('id', String(id));
            if (!id && email) body.append('email', email);
            body.append('action', 'clear_reset_ticket');
            try {
                const res = await fetch('manage_users_api.php', { method: 'POST', body });
                const json = await res.json();
                if (json.success) {
                    Swal.fire('Cleared', 'Ticket removed', 'success');
                    await loadResetTickets();
                } else {
                    Swal.fire('Error', json.message || 'Failed to clear ticket', 'error');
                }
            } catch (err) {
                Swal.fire('Error', 'Request failed', 'error');
            }
        }

        // Show/hide role-specific fields in the modal
        function showRoleSections(role) {
            document.querySelectorAll('.role-section').forEach(el => el.style.display = 'none');
            if (role === 'student') document.getElementById('student_section').style.display = 'block';
            else if (role === 'teacher') document.getElementById('teacher_section').style.display = 'block';
            else if (role === 'admin') document.getElementById('admin_section').style.display = 'block';
        }

        async function openEdit(role, id){
            document.getElementById('edit_role').value = role;
            document.getElementById('edit_id').value = id;
            document.getElementById('editModalTitle').textContent = 'Edit ' + (role === 'student' ? 'Student' : (role === 'teacher' ? 'Teacher' : 'Admin'));
            showRoleSections(role);

            const usernameInput = document.getElementById('edit_new_username');
            usernameInput.removeAttribute('maxlength');
            usernameInput.removeAttribute('pattern');
            usernameInput.onblur = null;
            usernameInput.oninput = null;
            if (role === 'student' || role === 'teacher') {
                usernameInput.setAttribute('maxlength', '12');
                usernameInput.setAttribute('pattern', '[0-9]{12}');
                usernameInput.addEventListener('input', function () {
                    this.value = this.value.replace(/\D/g, '').slice(0,12);
                });
            }

            try {
                const res = await fetch(`manage_users_api.php?action=get_user&role=${encodeURIComponent(role)}&id=${encodeURIComponent(id)}`);
                const json = await res.json();
                if (!json || !json.success) {
                    Swal.fire('Error', json?.message || 'Failed to load user details', 'error');
                    return;
                }
                const u = json.user;

                document.getElementById('edit_new_username').value = u.username || '';
                document.getElementById('edit_new_password').value = '';
                document.getElementById('edit_first_name').value = u.first_name || '';
                document.getElementById('edit_last_name').value = u.last_name || '';
                document.getElementById('edit_gender').value = u.gender || '';
                document.getElementById('edit_email').value = u.email || '';

                // fetch meta if not loaded
                if (!meta.colleges.length) await loadMeta();

                const studDept = document.getElementById('edit_department_student');
                const teachDept = document.getElementById('edit_department_teacher');
                const adminDept = document.getElementById('edit_department_admin');
                const yearSel = document.getElementById('edit_year_level');
                const sectionSel = document.getElementById('edit_section');

                function fillCollege(sel, val) {
                    sel.innerHTML = '<option value="">Select College</option>';
                    for (const c of meta.colleges) {
                        const opt = document.createElement('option');
                        opt.value = c.name;
                        opt.textContent = c.name;
                        if (c.name === (val || '')) opt.selected = true;
                        sel.appendChild(opt);
                    }
                }
                fillCollege(studDept, u.department || '');
                fillCollege(teachDept, u.department || '');
                fillCollege(adminDept, u.department || '');

                yearSel.innerHTML = '<option value="">Select Year Level</option>';
                for (const y of meta.year_levels) {
                    const opt = document.createElement('option');
                    opt.value = y;
                    opt.textContent = y;
                    if (y === (u.year_level || '')) opt.selected = true;
                    yearSel.appendChild(opt);
                }
                populateSectionSelectForModal(sectionSel, u.department || '', u.year_level || '', u.section || '');

                yearSel.onchange = () => populateSectionSelectForModal(sectionSel, studDept.value, yearSel.value, '');
                studDept.onchange = () => populateSectionSelectForModal(sectionSel, studDept.value, yearSel.value, '');

                usernameInput.onblur = checkUsernameUnique;
                usernameInput.oninput = function() { document.getElementById('username-error').style.display = 'none'; };

                const modal = document.getElementById('editModal');
                modal.style.display = 'flex';
                modal.setAttribute('aria-hidden','false');
            } catch (err) {
                Swal.fire('Error', 'Failed to load user info', 'error');
            }
        }

        function populateSectionSelectForModal(selectElem, collegeName, yearLevel, selectedSection) {
            const matching = meta.sections.filter(s => {
                const college = meta.colleges.find(c => String(c.id) === String(s.college_id));
                const matchCollege = !collegeName || (college && college.name === collegeName);
                const matchYear = !yearLevel || s.year_level === yearLevel;
                return matchCollege && matchYear;
            });
            selectElem.innerHTML = '<option value="">Select Section</option>';
            for (const s of matching) {
                const opt = document.createElement('option');
                opt.value = s.name;
                opt.textContent = s.name;
                if (s.name === selectedSection) opt.selected = true;
                selectElem.appendChild(opt);
            }
        }

        async function checkUsernameUnique() {
            const role = document.getElementById('edit_role').value;
            const id = document.getElementById('edit_id').value;
            const username = document.getElementById('edit_new_username').value.trim();
            const errDiv = document.getElementById('username-error');
            errDiv.style.display = 'none';
            if (!username) return true;

            if ((role === 'student' || role === 'teacher') && !/^\d{12}$/.test(username)) {
                errDiv.textContent = 'ID must be exactly 12 digits.';
                errDiv.style.display = 'block';
                return false;
            }

            const cacheKey = `${role}_${id}_${username}`;
            if (usernameValidCache[cacheKey] !== undefined) {
                if (!usernameValidCache[cacheKey]) {
                    errDiv.textContent = 'This ID/username is already taken.';
                    errDiv.style.display = 'block';
                    return false;
                }
                return true;
            }

            try {
                const resp = await fetch('manage_users_api.php?action=check_username&username=' + encodeURIComponent(username));
                const json = await resp.json();
                if (!json.exists) {
                    usernameValidCache[cacheKey] = true;
                    return true;
                }
                const ownerRole = json.owner_role;
                const ownerId = String(json.owner_id);
                let allowed = false;
                if (role === 'student' && ownerRole === 'student' && ownerId === String(id)) allowed = true;
                if (role === 'teacher' && ownerRole === 'teacher' && ownerId === String(id)) allowed = true;
                if (role === 'admin' && ownerRole === 'account' && ownerId === String(id)) allowed = true;
                if (!allowed) {
                    usernameValidCache[cacheKey] = false;
                    errDiv.textContent = 'This ID/username is already taken by another user.';
                    errDiv.style.display = 'block';
                    return false;
                }
                usernameValidCache[cacheKey] = true;
                return true;
            } catch (err) {
                console.error('username uniqueness check failed', err);
                return true;
            }
        }

        document.getElementById('cancelEdit').addEventListener('click', () => {
            const modal = document.getElementById('editModal');
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden','true');
        });

        // Submit handler
        document.getElementById('editForm').addEventListener('submit', async function(e){
            e.preventDefault();
            const role = document.getElementById('edit_role').value;
            const id = document.getElementById('edit_id').value;
            const usernameInput = document.getElementById('edit_new_username');
            const username = usernameInput.value.trim();
            const saveBtn = document.getElementById('saveEditBtn');

            const ok = await checkUsernameUnique();
            if (!ok) {
                await Swal.fire('Invalid', 'Please fix the username/ID before saving.', 'error');
                return;
            }

            // prepare department hidden field (remove stale)
            const oldDeptInput = this.querySelector('input[name="department"]');
            if (oldDeptInput) oldDeptInput.remove();

            let deptVal = '';
            if (role === 'student') {
                deptVal = document.getElementById('edit_department_student').value || '';
            } else if (role === 'teacher') {
                deptVal = document.getElementById('edit_department_teacher').value || '';
            } else if (role === 'admin') {
                deptVal = document.getElementById('edit_department_admin').value || '';
            }
            const deptHidden = document.createElement('input');
            deptHidden.type = 'hidden';
            deptHidden.name = 'department';
            deptHidden.value = deptVal;
            this.appendChild(deptHidden);

            // ensure year_level and section fields exist
            let y = this.querySelector('input[name="year_level"]');
            if (!y) { y = document.createElement('input'); y.type = 'hidden'; y.name = 'year_level'; this.appendChild(y); }
            y.value = document.getElementById('edit_year_level').value || '';

            let s = this.querySelector('input[name="section"]');
            if (!s) { s = document.createElement('input'); s.type = 'hidden'; s.name = 'section'; this.appendChild(s); }
            s.value = document.getElementById('edit_section').value || '';

            const form = new FormData(this);
            form.append('action','update_user');
            saveBtn.textContent = 'Saving...'; saveBtn.disabled = true;
            try {
                const res = await fetch('manage_users_api.php', { method:'POST', body: form });
                const data = await res.json();
                if (data.success) {
                    Swal.fire('Saved', data.message, 'success');
                    document.getElementById('editModal').style.display = 'none';
                    await loadUsers();
                    await loadResetTickets(); // refresh tickets in case we cleared tokens
                } else {
                    throw new Error(data.message || 'Failed to save');
                }
            } catch(err) {
                Swal.fire('Error', err.message, 'error');
            } finally {
                saveBtn.textContent = 'Save'; saveBtn.disabled = false;
            }
        });

        // Delete flow with confirmation
        async function confirmDelete(role, id, username) {
            const me = <?= json_encode($_SESSION['username']) ?>;
            if (role === 'admin' && username === me) {
                Swal.fire('Not allowed', 'You cannot delete your own admin account while logged in.', 'warning');
                return;
            }
            const result = await Swal.fire({
                title: 'Delete user?',
                html: `Are you sure you want to permanently delete <strong>${esc(username)}</strong>? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Delete',
                confirmButtonColor: '#d33'
            });
            if (!result.isConfirmed) return;

            const form = new FormData();
            form.append('action', 'delete_user');
            form.append('role', role);
            form.append('id', String(id));

            try {
                const res = await fetch('manage_users_api.php', { method: 'POST', body: form });
                const json = await res.json();
                if (json.success) {
                    Swal.fire('Deleted', json.message || 'User removed', 'success');
                    await loadUsers();
                    await loadResetTickets();
                } else {
                    Swal.fire('Error', json.message || 'Delete failed', 'error');
                }
            } catch (err) {
                Swal.fire('Error', 'Delete request failed', 'error');
            }
        }

        document.addEventListener('DOMContentLoaded', async () => {
            await loadMeta();
            loadUsers();
            loadResetTickets();
        });

        const menuToggle = document.getElementById('menu-toggle'), sidebar = document.querySelector('.sidebar'), overlay = document.querySelector('.overlay');
        if(menuToggle) { menuToggle.addEventListener('click', () => { sidebar.classList.add('show'); overlay.classList.add('show'); }); if(overlay) overlay.addEventListener('click', () => { sidebar.classList.remove('show'); overlay.classList.remove('show'); }); }
    </script>
</body>
</html>