<?php
require_once __DIR__ . "/db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function require_role(array $roles, string $loginPath = "../auth/login.php"): void
{
    if (
        !isset($_SESSION["user_id"], $_SESSION["role"]) ||
        !in_array($_SESSION["role"], $roles, true)
    ) {
        header("Location: " . $loginPath);
        exit();
    }
}

function app_current_user(mysqli $conn): ?array
{
    if (!isset($_SESSION["user_id"])) {
        return null;
    }

    $stmt = mysqli_prepare($conn, "SELECT id, name, email, role, created_at FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["user_id"]);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result) ?: null;
    mysqli_stmt_close($stmt);

    return $user;
}

function redirect_to_dashboard(string $role): void
{
    $target = app_dashboard_path($role);
    header("Location: " . $target);
    exit();
}

function app_dashboard_path(string $role): string
{
    return $role === "admin" ? "../admin/dashboard.php" : "../user/dashboard.php";
}

function app_status_label(?string $status): string
{
    return $status === "Valid" ? "Valid" : "Not Found";
}

function app_count(mysqli $conn, string $query): int
{
    $result = mysqli_query($conn, $query);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);

    return (int) ($row["total"] ?? 0);
}

function app_table_exists(mysqli $conn, string $table): bool
{
    $safeTable = mysqli_real_escape_string($conn, $table);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '{$safeTable}'");

    return $result !== false && mysqli_num_rows($result) > 0;
}

function app_column_exists(mysqli $conn, string $table, string $column): bool
{
    $safeTable = mysqli_real_escape_string($conn, $table);
    $safeColumn = mysqli_real_escape_string($conn, $column);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'");

    return $result !== false && mysqli_num_rows($result) > 0;
}

function app_run_schema_migrations(mysqli $conn): void
{
    static $hasRun = false;

    if ($hasRun) {
        return;
    }

    $hasRun = true;

    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS email_notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            certificate_id INT DEFAULT NULL,
            recipient_email VARCHAR(120) NOT NULL,
            notification_type VARCHAR(50) NOT NULL DEFAULT 'login_certificate_access',
            status ENUM('sent', 'failed') NOT NULL,
            error_message VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )"
    );

    if (app_table_exists($conn, "certificates")) {
        if (!app_column_exists($conn, "certificates", "student_email")) {
            mysqli_query($conn, "ALTER TABLE certificates ADD COLUMN student_email VARCHAR(120) NOT NULL DEFAULT '' AFTER student_name");
        }

        if (!app_column_exists($conn, "certificates", "user_id")) {
            mysqli_query($conn, "ALTER TABLE certificates ADD COLUMN user_id INT DEFAULT NULL AFTER file_path");
        }
    }
}

function app_set_flash(string $key, string $message): void
{
    $_SESSION["flash_messages"][$key] = $message;
}

function app_get_flash(string $key): string
{
    $message = $_SESSION["flash_messages"][$key] ?? "";
    unset($_SESSION["flash_messages"][$key]);

    return $message;
}

function app_normalize_email(?string $email): string
{
    return strtolower(trim((string) $email));
}

function app_link_certificates_to_user(mysqli $conn, int $userId, string $email): void
{
    $normalizedEmail = app_normalize_email($email);

    if ($userId <= 0 || $normalizedEmail === "" || !app_column_exists($conn, "certificates", "student_email")) {
        return;
    }

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE certificates
         SET user_id = ?
         WHERE (user_id IS NULL OR user_id = 0)
         AND LOWER(student_email) = ?"
    );

    if (!$stmt) {
        return;
    }

    mysqli_stmt_bind_param($stmt, "is", $userId, $normalizedEmail);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function app_get_user_certificates(mysqli $conn, int $userId, string $email): array
{
    $normalizedEmail = app_normalize_email($email);
    app_link_certificates_to_user($conn, $userId, $normalizedEmail);

    if ($userId <= 0 || $normalizedEmail === "") {
        return [];
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, student_name, student_email, certificate_id, course, file_path, created_at
         FROM certificates
         WHERE user_id = ? OR LOWER(student_email) = ?
         ORDER BY created_at DESC, id DESC"
    );

    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, "is", $userId, $normalizedEmail);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $certificates = [];

    while ($result && $row = mysqli_fetch_assoc($result)) {
        $certificates[] = $row;
    }

    mysqli_stmt_close($stmt);

    return $certificates;
}

