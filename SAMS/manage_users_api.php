<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db_connection.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    $conn->close();
    exit;
}

$action = $_REQUEST['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            echo json_encode(listUsers($conn));
            break;
        case 'get_user':
            echo json_encode(getUser($conn));
            break;
        case 'get_user_by_email':
            echo json_encode(getUserByEmail($conn));
            break;
        case 'check_username':
            echo json_encode(checkUsername($conn));
            break;
        case 'update_user':
            updateUser($conn);
            break;
        case 'delete_user':
            deleteUser($conn);
            break;
        case 'list_reset_tickets':
            echo json_encode(listResetTickets($conn));
            break;
        case 'clear_reset_ticket':
            echo json_encode(clearResetTicket($conn));
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
            break;
    }
} catch (Throwable $e) {
    error_log("manage_users_api.php fatal: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error.']);
}

$conn->close();
exit;

/* Helper: check whether a column exists in a table */
function columnExists($conn, $table, $column) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    if (!$stmt) return false;
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (isset($row['c']) && intval($row['c']) > 0);
}

/* Helper: resolve numeric college id to college name if necessary */
function resolveCollegeName($conn, $value) {
    if ($value === null || $value === '') return $value;
    // If the value is numeric (integer-like), try to resolve it to colleges.name
    if (is_numeric($value)) {
        $id = intval($value);
        $stmt = $conn->prepare("SELECT name FROM colleges WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $r = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($r && isset($r['name']) && $r['name'] !== '') {
                return $r['name'];
            }
        }
    }
    // Not numeric or no match — return as-is
    return $value;
}

/* -------- Users listing & helper functions -------- */

function listUsers($conn) {
    // choose correct column name for department/college for students and teachers
    $stu_col = columnExists($conn, 'students', 'college') ? 'college' : 'department';
    $teach_col = columnExists($conn, 'teachers', 'college') ? 'college' : 'department';

    $students = [];
    $teachers = [];
    $admins = [];

    $sqlS = "SELECT id, student_id, first_name, last_name, email, {$stu_col} AS department, year_level, section FROM students ORDER BY last_name, first_name";
    $res = $conn->query($sqlS);
    if ($res) {
        $students = $res->fetch_all(MYSQLI_ASSOC);
        // resolve numeric college ids to names for students
        foreach ($students as &$s) {
            $s['department'] = resolveCollegeName($conn, $s['department']);
        }
        unset($s);
    }

    $sqlT = "SELECT id, teacher_id, first_name, last_name, email, {$teach_col} AS department FROM teachers ORDER BY last_name, first_name";
    $res2 = $conn->query($sqlT);
    if ($res2) {
        $teachers = $res2->fetch_all(MYSQLI_ASSOC);
        // resolve numeric college ids to names for teachers
        foreach ($teachers as &$t) {
            $t['department'] = resolveCollegeName($conn, $t['department']);
        }
        unset($t);
    }

    // Admins: join accounts to teachers (teacher profile may be linked)
    $sqlAdmins = "SELECT a.id as account_id, a.username, a.role, t.first_name, t.last_name, t.email AS teacher_email, ";
    $sqlAdmins .= "t." . ($teach_col === 'college' ? 'college' : 'department') . " AS department ";
    $sqlAdmins .= "FROM accounts a LEFT JOIN teachers t ON a.username = t.teacher_id WHERE a.role IN ('admin','superadmin') ORDER BY a.username";
    $res3 = $conn->query($sqlAdmins);
    if ($res3) {
        $admins = $res3->fetch_all(MYSQLI_ASSOC);
        foreach ($admins as &$a) {
            $a['department'] = resolveCollegeName($conn, $a['department']);
        }
        unset($a);
    }

    return ['students' => $students, 'teachers' => $teachers, 'admins' => $admins];
}

