<?php
header('Content-Type: application/json; charset=utf-8');
include 'db_connection.php';

$email = trim($_POST['email'] ?? '');
$action = trim(strtolower($_POST['action'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $action === '') {
    echo json_encode(['success' => false, 'message' => 'A valid email and action are required.']);
    exit;
}

try {
    if ($action === 'request_ticket') {
        $stmt_check = $conn->prepare("SELECT id FROM password_resets WHERE email = ? AND expires_at > NOW() LIMIT 1");
        if ($stmt_check === false) {
            error_log("send_reset_link.php prepare() failed (check): " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Server error.']);
            exit;
        }
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $existing = $stmt_check->get_result()->fetch_assoc();
        $stmt_check->close();

        if ($existing) {
            echo json_encode(['success' => true, 'message' => 'A password reset request is already pending. Please wait for an administrator to process it.']);
            exit;
        }

        $stmt_user = $conn->prepare("
            SELECT email FROM (
                SELECT email FROM students WHERE email = ?
                UNION
                SELECT email FROM teachers WHERE email = ?
                UNION
                SELECT t.email FROM accounts a LEFT JOIN teachers t ON a.username = t.teacher_id WHERE a.role IN ('admin','superadmin') AND t.email = ?
            ) AS combined LIMIT 1
        ");
        if ($stmt_user === false) {
            error_log("send_reset_link.php prepare() failed (user check): " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Server error.']);
            exit;
        }
        $stmt_user->bind_param("sss", $email, $email, $email);
        $stmt_user->execute();
        $user_exists = $stmt_user->get_result()->fetch_assoc();
        $stmt_user->close();

        if (!$user_exists) {
            echo json_encode(['success' => false, 'message' => 'No account was found with that email address.']);
            exit;
        }

        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
        $stmt_insert = $conn->prepare("INSERT INTO password_resets (email, token, expires_at, created_at) VALUES (?, ?, ?, NOW())");
        if ($stmt_insert === false) {
            error_log("send_reset_link.php prepare() failed (insert): " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Server error.']);
            exit;
        }
        $stmt_insert->bind_param("sss", $email, $token, $expires_at);
        if ($stmt_insert->execute()) {
            $stmt_insert->close();
            echo json_encode(['success' => true, 'message' => 'Your password reset request has been submitted. An administrator will review and process it shortly.']);
        } else {
            error_log("send_reset_link.php insert error: " . $stmt_insert->error);
            $stmt_insert->close();
            echo json_encode(['success' => false, 'message' => 'Failed to create request. Please try again later.']);
        }
        exit;
    }

    if (!in_array($action, ['send_password', 'send_qr'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        exit;
    }

    if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
        error_log("send_reset_link.php: composer autoload not found, cannot send emails.");
        echo json_encode(['success' => false, 'message' => 'Email sending is not configured on the server. Contact an administrator.']);
        exit;
    }
    require __DIR__ . '/vendor/autoload.php';

    // Lookup user
    $stmt = $conn->prepare("SELECT student_id AS username, first_name, last_name, section, department FROM students WHERE email = ? UNION SELECT teacher_id AS username, first_name, last_name, '' AS section, '' AS department FROM teachers WHERE email = ? LIMIT 1");
    if ($stmt === false) {
        error_log("send_reset_link.php prepare() failed (lookup): " . $conn->error);
        echo json_encode(['success' => false, 'message' => 'Server error.']);
        exit;
    }
    $stmt->bind_param("ss", $email, $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'No account was found with that email address.']);
        exit;
    }

    // Use fully-qualified class names to avoid 'use' placement issues
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.example.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your_email@example.com';
        $mail->Password = 'your_email_password';
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('no-reply@samspe.com', 'SAMS-PE System');
        $mail->addAddress($email, ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        $mail->isHTML(true);

        if ($action === 'send_password') {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("sss", $email, $token, $expires);
            $stmt->execute();
            $stmt->close();

            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
            $mail->Subject = 'SAMS-PE Password Reset Request';
            $mail->Body = "Hello {$user['first_name']},<br><br>Click the link below to reset your password. This link is valid for one hour.<br><br><a href='{$reset_link}'>Reset My Password</a>";
            $mail->send();
            echo json_encode(['success' => true, 'message' => 'A password reset link has been sent.']);
            exit;
        }

        if ($action === 'send_qr' && !empty($user['section'])) {
            $qr_data = json_encode(['student_id' => $user['username'], 'name' => "{$user['first_name']} {$user['last_name']}", 'section' => $user['section'], 'department' => $user['department']]);
            $mail->Subject = 'Your SAMS-PE Attendance QR Code';
            $mail->Body = "Hello {$user['first_name']},<br><br>Your attendance QR code is attached to this email.";
            $qr_image_url = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($qr_data);
            $mail->addStringAttachment(file_get_contents($qr_image_url), 'SAMS-PE_QR_Code.png');
            $mail->send();
            echo json_encode(['success' => true, 'message' => 'Your QR code has been sent.']);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action for this user type.']);
        exit;

    } catch (\PHPMailer\PHPMailer\Exception $e) {
        error_log("send_reset_link.php PHPMailer exception: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => "Email could not be sent. Please contact an administrator."]);
        exit;
    }

} catch (Exception $e) {
    error_log("send_reset_link.php exception: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error.']);
    exit;
}
?>