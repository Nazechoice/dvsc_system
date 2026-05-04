<?php
require_once __DIR__ . "/config/app.php";

$recentCertificates = [];
$pageWarning = "";
$recentQuery = mysqli_query(
    $conn,
    "SELECT student_name, certificate_id, course, created_at FROM certificates ORDER BY created_at DESC, id DESC LIMIT 5"
);

if ($recentQuery) {
    while ($row = mysqli_fetch_assoc($recentQuery)) {
        $recentCertificates[] = $row;
    }
} else {
    $pageWarning = "Recent certificate activity is temporarily unavailable until the certificate table is ready.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Certificate Verification System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900">
    <?php if ($pageWarning !== ""): ?>
        <div class="bg-amber-50 px-6 py-3 text-center text-sm text-amber-800"><?= e($pageWarning) ?></div>
    <?php endif; ?>

    <header class="absolute inset-x-0 top-0 z-20">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-5 lg:px-8">
            <a href="index.php" class="text-lg font-semibold tracking-tight text-white">DCVS</a>
            <nav class="flex items-center gap-3 text-sm">
                <a href="verify/index.php" class="rounded-full border border-white/30 bg-white/10 px-4 py-2 text-white transition hover:bg-white/20">Verify</a>
                <a href="auth/login.php" class="rounded-full border border-white/30 bg-white/10 px-4 py-2 text-white transition hover:bg-white/20">Login</a>
                <a href="auth/register.php" class="rounded-full bg-emerald-400 px-4 py-2 font-medium text-slate-950 transition hover:bg-emerald-300">Register</a>
            </nav>
        </div>
    </header>

    <section class="relative min-h-screen overflow-hidden">
        <img src="assets/images/images (3).jpeg" alt="Certificate background" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-slate-950/75"></div>
        <div class="relative mx-auto flex min-h-screen max-w-7xl items-center px-6 py-24 lg:px-8">
            <div class="w-full">
                <div class="max-w-3xl">
                    <p class="mb-4 text-sm font-medium uppercase tracking-[0.3em] text-emerald-300">Professional verification workflow</p>
                    <h1 class="text-4xl font-semibold tracking-tight text-white sm:text-5xl lg:text-6xl">Digital Certificate Verification System</h1>
                    <p class="mt-6 max-w-2xl text-lg text-slate-200">A clean, organization-ready platform for issuing, managing, and verifying academic and professional certificates with confidence.</p>
                </div>

                <form action="verify/result.php" method="get" class="mt-10 max-w-3xl rounded-3xl bg-white p-4 shadow-2xl shadow-slate-950/20 sm:flex sm:items-center sm:gap-4">
                    <div class="flex-1">
                        <label for="landing-search" class="mb-2 block text-sm font-medium text-slate-700">Verify a certificate</label>
                        <input id="landing-search" type="text" name="query" placeholder="Enter certificate ID" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-slate-900 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                    </div>
                    <button type="submit" class="mt-4 w-full rounded-2xl bg-slate-950 px-6 py-3 font-medium text-white transition hover:bg-slate-800 sm:mt-7 sm:w-auto">Verify Certificate</button>
                </form>

                <div class="mt-8 flex flex-wrap gap-3 text-sm text-slate-200">
                    <span class="rounded-full border border-white/15 bg-white/10 px-4 py-2">Fast lookup</span>
                    <span class="rounded-full border border-white/15 bg-white/10 px-4 py-2">Secure records</span>
                    <span class="rounded-full border border-white/15 bg-white/10 px-4 py-2">Role-based access</span>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-white py-20">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-600">How it works</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">A simple three-step verification journey</h2>
            </div>
            <div class="mt-12 grid gap-6 md:grid-cols-3">
                <div class="rounded-3xl border border-slate-200 bg-slate-50 p-8 shadow-md shadow-slate-200/50">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6"/></svg>
                    </div>
                    <h3 class="mt-6 text-xl font-semibold">1. Upload certificate</h3>
                    <p class="mt-3 text-sm leading-6 text-slate-600">Administrators register each certificate with a unique ID and supporting image record.</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-slate-50 p-8 shadow-md shadow-slate-200/50">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    </div>
                    <h3 class="mt-6 text-xl font-semibold">2. Store verified data</h3>
                    <p class="mt-3 text-sm leading-6 text-slate-600">The system preserves certificate details in a searchable database designed for quick access.</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-slate-50 p-8 shadow-md shadow-slate-200/50">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V21a.75.75 0 0 1-.75.75h-16.5A.75.75 0 0 1 3 21v-10.5Z"/></svg>
                    </div>
                    <h3 class="mt-6 text-xl font-semibold">3. Verify instantly</h3>
                    <p class="mt-3 text-sm leading-6 text-slate-600">Anyone can search by certificate ID or student name and get a clear validity result.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-slate-50 py-20">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-600">Recent activity</p>
                    <h2 class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">Latest registered certificates</h2>
                </div>
                <a href="verify/index.php" class="text-sm font-medium text-emerald-700 transition hover:text-emerald-600">Open verification portal</a>
            </div>

            <div class="mt-10 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-md shadow-slate-200/60">
                <?php if ($recentCertificates): ?>
                    <div class="divide-y divide-slate-200">
                        <?php foreach ($recentCertificates as $item): ?>
                            <div class="flex flex-col gap-3 px-6 py-5 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-medium text-slate-900"><?= e($item["student_name"]) ?></p>
                                    <p class="mt-1 text-sm text-slate-500"><?= e($item["course"]) ?> · <?= e($item["certificate_id"]) ?></p>
                                </div>
                                <div class="text-sm text-slate-500"><?= e(date("M d, Y", strtotime($item["created_at"]))) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="px-6 py-10 text-sm text-slate-500">No certificate records yet. Uploads from the admin dashboard will appear here.</div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="bg-slate-950 py-20 text-white">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="flex flex-col gap-8 rounded-[2rem] border border-white/10 bg-white/5 p-10 shadow-2xl shadow-slate-950/20 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-300">Get started</p>
                    <h2 class="mt-3 text-3xl font-semibold tracking-tight">Give your organization a clean certificate verification workflow.</h2>
                    <p class="mt-4 text-slate-300">Sign in to manage certificate records or create a user account to access your dashboard.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="auth/login.php" class="rounded-2xl border border-white/20 px-6 py-3 font-medium text-white transition hover:bg-white/10">Login</a>
                    <a href="auth/register.php" class="rounded-2xl bg-emerald-400 px-6 py-3 font-medium text-slate-950 transition hover:bg-emerald-300">Register</a>
                </div>
            </div>
        </div>
    </section>
</body>
</html>