function app_log_email_notification(
    mysqli $conn,
    int $userId,
    int $certificateId,
    string $recipientEmail,
    string $status,
    ?string $errorMessage = null
): void {
    if (!app_table_exists($conn, "email_notifications")) {
        return;
    }

    $type = "login_certificate_access";
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO email_notifications (user_id, certificate_id, recipient_email, notification_type, status, error_message)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    if (!$stmt) {
        return;
    }

    mysqli_stmt_bind_param($stmt, "iissss", $userId, $certificateId, $recipientEmail, $type, $status, $errorMessage);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function app_send_certificate_access_email(mysqli $conn, array $user): array
{
    $userId = (int) ($user["id"] ?? 0);
    $recipientEmail = trim((string) ($user["email"] ?? ""));
    $recipientName = trim((string) ($user["name"] ?? "Student"));

    if ($userId <= 0 || $recipientEmail === "") {
        return [
            "attempted" => false,
            "sent" => false,
            "certificates" => [],
            "message" => "",
        ];
    }

    $certificates = app_get_user_certificates($conn, $userId, $recipientEmail);

    if (!$certificates || !app_table_exists($conn, "email_notifications")) {
        return [
            "attempted" => false,
            "sent" => false,
            "certificates" => $certificates,
            "message" => "",
        ];
    }

    $pendingCertificates = [];

    foreach ($certificates as $certificate) {
        $certificateId = (int) ($certificate["id"] ?? 0);
        $check = mysqli_prepare(
            $conn,
            "SELECT id
             FROM email_notifications
             WHERE user_id = ?
             AND certificate_id = ?
             AND notification_type = 'login_certificate_access'
             AND status = 'sent'
             LIMIT 1"
        );

        if (!$check) {
            $pendingCertificates[] = $certificate;
            continue;
        }

        mysqli_stmt_bind_param($check, "ii", $userId, $certificateId);
        mysqli_stmt_execute($check);
        $result = mysqli_stmt_get_result($check);
        $alreadySent = $result && mysqli_fetch_assoc($result);
        mysqli_stmt_close($check);

        if (!$alreadySent) {
            $pendingCertificates[] = $certificate;
        }
    }

    if (!$pendingCertificates) {
        return [
            "attempted" => false,
            "sent" => false,
            "certificates" => $certificates,
            "message" => "",
        ];
    }

    $subject = "Your certificate access IDs";
    $lines = [
        "Hello {$recipientName},",
        "",
        "Your certificate record is available in the DCVS system.",
        "Use the certificate ID below to verify your record:",
        "",
    ];

    foreach ($pendingCertificates as $certificate) {
        $lines[] = "- {$certificate["certificate_id"]} ({$certificate["course"]})";
    }

    $lines[] = "";
    $lines[] = "Verification link: http://localhost/dcvs-system/verify/index.php";
    $lines[] = "If you did not expect this message, please contact the administrator.";

    $body = implode("\r\n", $lines);
    $headers = [
        "MIME-Version: 1.0",
        "Content-Type: text/plain; charset=UTF-8",
        "From: no-reply@dcvs.local",
    ];

    $sent = @mail($recipientEmail, $subject, $body, implode("\r\n", $headers));
    $status = $sent ? "sent" : "failed";
    $errorMessage = $sent ? null : "PHP mail() could not deliver the message.";

    foreach ($pendingCertificates as $certificate) {
        app_log_email_notification(
            $conn,
            $userId,
            (int) $certificate["id"],
            $recipientEmail,
            $status,
            $errorMessage
        );
    }

    if ($sent) {
        log_activity("Certificate ID email sent to {$recipientEmail}");

        return [
            "attempted" => true,
            "sent" => true,
            "certificates" => $certificates,
            "message" => "Your certificate ID has been sent to {$recipientEmail}.",
        ];
    }

    log_activity("Certificate ID email failed for {$recipientEmail}");

    return [
        "attempted" => true,
        "sent" => false,
        "certificates" => $certificates,
        "message" => "We found your certificate, but automatic email delivery is not configured on this server yet.",
    ];
}

function log_activity(string $message): void
{
    $line = "[" . date("Y-m-d H:i:s") . "] " . $message . PHP_EOL;
    file_put_contents(__DIR__ . "/../logs/activity.log", $line, FILE_APPEND);
}

function ensure_default_admin(mysqli $conn): void
{
    static $initialized = false;

    if ($initialized) {
        return;
    }

    $initialized = true;
    $email = "admin@dcvs.com";
    $name = "System Administrator";
    $passwordHash = password_hash("admin123", PASSWORD_DEFAULT);
    $role = "admin";

    $select = mysqli_prepare($conn, "SELECT id, role FROM users WHERE email = ? LIMIT 1");

    if (!$select) {
        return;
    }

    mysqli_stmt_bind_param($select, "s", $email);
    mysqli_stmt_execute($select);
    $result = mysqli_stmt_get_result($select);
    $existingUser = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($select);

    if ($existingUser) {
        $userId = (int) $existingUser["id"];

        if (($existingUser["role"] ?? "") === "admin") {
            $update = mysqli_prepare($conn, "UPDATE users SET name = ? WHERE id = ?");

            if ($update) {
                mysqli_stmt_bind_param($update, "si", $name, $userId);
                mysqli_stmt_execute($update);
                mysqli_stmt_close($update);
            }

            return;
        }

        $update = mysqli_prepare($conn, "UPDATE users SET name = ?, password = ?, role = ? WHERE id = ?");

        if ($update) {
            mysqli_stmt_bind_param($update, "sssi", $name, $passwordHash, $role, $userId);
            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
        }

        return;
    }

    $insert = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");

    if (!$insert) {
        return;
    }

    mysqli_stmt_bind_param($insert, "ssss", $name, $email, $passwordHash, $role);
    mysqli_stmt_execute($insert);
    mysqli_stmt_close($insert);
}

// Default admin auto-creation disabled for security
// ensure_default_admin($conn);

app_run_schema_migrations($conn);
?>