function getUser($conn) {
    $role = $_GET['role'] ?? '';
    $id = intval($_GET['id'] ?? 0);
    if (!$role || $id <= 0) {
        return ['success'=>false, 'message'=>'Missing or invalid parameters'];
    }

    $stu_col = columnExists($conn, 'students', 'college') ? 'college' : 'department';
    $teach_col = columnExists($conn, 'teachers', 'college') ? 'college' : 'department';

    if ($role === 'student') {
        $stmt = $conn->prepare("SELECT id, student_id AS username, first_name, last_name, gender, email, {$stu_col} AS department, year_level, section FROM students WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$user) return ['success'=>false, 'message'=>'Student not found'];
        $user['department'] = resolveCollegeName($conn, $user['department']);
        $user['role'] = 'student';
        return ['success'=>true, 'user'=>$user];
    } elseif ($role === 'teacher') {
        $stmt = $conn->prepare("SELECT id, teacher_id AS username, first_name, last_name, gender, email, {$teach_col} AS department FROM teachers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$user) return ['success'=>false, 'message'=>'Teacher not found'];
        $user['department'] = resolveCollegeName($conn, $user['department']);
        $user['role'] = 'teacher';
        $user['year_level'] = null;
        $user['section'] = null;
        return ['success'=>true, 'user'=>$user];
    } elseif ($role === 'admin') {
        $stmt = $conn->prepare("SELECT id, username, role FROM accounts WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $acc = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$acc) return ['success'=>false, 'message'=>'Admin account not found'];

        $stmt = $conn->prepare("SELECT first_name, last_name, gender, email, " . ($teach_col === 'college' ? 'college' : 'department') . " AS department FROM teachers WHERE teacher_id = ? LIMIT 1");
        $stmt->bind_param("s", $acc['username']);
        $stmt->execute();
        $t = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $user = [
            'id' => $acc['id'],
            'username' => $acc['username'],
            'role' => $acc['role'],
            'first_name' => $t['first_name'] ?? '',
            'last_name' => $t['last_name'] ?? '',
            'gender' => $t['gender'] ?? '',
            'email' => $t['email'] ?? '',
            'department' => resolveCollegeName($conn, $t['department'] ?? '')
        ];
        $user['year_level'] = null;
        $user['section'] = null;
        return ['success'=>true, 'user'=>$user];
    } else {
        return ['success'=>false, 'message'=>'Unsupported role'];
    }
}

/**
 * getUserByEmail
 */
function getUserByEmail($conn) {
    $email = trim($_GET['email'] ?? '');
    if ($email === '') return ['success'=>false, 'message'=>'Email required'];

    // Check students
    $stmt = $conn->prepare("SELECT id, student_id AS username, first_name, last_name, 'student' AS role, email, " . (columnExists($conn, 'students', 'college') ? 'college' : 'department') . " AS department FROM students WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($r) {
        $r['department'] = resolveCollegeName($conn, $r['department']);
        return ['success'=>true, 'user'=>$r];
    }

    // Check teachers
    $stmt = $conn->prepare("SELECT id, teacher_id AS username, first_name, last_name, 'teacher' AS role, email, " . (columnExists($conn, 'teachers', 'college') ? 'college' : 'department') . " AS department FROM teachers WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($r) {
        $r['department'] = resolveCollegeName($conn, $r['department']);
        return ['success'=>true, 'user'=>$r];
    }

    // Check admin accounts by joining teachers
    $stmt = $conn->prepare("SELECT a.id AS id, a.username AS username, t.first_name, t.last_name, a.role AS role, t.email, " . (columnExists($conn, 'teachers', 'college') ? 't.college' : 't.department') . " AS department FROM accounts a LEFT JOIN teachers t ON a.username = t.teacher_id WHERE a.role IN ('admin','superadmin') AND t.email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($r) {
        $r['department'] = resolveCollegeName($conn, $r['department'] ?? '');
        $r['role'] = $r['role'] ?? 'admin';
        return ['success'=>true, 'user'=>$r];
    }

    return ['success'=>false, 'message'=>'No user found for that email'];
}

/**
 * checkUsername
 */
function checkUsername($conn) {
    $username = trim($_GET['username'] ?? '');
    if ($username === '') return ['exists'=>false];

    $stmt = $conn->prepare("SELECT id FROM students WHERE student_id = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($r) {
        return ['exists'=>true, 'owner_role'=>'student', 'owner_id'=>$r['id']];
    }

    $stmt = $conn->prepare("SELECT id FROM teachers WHERE teacher_id = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($r) {
        return ['exists'=>true, 'owner_role'=>'teacher', 'owner_id'=>$r['id']];
    }

    $stmt = $conn->prepare("SELECT id, role FROM accounts WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($r) {
        return ['exists'=>true, 'owner_role'=>'account', 'owner_id'=>$r['id'], 'account_role'=>$r['role']];
    }

    return ['exists'=>false];
}

/* updateUser and deleteUser */
function updateUser($conn) {
    $role = $_POST['role'] ?? '';
    $id = intval($_POST['id'] ?? 0);
    $new_username = trim($_POST['new_username'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $first_name = isset($_POST['first_name']) ? trim((string)$_POST['first_name']) : null;
    $last_name  = isset($_POST['last_name'])  ? trim((string)$_POST['last_name']) : null;
    $gender     = isset($_POST['gender'])     ? trim((string)$_POST['gender']) : null;
    $email      = isset($_POST['email'])      ? trim((string)$_POST['email']) : null;

    // Detect whether client included the fields at all
    $department_post = array_key_exists('department', $_POST) ? trim((string)$_POST['department']) : null;
    $year_level_post  = array_key_exists('year_level', $_POST) ? trim((string)$_POST['year_level']) : null;
    $section_post     = array_key_exists('section', $_POST) ? trim((string)$_POST['section']) : null;

    if ($role === '') {
        echo json_encode(['success' => false, 'message' => 'Missing role.']);
        return;
    }

    // validation for student/teacher IDs: must be exactly 12 digits
    if (in_array($role, ['student', 'teacher'])) {
        if (!preg_match('/^[0-9]{12}$/', $new_username)) {
            echo json_encode(['success' => false, 'message' => 'ID must be exactly 12 digits for students and teachers.']);
            return;
        }
    }

    if ($role === 'student' && strlen($new_username) > 12) {
        echo json_encode(['success' => false, 'message' => 'Student ID must not exceed 12 characters.']);
        return;
    }

    $stu_col = columnExists($conn, 'students', 'college') ? 'college' : 'department';
    $teach_col = columnExists($conn, 'teachers', 'college') ? 'college' : 'department';

    try {
        $conn->begin_transaction();

        if ($role === 'student') {
            $student_id = $id;
            if ($student_id <= 0) throw new Exception('Invalid student id.');

            $stmt = $conn->prepare("SELECT student_id, {$stu_col} AS department, year_level, section FROM students WHERE id = ?");
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            $orig = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$orig) throw new Exception('Student not found.');

            $original_username = $orig['student_id'];

            // Decide which department/year/section to use:
            $department = ($department_post === null) ? $orig['department'] : $department_post;
            $year_level = ($year_level_post === null) ? $orig['year_level'] : $year_level_post;
            $section = ($section_post === null) ? $orig['section'] : $section_post;

            // Uniqueness checks:
            if ($new_username !== $original_username) {
                $stmt = $conn->prepare("SELECT id FROM students WHERE student_id = ? AND id <> ? LIMIT 1");
                $stmt->bind_param("si", $new_username, $student_id);
                $stmt->execute();
                $r = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($r) throw new Exception('The chosen Student ID is already used by another student.');

                $stmt = $conn->prepare("SELECT id FROM accounts WHERE username = ? LIMIT 1");
                $stmt->bind_param("s", $new_username);
                $stmt->execute();
                $r = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($r) throw new Exception('The chosen Student ID already exists as an account username.');
            }

            // Update students table (use dynamic column name)
            $sql = "UPDATE students SET student_id = ?, first_name = ?, last_name = ?, gender = ?, email = ?, {$stu_col} = ?, year_level = ?, section = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                $err = $conn->error;
                $conn->rollback();
                error_log("manage_users_api.php prepare error: " . $err);
                return ['success' => false, 'message' => 'Server error: failed to prepare statement'];
            }
            // 8 strings then 1 integer => "ssssssssi"
            $stmt->bind_param("ssssssssi", $new_username, $first_name, $last_name, $gender, $email, $department, $year_level, $section, $id);

            if (!$stmt->execute()) {
                $err = $stmt->error;
                $stmt->close();
                $conn->rollback();
                error_log("manage_users_api.php execute error: " . $err);
                return ['success' => false, 'message' => 'Failed updating student: ' . $err];
            }
            $stmt->close();

            // If username changed update accounts table username
            if ($original_username !== $new_username) {
                $stmt = $conn->prepare("UPDATE accounts SET username = ? WHERE username = ?");
                $stmt->bind_param("ss", $new_username, $original_username);
                $stmt->execute();
                $stmt->close();
            }

            // Update password if provided
            if (!empty($new_password)) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO accounts (username, password, role) VALUES (?, ?, 'student') ON DUPLICATE KEY UPDATE password = VALUES(password), role = VALUES(role)");
                if ($stmt === false) { $err = $conn->error; $conn->rollback(); error_log("manage_users_api.php prepare upsert error: " . $err); return ['success' => false, 'message' => 'Server error']; }
                $stmt->bind_param("ss", $new_username, $hashed);
                if (!$stmt->execute()) { $err = $stmt->error; $stmt->close(); $conn->rollback(); error_log("manage_users_api.php upsert execute error: " . $err); return ['success' => false, 'message' => 'Failed to update account: ' . $err]; }
                $stmt->close();

                if (!empty($email)) {
                    $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                    if ($stmt) {
                        $stmt->bind_param("s", $email);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }

            // return updated student so client can verify; ensure department is resolved
            $stmt = $conn->prepare("SELECT id, student_id, first_name, last_name, gender, email, {$stu_col} AS department, year_level, section FROM students WHERE id = ?");
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            $updated = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($updated) {
                $updated['department'] = resolveCollegeName($conn, $updated['department']);
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Student updated.', 'student' => $updated]);
            return;
        }

        // TEACHER branch (unchanged behavior, but resolve department when returning)
        if ($role === 'teacher') {
            $teacher_id = $id;
            if ($teacher_id <= 0) throw new Exception('Invalid teacher id.');

            $stmt = $conn->prepare("SELECT teacher_id, {$teach_col} AS department FROM teachers WHERE id = ?");
            $stmt->bind_param("i", $teacher_id);
            $stmt->execute();
            $orig = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$orig) throw new Exception('Teacher not found.');

            $original_username = $orig['teacher_id'];
            $department = ($department_post === null) ? $orig['department'] : $department_post;

            if ($new_username !== $original_username) {
                $stmt = $conn->prepare("SELECT id FROM teachers WHERE teacher_id = ? AND id <> ? LIMIT 1");
                $stmt->bind_param("si", $new_username, $teacher_id);
                $stmt->execute();
                $r = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($r) throw new Exception('The chosen Teacher ID already exists for another teacher.');

                $stmt = $conn->prepare("SELECT id FROM accounts WHERE username = ? LIMIT 1");
                $stmt->bind_param("s", $new_username);
                $stmt->execute();
                $r = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($r) throw new Exception('The chosen Teacher ID already exists as an account username.');
            }

            $sql = "UPDATE teachers SET teacher_id = ?, first_name = ?, last_name = ?, gender = ?, email = ?, {$teach_col} = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) { $err = $conn->error; throw new Exception("Failed preparing update teachers statement: {$err}"); }
            $stmt->bind_param("ssssssi", $new_username, $first_name, $last_name, $gender, $email, $department, $teacher_id);
            $stmt->execute();
            if ($stmt->errno) { $err = $stmt->error; $stmt->close(); throw new Exception("Failed updating teacher: {$err}"); }
            $stmt->close();

            if ($original_username !== $new_username) {
                $stmt = $conn->prepare("UPDATE accounts SET username = ? WHERE username = ?");
                $stmt->bind_param("ss", $new_username, $original_username);
                $stmt->execute();
                $stmt->close();
            }

            if (!empty($new_password)) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO accounts (username, password, role) VALUES (?, ?, 'teacher') ON DUPLICATE KEY UPDATE password = VALUES(password), role = VALUES(role)");
                if ($stmt === false) { $err = $conn->error; throw new Exception("Failed preparing account upsert: {$err}"); }
                $stmt->bind_param("ss", $new_username, $hashed);
                $stmt->execute();
                if ($stmt->errno) { $err = $stmt->error; $stmt->close(); throw new Exception("Failed updating account password: {$err}"); }
                $stmt->close();

                if (!empty($email)) {
                    $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $stmt = $conn->prepare("SELECT id, teacher_id, first_name, last_name, gender, email, {$teach_col} AS department FROM teachers WHERE id = ?");
            $stmt->bind_param("i", $teacher_id);
            $stmt->execute();
            $updated = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($updated) {
                $updated['department'] = resolveCollegeName($conn, $updated['department']);
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Teacher updated.', 'teacher' => $updated]);
            return;
        }

        // ADMIN branch (unchanged except returning resolved department)
        if ($role === 'admin') {
            $account_id = $id;
            if ($account_id <= 0) throw new Exception('Invalid account id.');

            $stmt = $conn->prepare("SELECT username FROM accounts WHERE id = ?");
            $stmt->bind_param("i", $account_id);
            $stmt->execute();
            $orig = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$orig) throw new Exception('Admin account not found.');

            $original_username = $orig['username'];

            if ($original_username !== $new_username) {
                $stmt = $conn->prepare("SELECT id FROM accounts WHERE username = ? LIMIT 1");
                $stmt->bind_param("s", $new_username);
                $stmt->execute();
                $r = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($r) throw new Exception('The chosen username already exists.');
            }

            if ($original_username !== $new_username) {
                $stmt = $conn->prepare("UPDATE accounts SET username = ? WHERE id = ?");
                $stmt->bind_param("si", $new_username, $account_id);
                $stmt->execute();
                if ($stmt->errno) { $err = $stmt->error; $stmt->close(); throw new Exception("Failed updating account username: {$err}"); }
                $stmt->close();

                $stmt = $conn->prepare("UPDATE teachers SET teacher_id = ? WHERE teacher_id = ?");
                $stmt->bind_param("ss", $new_username, $original_username);
                $stmt->execute();
                $stmt->close();
            }

            // department handling for linked teacher profile
            $stmt = $conn->prepare("SELECT id, " . ($teach_col === 'college' ? 'college' : 'department') . " AS department FROM teachers WHERE teacher_id = ? LIMIT 1");
            $stmt->bind_param("s", $new_username);
            $stmt->execute();
            $trow = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($department_post === null) {
                $department_to_use = $trow['department'] ?? '';
            } else {
                $department_to_use = $department_post;
            }

            $stmt = $conn->prepare("INSERT INTO teachers (teacher_id, first_name, last_name, gender, email, " . ($teach_col === 'college' ? 'college' : 'department') . ") VALUES (?, ?, ?, ?, ?, ?)
                                    ON DUPLICATE KEY UPDATE first_name = VALUES(first_name), last_name = VALUES(last_name), gender = VALUES(gender), email = VALUES(email), " . ($teach_col === 'college' ? 'college' : 'department') . " = VALUES(" . ($teach_col === 'college' ? 'college' : 'department') . ")");
            $stmt->bind_param("ssssss", $new_username, $first_name, $last_name, $gender, $email, $department_to_use);
            $stmt->execute();
            if ($stmt->errno) { $err = $stmt->error; $stmt->close(); throw new Exception("Failed inserting/updating linked teacher profile: {$err}"); }
            $stmt->close();

            if (!empty($new_password)) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE accounts SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hashed, $account_id);
                $stmt->execute();
                $stmt->close();

                if (!empty($email)) {
                    $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Admin updated.']);
            return;
        }

        throw new Exception('Unsupported role.');
    } catch (Exception $e) {
        $conn->rollback();
        if ($conn->errno == 1062) {
            echo json_encode(['success' => false, 'message' => 'The chosen username already exists.']);
        } else {
            error_log("manage_users_api.php error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage() ?: 'Failed to update user.']);
        }
    }
}

function deleteUser($conn) {
    $role = $_POST['role'] ?? '';
    $id = intval($_POST['id'] ?? 0);

    if ($role === '' || $id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Missing parameters.']);
        return;
    }

    $current = $_SESSION['username'] ?? '';
    if ($role === 'admin') {
        $stmt = $conn->prepare("SELECT username FROM accounts WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row && $row['username'] === $current) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete the currently logged in admin account.']);
            return;
        }
    }

    try {
        $conn->begin_transaction();

        if ($role === 'student') {
            $stmt = $conn->prepare("SELECT student_id FROM students WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $r = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$r) throw new Exception('Student not found.');

            $username = $r['student_id'];

            $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("DELETE FROM accounts WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->close();
        } elseif ($role === 'teacher') {
            $stmt = $conn->prepare("SELECT teacher_id FROM teachers WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $r = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$r) throw new Exception('Teacher not found.');

            $username = $r['teacher_id'];

            $stmt = $conn->prepare("DELETE FROM teachers WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("DELETE FROM accounts WHERE username = ? AND role = 'teacher'");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->close();
        } elseif ($role === 'admin') {
            $stmt = $conn->prepare("SELECT username FROM accounts WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $r = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$r) throw new Exception('Account not found.');

            $username = $r['username'];

            $stmt = $conn->prepare("DELETE FROM accounts WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("DELETE FROM teachers WHERE teacher_id = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->close();
        } else {
            throw new Exception('Unsupported role.');
        }

        $res = $conn->query("SHOW TABLES LIKE 'admin_actions'");
        if ($res && $res->num_rows > 0) {
            $action_text = "Superadmin {$_SESSION['username']} deleted $role id={$id}, username={$username}";
            $stmt = $conn->prepare("INSERT INTO admin_actions (admin_username, action, details) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $_SESSION['username'], $action_text, $action_text);
            $stmt->execute();
            $stmt->close();
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'User deleted.']);
    } catch (Exception $e) {
        $conn->rollback();
        error_log("manage_users_api.php deleteUser error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to delete user.']);
    }
}

/* -------- Password reset tickets functions (unchanged) -------- */

function listResetTickets($conn) {
    $out = [];
    $sql = "SELECT id, email, token, expires_at, created_at FROM password_resets WHERE expires_at > NOW() ORDER BY created_at DESC";
    $res = $conn->query($sql);
    if (!$res) return ['success' => true, 'tickets' => []];

    while ($row = $res->fetch_assoc()) {
        $email = $row['email'];
        $owner = null;

        // try students
        $stmt = $conn->prepare("SELECT id, student_id AS username, first_name, last_name FROM students WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $s = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($s) {
            $owner = ['role' => 'student', 'id' => $s['id'], 'username' => $s['username'], 'first_name' => $s['first_name'], 'last_name' => $s['last_name']];
        } else {
            // try teachers
            $stmt = $conn->prepare("SELECT id, teacher_id AS username, first_name, last_name FROM teachers WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $t = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($t) {
                $owner = ['role' => 'teacher', 'id' => $t['id'], 'username' => $t['username'], 'first_name' => $t['first_name'], 'last_name' => $t['last_name']];
            } else {
                // try admin-linked teachers (accounts)
                $stmt = $conn->prepare("SELECT a.id AS account_id, a.username, t.first_name, t.last_name FROM accounts a LEFT JOIN teachers t ON a.username = t.teacher_id WHERE a.role IN ('admin','superadmin') AND t.email = ? LIMIT 1");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $a = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($a) {
                    $owner = ['role' => 'admin', 'id' => $a['account_id'], 'username' => $a['username'], 'first_name' => $a['first_name'] ?? '', 'last_name' => $a['last_name'] ?? ''];
                }
            }
        }

        $out[] = [
            'id' => (int)$row['id'],
            'email' => $email,
            'token' => $row['token'],
            'expires_at' => $row['expires_at'],
            'created_at' => $row['created_at'],
            'owner' => $owner
        ];
    }

    return ['success' => true, 'tickets' => $out];
}

function clearResetTicket($conn) {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';

    if ($id <= 0 && $email === '') return ['success' => false, 'message' => 'id or email required'];

    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM password_resets WHERE id = ?");
        $stmt->bind_param("i", $id);
    } else {
        $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $stmt->bind_param("s", $email);
    }
    if (!$stmt) return ['success' => false, 'message' => 'Failed to prepare delete'];
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    return ['success' => true, 'deleted' => $affected];
}
?>