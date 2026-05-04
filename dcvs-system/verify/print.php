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
    <title>Print Certificate | DCVS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #fff !important;
            }

            .print-card {
                box-shadow: none !important;
                border: 0 !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="mx-auto max-w-5xl px-6 py-10 lg:px-8">
        <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
            <a href="javascript:history.back()" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50">Back</a>
            <button type="button" onclick="window.print()" class="rounded-2xl bg-slate-950 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-800">Save as PDF / Print</button>
        </div>

        <?php if ($certificate): ?>
            <article class="print-card overflow-hidden rounded-[2rem] bg-white shadow-md shadow-slate-200">
                <div class="border-b border-slate-200 px-8 py-6">
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-600">Verified certificate</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight"><?= e($certificate["student_name"]) ?></h1>
                    <p class="mt-2 text-sm text-slate-500">Use your browser's Save as PDF option if you want a PDF copy.</p>
                </div>

                <div class="bg-slate-50 p-6">
                    <img src="../<?= e($certificate["file_path"]) ?>" alt="Certificate for <?= e($certificate["student_name"]) ?>" class="mx-auto max-h-[70vh] w-full rounded-[1.5rem] object-contain">
                </div>

                <div class="grid gap-4 px-8 py-6 md:grid-cols-3">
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
            </article>
        <?php else: ?>
            <div class="rounded-[2rem] bg-white p-10 shadow-md shadow-slate-200">
                <h1 class="text-2xl font-semibold text-slate-900">Certificate not found</h1>
                <p class="mt-3 text-sm text-slate-500">The certificate you want to print could not be found.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
