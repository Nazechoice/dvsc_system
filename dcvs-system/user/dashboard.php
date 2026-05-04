<?php
require_once __DIR__ . "/../config/app.php";
require_role(["user"]);

$pageWarning = "";
$currentUser = app_current_user($conn);
$successMessage = app_get_flash("success");
$warningMessage = app_get_flash("warning");
$totalCertificates = app_count($conn, "SELECT COUNT(*) AS total FROM certificates");
$recentLogs = mysqli_query($conn, "SELECT query_term, status, checked_at FROM verification_logs ORDER BY checked_at DESC, id DESC LIMIT 4");
$recentCertificates = mysqli_query($conn, "SELECT student_name, certificate_id, course, created_at FROM certificates ORDER BY created_at DESC, id DESC LIMIT 3");
$myCertificates = $currentUser ? app_get_user_certificates($conn, (int) $currentUser["id"], $currentUser["email"] ?? "") : [];

if (!$recentLogs || !$recentCertificates) {
    $pageWarning = "Some dashboard data could not be loaded. Import the latest database schema if this setup is incomplete.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard | DCVS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(16,185,129,0.12),_transparent_25%),linear-gradient(180deg,_#f8fafc_0%,_#edf2f7_100%)]">
    <div class="mx-auto max-w-6xl px-6 py-8 lg:px-8">
        <?php if ($pageWarning !== ""): ?>
            <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><?= e($pageWarning) ?></div>
        <?php endif; ?>
        <?php if ($successMessage !== ""): ?>
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= e($successMessage) ?></div>
        <?php endif; ?>
        <?php if ($warningMessage !== ""): ?>
            <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><?= e($warningMessage) ?></div>
        <?php endif; ?>

        <header class="flex flex-col gap-4 rounded-[2rem] bg-[linear-gradient(135deg,_#0f172a_0%,_#111827_60%,_#065f46_100%)] px-8 py-8 text-white shadow-md shadow-slate-300 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-emerald-300">User dashboard</p>
                <h1 class="mt-3 text-3xl font-semibold tracking-tight">Welcome, <?= e($currentUser["name"] ?? "User") ?></h1>
                <p class="mt-3 text-sm text-slate-300">Verify certificates and manage your profile from one clean workspace.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="../verify/index.php" class="rounded-2xl bg-emerald-400 px-5 py-3 font-medium text-slate-950 transition hover:bg-emerald-300">Verify certificate</a>
                <a href="profile.php" class="rounded-2xl border border-white/15 px-5 py-3 font-medium text-white transition hover:bg-white/10">Profile</a>
                <a href="../auth/logout.php" class="rounded-2xl border border-white/15 px-5 py-3 font-medium text-white transition hover:bg-white/10">Logout</a>
            </div>
        </header>

        <section class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            <div class="rounded-3xl bg-white p-6 shadow-md shadow-slate-200">
                <p class="text-sm text-slate-500">Certificates in system</p>
                <p class="mt-4 text-4xl font-semibold"><?= e((string) $totalCertificates) ?></p>
            </div>
            <div class="rounded-3xl bg-white p-6 shadow-md shadow-slate-200">
                <p class="text-sm text-slate-500">Profile role</p>
                <p class="mt-4 text-lg font-semibold text-emerald-600"><?= e(ucfirst($currentUser["role"] ?? "user")) ?></p>
            </div>
            <div class="rounded-3xl bg-white p-6 shadow-md shadow-slate-200">
                <p class="text-sm text-slate-500">Account center</p>
                <a href="profile.php" class="mt-4 inline-flex rounded-2xl bg-slate-950 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-800">Manage profile & security</a>
            </div>
        </section>

        <section class="mt-8 grid gap-6 lg:grid-cols-[0.9fr,1.1fr]">
            <div class="rounded-[2rem] bg-white p-6 shadow-md shadow-slate-200">
                <h2 class="text-xl font-semibold">Profile summary</h2>
                <div class="mt-6 space-y-4 text-sm">
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <p class="text-slate-500">Name</p>
                        <p class="mt-1 font-medium text-slate-900"><?= e($currentUser["name"] ?? "") ?></p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <p class="text-slate-500">Email</p>
                        <p class="mt-1 font-medium text-slate-900"><?= e($currentUser["email"] ?? "") ?></p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <p class="text-slate-500">Member since</p>
                        <p class="mt-1 font-medium text-slate-900"><?= e(isset($currentUser["created_at"]) ? date("M d, Y", strtotime($currentUser["created_at"])) : "") ?></p>
                    </div>
                </div>
            </div>

            <div class="rounded-[2rem] bg-white p-6 shadow-md shadow-slate-200">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-semibold">My certificate IDs</h2>
                        <p class="mt-1 text-sm text-slate-500">Use these IDs in the verification portal. The same IDs are emailed after login when server mail is available.</p>
                    </div>
                    <a href="../verify/index.php" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50">Open portal</a>
                </div>
                <div class="mt-6 space-y-4">
                    <?php if ($myCertificates): ?>
                        <?php foreach ($myCertificates as $certificate): ?>
                            <div class="rounded-2xl border border-slate-200 p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-slate-900"><?= e($certificate["certificate_id"]) ?></p>
                                        <p class="mt-1 text-sm text-slate-500"><?= e($certificate["course"]) ?></p>
                                    </div>
                                    <a href="../verify/result.php?query=<?= urlencode($certificate["certificate_id"]) ?>" class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-medium text-emerald-700 transition hover:bg-emerald-200">Verify now</a>
                                </div>
                                <p class="mt-2 text-sm text-slate-500">Issued <?= e(date("M d, Y", strtotime($certificate["created_at"]))) ?> for <?= e($certificate["student_name"]) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-sm text-slate-500">No certificate has been assigned to your email yet. Ask the admin to upload your certificate with <?= e($currentUser["email"] ?? "") ?>.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="mt-8 grid gap-6 lg:grid-cols-[0.9fr,1.1fr]">
            <div class="rounded-[2rem] bg-white p-6 shadow-md shadow-slate-200">
                <h2 class="text-xl font-semibold">Recent verification activity</h2>
                <div class="mt-6 space-y-4">
                    <?php if ($recentLogs && mysqli_num_rows($recentLogs) > 0): ?>
                        <?php while ($log = mysqli_fetch_assoc($recentLogs)): ?>
                            <div class="rounded-2xl border border-slate-200 p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-medium text-slate-900"><?= e($log["query_term"]) ?></p>
                                    <span class="rounded-full px-3 py-1 text-xs font-medium <?= $log["status"] === "Valid" ? "bg-emerald-100 text-emerald-700" : "bg-red-100 text-red-700" ?>"><?= e($log["status"]) ?></span>
                                </div>
                                <p class="mt-2 text-sm text-slate-500"><?= e(date("M d, Y h:i A", strtotime($log["checked_at"]))) ?></p>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-sm text-slate-500">No verification checks have been logged yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <section class="rounded-[2rem] bg-white p-6 shadow-md shadow-slate-200">
                <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-xl font-semibold">Latest issued certificates</h2>
                        <p class="mt-1 text-sm text-slate-500">A quick glance at the newest records available in the system.</p>
                    </div>
                    <a href="../verify/index.php" class="inline-flex rounded-2xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50">Open verification portal</a>
                </div>
                <div class="mt-6 grid gap-4 md:grid-cols-3">
                    <?php if ($recentCertificates && mysqli_num_rows($recentCertificates) > 0): ?>
                        <?php while ($certificate = mysqli_fetch_assoc($recentCertificates)): ?>
                            <div class="rounded-3xl border border-slate-200 p-5">
                                <p class="text-sm text-slate-500"><?= e(date("M d, Y", strtotime($certificate["created_at"]))) ?></p>
                                <h3 class="mt-3 text-lg font-semibold text-slate-900"><?= e($certificate["student_name"]) ?></h3>
                                <p class="mt-2 text-sm text-slate-600"><?= e($certificate["course"]) ?></p>
                                <div class="mt-4 rounded-2xl bg-slate-50 px-4 py-3 text-sm">
                                    <span class="text-slate-500">Certificate ID:</span>
                                    <span class="ml-2 font-medium text-slate-900"><?= e($certificate["certificate_id"]) ?></span>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="rounded-3xl border border-dashed border-slate-300 px-5 py-10 text-center text-sm text-slate-500 md:col-span-3">No certificate records have been uploaded yet.</div>
                    <?php endif; ?>
                </div>
            </section>
        </section>
    </div>
    </div>
</body>
</html>
