<?php
require_once __DIR__ . "/../config/app.php";
require_role(["admin"]);

function dashboard_count(mysqli $conn, string $query): int
{
    $result = mysqli_query($conn, $query);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);

    return (int) ($row["total"] ?? 0);
}

$dashboardWarnings = [];
$currentUser = app_current_user($conn);
$totalUsers = dashboard_count($conn, "SELECT COUNT(*) AS total FROM users");
$totalCertificates = dashboard_count($conn, "SELECT COUNT(*) AS total FROM certificates");
$todayVerifications = dashboard_count($conn, "SELECT COUNT(*) AS total FROM verification_logs WHERE DATE(checked_at) = CURDATE()");
$recentUsers = mysqli_query($conn, "SELECT name, email, role, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 4");
$recentLogs = mysqli_query($conn, "SELECT query_term, status, checked_at FROM verification_logs ORDER BY checked_at DESC, id DESC LIMIT 5");
$recentCertificates = mysqli_query($conn, "SELECT student_name, certificate_id, course, created_at FROM certificates ORDER BY created_at DESC, id DESC LIMIT 5");

if (!$recentUsers || !$recentLogs || !$recentCertificates) {
    $dashboardWarnings[] = "Some dashboard data could not be loaded. Import the latest database schema if this is a new setup.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | DCVS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <aside class="w-full bg-slate-950 px-6 py-8 text-white lg:w-72">
            <div class="flex items-center justify-between lg:block">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.25em] text-emerald-300">Admin workspace</p>
                    <h1 class="mt-3 text-2xl font-semibold">DCVS</h1>
                </div>
                <a href="../auth/logout.php" class="rounded-2xl border border-white/15 px-4 py-2 text-sm transition hover:bg-white/10">Logout</a>
            </div>

            <div class="mt-8 rounded-3xl border border-white/10 bg-white/5 p-5">
                <p class="text-sm text-slate-300">Signed in as</p>
                <p class="mt-2 font-medium"><?= e($currentUser["name"] ?? "Administrator") ?></p>
                <p class="text-sm text-slate-400"><?= e($currentUser["email"] ?? "") ?></p>
            </div>

            <nav class="mt-8 space-y-2 text-sm">
                <a href="dashboard.php" class="block rounded-2xl bg-white/10 px-4 py-3 font-medium text-white">Overview</a>
                <a href="upload.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Upload Certificate</a>
                <a href="certificates.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Manage Certificates</a>
                <a href="users.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Users</a>
                <a href="../user/profile.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Profile & Security</a>
                <a href="../verify/index.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Verification Portal</a>
            </nav>
        </aside>

        <main class="flex-1 px-6 py-8 lg:px-10">
            <?php if ($dashboardWarnings): ?>
                <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <?= e($dashboardWarnings[0]) ?>
                </div>
            <?php endif; ?>

            <div class="rounded-[2rem] bg-[linear-gradient(135deg,_#0f172a_0%,_#111827_55%,_#065f46_100%)] px-8 py-8 text-white shadow-xl shadow-slate-300/40">
                <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-300">Dashboard</p>
                        <h2 class="mt-2 text-3xl font-semibold tracking-tight">Admin overview</h2>
                        <p class="mt-3 max-w-2xl text-sm text-slate-300">Track certificate operations, check verification demand, and jump into the next admin task quickly.</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="upload.php" class="inline-flex items-center justify-center rounded-2xl bg-white px-5 py-3 text-sm font-medium text-slate-950 transition hover:bg-slate-100">Upload new certificate</a>
                        <a href="../user/profile.php" class="inline-flex items-center justify-center rounded-2xl border border-white/15 px-5 py-3 text-sm font-medium text-white transition hover:bg-white/10">Manage account</a>
                    </div>
                </div>
            </div>

            <section class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-3xl bg-white p-6 shadow-md shadow-slate-200">
                    <p class="text-sm text-slate-500">Total Users</p>
                    <p class="mt-4 text-4xl font-semibold"><?= e((string) $totalUsers) ?></p>
                </div>
                <div class="rounded-3xl bg-white p-6 shadow-md shadow-slate-200">
                    <p class="text-sm text-slate-500">Certificates</p>
                    <p class="mt-4 text-4xl font-semibold"><?= e((string) $totalCertificates) ?></p>
                </div>
                <div class="rounded-3xl bg-white p-6 shadow-md shadow-slate-200">
                    <p class="text-sm text-slate-500">Verifications Today</p>
                    <p class="mt-4 text-4xl font-semibold"><?= e((string) $todayVerifications) ?></p>
                </div>
                <div class="rounded-3xl bg-white p-6 shadow-md shadow-slate-200">
                    <p class="text-sm text-slate-500">Account Role</p>
                    <p class="mt-4 text-lg font-semibold"><?= e(ucfirst($currentUser["role"] ?? "admin")) ?></p>
                </div>
            </section>

            <section class="mt-8 grid gap-6 xl:grid-cols-[1.2fr,0.8fr]">
                <div class="rounded-3xl bg-white p-6 shadow-md shadow-slate-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xl font-semibold">Latest certificates</h3>
                        <a href="certificates.php" class="text-sm font-medium text-emerald-700 hover:text-emerald-600">Manage list</a>
                    </div>
                    <div class="mt-6 overflow-hidden rounded-3xl border border-slate-200">
                        <div class="grid grid-cols-[1.2fr,1fr,0.8fr] bg-slate-50 px-5 py-3 text-sm font-medium text-slate-500">
                            <span>Student</span>
                            <span>Certificate ID</span>
                            <span>Date</span>
                        </div>
                        <?php if ($recentCertificates && mysqli_num_rows($recentCertificates) > 0): ?>
                            <?php while ($item = mysqli_fetch_assoc($recentCertificates)): ?>
                                <div class="grid grid-cols-[1.2fr,1fr,0.8fr] gap-3 border-t border-slate-200 px-5 py-4 text-sm">
                                    <span class="font-medium text-slate-800"><?= e($item["student_name"]) ?></span>
                                    <span class="text-slate-500"><?= e($item["certificate_id"]) ?></span>
                                    <span class="text-slate-500"><?= e(date("M d, Y", strtotime($item["created_at"]))) ?></span>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="px-5 py-6 text-sm text-slate-500">No certificates uploaded yet.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="rounded-3xl bg-white p-6 shadow-md shadow-slate-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xl font-semibold">Recent verification checks</h3>
                        </div>
                        <div class="mt-6 space-y-4">
                            <?php if ($recentLogs && mysqli_num_rows($recentLogs) > 0): ?>
                                <?php while ($log = mysqli_fetch_assoc($recentLogs)): ?>
                                    <div class="rounded-2xl border border-slate-200 p-4">
                                        <div class="flex items-center justify-between gap-3">
                                            <p class="font-medium text-slate-800"><?= e($log["query_term"]) ?></p>
                                            <span class="rounded-full px-3 py-1 text-xs font-medium <?= $log["status"] === "Valid" ? "bg-emerald-100 text-emerald-700" : "bg-red-100 text-red-700" ?>"><?= e($log["status"]) ?></span>
                                        </div>
                                        <p class="mt-2 text-sm text-slate-500"><?= e(date("M d, Y h:i A", strtotime($log["checked_at"]))) ?></p>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-sm text-slate-500">Verification checks will appear here after searches are performed.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <h3 class="text-xl font-semibold">Newly registered users</h3>
                    </div>
                    <div class="rounded-3xl bg-white p-6 shadow-md shadow-slate-200">
                        <div class="space-y-4">
                            <?php if ($recentUsers && mysqli_num_rows($recentUsers) > 0): ?>
                                <?php while ($user = mysqli_fetch_assoc($recentUsers)): ?>
                                    <div class="rounded-2xl border border-slate-200 p-4">
                                        <div class="flex items-center justify-between gap-3">
                                            <div>
                                                <p class="font-medium text-slate-800"><?= e($user["name"]) ?></p>
                                                <p class="mt-1 text-sm text-slate-500"><?= e($user["email"]) ?></p>
                                            </div>
                                            <span class="rounded-full px-3 py-1 text-xs font-medium <?= $user["role"] === "admin" ? "bg-sky-100 text-sky-700" : "bg-emerald-100 text-emerald-700" ?>"><?= e(ucfirst($user["role"])) ?></span>
                                        </div>
                                        <p class="mt-2 text-sm text-slate-500"><?= e(date("M d, Y", strtotime($user["created_at"]))) ?></p>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-sm text-slate-500">User registrations will appear here once accounts are created.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
