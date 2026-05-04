<?php
require_once __DIR__ . "/../config/app.php";
require_role(["admin"]);

$currentUser = app_current_user($conn);
$message = "";
$error = "";
$studentName = "";
$studentEmail = "";
$course = "";
$certificateId = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $studentName = trim($_POST["student_name"] ?? "");
    $studentEmail = trim($_POST["student_email"] ?? "");
    $course = trim($_POST["course"] ?? "");
    $certificateId = strtoupper(trim($_POST["certificate_id"] ?? ""));

    if ($studentName === "" || $studentEmail === "" || $course === "" || $certificateId === "") {
        $error = "Please complete all certificate fields.";
    } elseif (!filter_var($studentEmail, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid student email address.";
    } elseif (!isset($_FILES["certificate_image"]) || $_FILES["certificate_image"]["error"] !== UPLOAD_ERR_OK) {
        $error = "Please upload a certificate image.";
    } else {
        $extension = strtolower(pathinfo($_FILES["certificate_image"]["name"], PATHINFO_EXTENSION));
        $allowed = ["jpg", "jpeg", "png", "webp"];

        if (!in_array($extension, $allowed, true)) {
            $error = "Only JPG, PNG, or WEBP certificate images are allowed.";
        } else {
            $safeFileName = preg_replace("/[^a-zA-Z0-9_-]/", "", $certificateId) . "_" . time() . "." . $extension;
            $uploadPath = __DIR__ . "/../uploads/" . $safeFileName;
            $databasePath = "uploads/" . $safeFileName;

            if (move_uploaded_file($_FILES["certificate_image"]["tmp_name"], $uploadPath)) {
                $assignedUserId = null;
                $userLookup = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");

                if ($userLookup) {
                    mysqli_stmt_bind_param($userLookup, "s", $studentEmail);
                    mysqli_stmt_execute($userLookup);
                    $userResult = mysqli_stmt_get_result($userLookup);
                    $matchedUser = $userResult ? mysqli_fetch_assoc($userResult) : null;
                    $assignedUserId = $matchedUser ? (int) $matchedUser["id"] : null;
                    mysqli_stmt_close($userLookup);
                }

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO certificates (student_name, student_email, certificate_id, course, file_path, user_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                if (!$stmt) {
                    $error = "Certificate records could not be saved. Please confirm the database schema is installed.";
                    if (file_exists($uploadPath)) {
                        unlink($uploadPath);
                    }
                } else {
                    $userId = (int) $_SESSION["user_id"];
                    mysqli_stmt_bind_param($stmt, "sssssii", $studentName, $studentEmail, $certificateId, $course, $databasePath, $assignedUserId, $userId);

                    if (mysqli_stmt_execute($stmt)) {
                        $message = $assignedUserId
                            ? "Certificate uploaded and linked to the student's account."
                            : "Certificate uploaded successfully. The student can claim it later by logging in with {$studentEmail}.";
                        log_activity("Certificate {$certificateId} uploaded by user {$userId} for {$studentEmail}");
                        $studentName = "";
                        $studentEmail = "";
                        $course = "";
                        $certificateId = "";
                    } else {
                        $error = "Could not save certificate details. Make sure the certificate ID is unique.";
                        if (file_exists($uploadPath)) {
                            unlink($uploadPath);
                        }
                    }

                    mysqli_stmt_close($stmt);
                }
            } else {
                $error = "Certificate image could not be uploaded.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Certificate | DCVS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <aside class="w-full bg-slate-950 px-6 py-8 text-white lg:w-72">
            <p class="text-sm font-medium uppercase tracking-[0.25em] text-emerald-300">Admin workspace</p>
            <h1 class="mt-3 text-2xl font-semibold">DCVS</h1>
            <p class="mt-6 text-sm text-slate-300"><?= e($currentUser["name"] ?? "Administrator") ?></p>
            <nav class="mt-8 space-y-2 text-sm">
                <a href="dashboard.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Overview</a>
                <a href="upload.php" class="block rounded-2xl bg-white/10 px-4 py-3 font-medium text-white">Upload Certificate</a>
                <a href="certificates.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Manage Certificates</a>
                <a href="users.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Users</a>
                <a href="../user/profile.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Profile & Security</a>
                <a href="../auth/logout.php" class="mt-4 block rounded-2xl border border-white/15 px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Logout</a>
            </nav>
        </aside>

        <main class="flex-1 px-6 py-8 lg:px-10">
            <div class="max-w-3xl">
                <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-600">Certificate intake</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight">Upload a certificate record</h2>
                <p class="mt-3 text-sm text-slate-500">Create a certificate entry with a unique certificate ID and an image for preview in the verification portal.</p>
            </div>

            <div class="mt-8 max-w-3xl rounded-[2rem] bg-white p-8 shadow-md shadow-slate-200">
                <?php if ($message !== ""): ?>
                    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= e($message) ?></div>
                <?php endif; ?>
                <?php if ($error !== ""): ?>
                    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" class="space-y-5">
                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="student_name" class="mb-2 block text-sm font-medium text-slate-700">Student name</label>
                            <input id="student_name" type="text" name="student_name" value="<?= e($studentName) ?>" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                        </div>
                        <div>
                            <label for="student_email" class="mb-2 block text-sm font-medium text-slate-700">Student email</label>
                            <input id="student_email" type="email" name="student_email" value="<?= e($studentEmail) ?>" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" placeholder="student@example.com" required>
                        </div>
                    </div>
                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="certificate_id" class="mb-2 block text-sm font-medium text-slate-700">Certificate ID</label>
                            <input id="certificate_id" type="text" name="certificate_id" value="<?= e($certificateId) ?>" class="w-full rounded-2xl border border-slate-200 px-4 py-3 uppercase outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" placeholder="CERT-2026-001" required>
                        </div>
                        <div>
                            <label for="course" class="mb-2 block text-sm font-medium text-slate-700">Course / Program</label>
                            <input id="course" type="text" name="course" value="<?= e($course) ?>" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                        </div>
                    </div>
                    <div>
                        <label for="certificate_image" class="mb-2 block text-sm font-medium text-slate-700">Certificate image</label>
                        <input id="certificate_image" type="file" name="certificate_image" accept=".jpg,.jpeg,.png,.webp" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm outline-none transition file:mr-4 file:rounded-xl file:border-0 file:bg-slate-950 file:px-4 file:py-2 file:text-white hover:file:bg-slate-800" required>
                    </div>
                    <button type="submit" class="rounded-2xl bg-slate-950 px-6 py-3 font-medium text-white transition hover:bg-slate-800">Save certificate</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
