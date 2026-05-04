<?php
require_once __DIR__ . "/../config/app.php";

$id = (int) ($_GET["id"] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT student_name, certificate_id, course, file_path, created_at FROM certificates WHERE id = ? LIMIT 1");
$certificate = null;

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $certificate = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
}

if (!$certificate) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Preview | DCVS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="mx-auto max-w-4xl px-6 py-10 lg:px-8">
        <a href="../index.php" class="inline-flex rounded-2xl bg-slate-950 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-800">Back to home</a>

        <?php if ($certificate): ?>
            <div class="mt-6 overflow-hidden rounded-[2rem] bg-white shadow-md shadow-slate-200">
                <div class="aspect-[16/9] bg-slate-100">
                    <img src="../<?= e($certificate["file_path"]) ?>" alt="Certificate preview" class="h-full w-full object-cover">
                </div>
                <div class="p-8">
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-600">Certificate record</p>
                    <h1 class="mt-3 text-3xl font-semibold tracking-tight"><?= e($certificate["student_name"]) ?></h1>
                    <div class="mt-6 grid gap-4 md:grid-cols-3">
                        <div class="rounded-3xl border border-slate-200 p-5">
                            <p class="text-sm text-slate-500">Certificate ID</p>
                            <p class="mt-2 font-medium text-slate-900"><?= e($certificate["certificate_id"]) ?></p>
                        </div>
                        <div class="rounded-3xl border border-slate-200 p-5">
                            <p class="text-sm text-slate-500">Course</p>
                            <p class="mt-2 font-medium text-slate-900"><?= e($certificate["course"]) ?></p>
                        </div>
                        <div class="rounded-3xl border border-slate-200 p-5">
                            <p class="text-sm text-slate-500">Created</p>
                            <p class="mt-2 font-medium text-slate-900"><?= e(date("M d, Y", strtotime($certificate["created_at"]))) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="mt-6 rounded-[2rem] bg-white p-10 shadow-md shadow-slate-200">
                <h1 class="text-2xl font-semibold text-slate-900">Certificate not found</h1>
                <p class="mt-3 text-sm text-slate-500">The certificate record you requested does not exist or the certificate table is unavailable.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
