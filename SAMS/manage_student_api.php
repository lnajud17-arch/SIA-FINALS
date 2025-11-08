<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db_connection.php';

// basic auth: teacher/admin/superadmin or student? listing/editing controlled by role
if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    $conn->close();
    exit;
}

$action = $_REQUEST['action'] ?? '';

try {
    switch ($action) {
        case 'list_students':
            echo json_encode(list_students($conn));
            break;
        case 'update_student':
            echo json_encode(update_student($conn));
            break;
        case 'delete_student':
            echo json_encode(delete_student($conn));
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    error_log("manage_student_api.php fatal: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}

$conn->close();
exit;

function columnExists($conn, $table, $column) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    if (!$stmt) return false;
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (isset($row['c']) && intval($row['c']) > 0);
}

/* Helper to resolve numeric college id to name if needed */
function resolveCollegeName($conn, $value) {
    if ($value === null || $value === '') return $value;
    if (is_numeric($value)) {
        $id = intval($value);
        $stmt = $conn->prepare("SELECT name FROM colleges WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $r = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($r && isset($r['name'])) return $r['name'];
        }
    }
    return $value;
}

function list_students($conn) {
    // determine dept column name
    $dept_col = columnExists($conn, 'students', 'college') ? 'college' : 'department';
    $sql = "SELECT id, student_id, first_name, last_name, gender, email, {$dept_col} AS department, year_level, section FROM students ORDER BY last_name, first_name";
    $res = $conn->query($sql);
    if ($res === false) {
        error_log("manage_student_api.php list_students SQL error: " . $conn->error);
        return ['success' => false, 'message' => 'Failed to fetch students'];
    }
    $students = $res->fetch_all(MYSQLI_ASSOC);
    // Resolve numeric department values to college names if applicable
    foreach ($students as &$s) {
        $s['department'] = resolveCollegeName($conn, $s['department']);
    }
    unset($s);
    return ['success' => true, 'students' => $students];
}

function update_student($conn) {
    // only allow teacher/admin/superadmin to update
    if (!in_array($_SESSION['role'], ['teacher', 'admin', 'superadmin'])) {
        return ['success' => false, 'message' => 'Unauthorized'];
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id <= 0) return ['success' => false, 'message' => 'Invalid id'];

    $student_id = trim($_POST['student_id'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $year_level = trim($_POST['year_level'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $password = $_POST['password'] ?? '';
    $gender = trim($_POST['gender'] ?? '');

    if ($student_id === '' || $first_name === '' || $last_name === '') {
        return ['success' => false, 'message' => 'Missing required fields'];
    }

    $dept_col = columnExists($conn, 'students', 'college') ? 'college' : 'department';

    try {
        $conn->begin_transaction();

        // Update students table using dynamic column name
        $sql = "UPDATE students SET student_id = ?, first_name = ?, last_name = ?, gender = ?, email = ?, {$dept_col} = ?, year_level = ?, section = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            $err = $conn->error;
            $conn->rollback();
            error_log("manage_student_api.php prepare error: " . $err);
            return ['success' => false, 'message' => 'Server error: failed to prepare statement'];
        }

        // bind_param types: 8 strings then 1 integer => "ssssssssi"
        $stmt->bind_param("ssssssssi", $student_id, $first_name, $last_name, $gender, $email, $department, $year_level, $section, $id);

        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            $conn->rollback();
            error_log("manage_student_api.php execute error: " . $err);
            return ['success' => false, 'message' => 'Failed updating student: ' . $err];
        }
        $stmt->close();

        // If password provided, upsert into accounts
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO accounts (username, password, role) VALUES (?, ?, 'student') ON DUPLICATE KEY UPDATE password = VALUES(password), role = VALUES(role)");
            if ($stmt === false) { $err = $conn->error; $conn->rollback(); error_log("manage_student_api.php prepare upsert error: " . $err); return ['success' => false, 'message' => 'Server error']; }
            $stmt->bind_param("ss", $student_id, $hashed);
            if (!$stmt->execute()) { $err = $stmt->error; $stmt->close(); $conn->rollback(); error_log("manage_student_api.php upsert execute error: " . $err); return ['success' => false, 'message' => 'Failed to update account: ' . $err]; }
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

        $conn->commit();

        // Return updated student, resolving department if numeric
        $stmt = $conn->prepare("SELECT id, student_id, first_name, last_name, gender, email, {$dept_col} AS department, year_level, section FROM students WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $updated = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($updated) {
            $updated['department'] = resolveCollegeName($conn, $updated['department']);
        }

        return ['success' => true, 'message' => 'Student updated.', 'student' => $updated];
    } catch (Exception $e) {
        $conn->rollback();
        error_log("manage_student_api.php update_student error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Server error'];
    }
}

function delete_student($conn) {
    if (!in_array($_SESSION['role'], ['teacher', 'admin', 'superadmin'])) {
        return ['success' => false, 'message' => 'Unauthorized'];
    }
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id <= 0) return ['success' => false, 'message' => 'Invalid id'];

    try {
        $stmt = $conn->prepare("SELECT student_id FROM students WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$r) return ['success' => false, 'message' => 'Student not found'];

        $username = $r['student_id'];

        $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM accounts WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->close();

        return ['success' => true, 'message' => 'Student deleted'];
    } catch (Exception $e) {
        error_log("manage_student_api.php delete_student error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Server error'];
    }
}
?>