<?php
require_once __DIR__ . "/../config/app.php";

$query = trim($_GET["query"] ?? $_POST["certificate_id"] ?? "");
$results = [];
$status = "Not Found";
$pageWarning = "";

if ($query !== "") {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, student_name, certificate_id, course, file_path, created_at
         FROM certificates
         WHERE certificate_id = ? OR student_name LIKE CONCAT('%', ?, '%')
         ORDER BY created_at DESC, id DESC"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $query, $query);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($result && $row = mysqli_fetch_assoc($result)) {
            $results[] = $row;
        }

        mysqli_stmt_close($stmt);

        if ($results) {
            $status = "Valid";
        }
    } else {
        $pageWarning = "Verification search is temporarily unavailable because certificate records could not be loaded.";
    }

    $matchedCertificateId = $results[0]["certificate_id"] ?? null;
    $log = mysqli_prepare($conn, "INSERT INTO verification_logs (query_term, matched_certificate_id, status) VALUES (?, ?, ?)");

    if ($log) {
        mysqli_stmt_bind_param($log, "sss", $query, $matchedCertificateId, $status);
        mysqli_stmt_execute($log);
        mysqli_stmt_close($log);
    }

    log_activity("Verification search for {$query} returned {$status}");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Result | DCVS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="min-h-screen bg-[radial-gradient(circle_at_top_right,_rgba(16,185,129,0.12),_transparent_24%),linear-gradient(180deg,_#f8fafc_0%,_#edf2f7_100%)]">
    <div class="mx-auto max-w-6xl px-6 py-10 lg:px-8">
        <?php if ($pageWarning !== ""): ?>
            <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><?= e($pageWarning) ?></div>
        <?php endif; ?>

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-600">Verification result</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight">Search outcome for "<?= e($query) ?>"</h1>
            </div>
            <a href="index.php" class="rounded-2xl bg-slate-950 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-800">Run another search</a>
        </div>

        <div class="rounded-[2rem] <?= $status === "Valid" ? "border-emerald-200 bg-emerald-50" : "border-red-200 bg-red-50" ?> border p-6 shadow-md shadow-slate-200">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.2em] <?= $status === "Valid" ? "text-emerald-700" : "text-red-700" ?>">
                        <?= e(app_status_label($status)) ?>
                    </p>
                    <h2 class="mt-2 text-2xl font-semibold <?= $status === "Valid" ? "text-emerald-900" : "text-red-900" ?>">
                        <?= $status === "Valid" ? "Certificate record found" : "Certificate not found" ?>
                    </h2>
                </div>
                <span class="inline-flex rounded-full px-4 py-2 text-sm font-medium <?= $status === "Valid" ? "bg-emerald-100 text-emerald-700" : "bg-red-100 text-red-700" ?>">
                    <?= e($status) ?>
                </span>
            </div>
        </div>

        <?php if ($results): ?>
            <div class="mt-8 grid gap-6 lg:grid-cols-2">
                <?php foreach ($results as $item): ?>
                    <article class="overflow-hidden rounded-[2rem] bg-white shadow-md shadow-slate-200">
                        <div class="aspect-[4/3] bg-slate-100">
                            <img src="../<?= e($item["file_path"]) ?>" alt="Certificate preview for <?= e($item["student_name"]) ?>" class="h-full w-full object-cover">
                        </div>
                        <div class="p-6">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <h3 class="text-xl font-semibold"><?= e($item["student_name"]) ?></h3>
                                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-medium text-emerald-700">Valid</span>
                            </div>
                            <dl class="space-y-3 text-sm">
                                <div class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 px-4 py-3">
                                    <dt class="text-slate-500">Certificate ID</dt>
                                    <dd class="font-medium text-slate-900"><?= e($item["certificate_id"]) ?></dd>
                                </div>
                                <div class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 px-4 py-3">
                                    <dt class="text-slate-500">Course</dt>
                                    <dd class="font-medium text-slate-900"><?= e($item["course"]) ?></dd>
                                </div>
                                <div class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 px-4 py-3">
                                    <dt class="text-slate-500">Created</dt>
                                    <dd class="font-medium text-slate-900"><?= e(date("M d, Y", strtotime($item["created_at"]))) ?></dd>
                                </div>
                            </dl>
                            <div class="mt-6 flex flex-wrap gap-3">
                                <a href="download.php?id=<?= e((string) $item["id"]) ?>" class="inline-flex items-center justify-center rounded-2xl bg-slate-950 px-4 py-3 text-sm font-medium text-white transition hover:bg-slate-800">Download file</a>
                                <a href="print.php?id=<?= e((string) $item["id"]) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-2xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50">Save as PDF / Print</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="mt-8 rounded-[2rem] bg-white p-10 text-center shadow-md shadow-slate-200">
                <h3 class="text-2xl font-semibold text-slate-900">No matching certificate record</h3>
                <p class="mt-3 text-sm text-slate-500">Try searching with the exact certificate ID or a clearer student name.</p>
                <div class="mt-6 inline-flex rounded-2xl bg-slate-50 px-4 py-3 text-sm text-slate-600">Tip: certificate ID searches are the most accurate.</div>
            </div>
        <?php endif; ?>
    </div>
    </div>
</body>
</html>
