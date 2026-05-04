<?php
require_once __DIR__ . "/../config/app.php";

$query = trim($_GET["query"] ?? "");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Certificate | DCVS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(16,185,129,0.14),_transparent_24%),linear-gradient(180deg,_#f8fafc_0%,_#e2e8f0_100%)]">
    <div class="mx-auto flex min-h-screen max-w-7xl items-center px-6 py-10 lg:px-8">
        <div class="grid w-full gap-8 lg:grid-cols-[1fr,0.9fr]">
            <section class="rounded-[2rem] bg-[linear-gradient(135deg,_#0f172a_0%,_#111827_58%,_#065f46_100%)] p-10 text-white shadow-md shadow-slate-300">
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-emerald-300">Verification portal</p>
                <h1 class="mt-4 text-4xl font-semibold tracking-tight">Check certificate authenticity in seconds.</h1>
                <p class="mt-5 max-w-xl text-slate-300">Search by certificate ID or student name. Students can receive their certificate IDs by email after login, then verify here in seconds.</p>
                <div class="mt-8 flex flex-wrap gap-3 text-sm text-slate-300">
                    <span class="rounded-full border border-white/15 bg-white/5 px-4 py-2">Certificate ID lookup</span>
                    <span class="rounded-full border border-white/15 bg-white/5 px-4 py-2">Student name search</span>
                    <span class="rounded-full border border-white/15 bg-white/5 px-4 py-2">Image preview</span>
                </div>
                <div class="mt-10 grid gap-4 md:grid-cols-3">
                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5">
                        <p class="text-xs font-medium uppercase tracking-[0.2em] text-emerald-300">Step 1</p>
                        <p class="mt-3 text-sm text-slate-200">Enter the certificate ID for the fastest and most exact result.</p>
                    </div>
                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5">
                        <p class="text-xs font-medium uppercase tracking-[0.2em] text-emerald-300">Step 2</p>
                        <p class="mt-3 text-sm text-slate-200">Review the returned certificate card, course, and issue date.</p>
                    </div>
                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5">
                        <p class="text-xs font-medium uppercase tracking-[0.2em] text-emerald-300">Step 3</p>
                        <p class="mt-3 text-sm text-slate-200">Use the clear valid or not found state to confirm authenticity.</p>
                    </div>
                </div>
            </section>

            <section class="rounded-[2rem] bg-white p-8 shadow-md shadow-slate-200">
                <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-600">Search record</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight">Verify certificate</h2>
                <form action="result.php" method="get" class="mt-8 space-y-5">
                    <div>
                        <label for="query" class="mb-2 block text-sm font-medium text-slate-700">Certificate ID or student name</label>
                        <input id="query" type="text" name="query" value="<?= e($query) ?>" placeholder="Enter certificate ID or student name" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                    </div>
                    <button type="submit" class="w-full rounded-2xl bg-slate-950 px-4 py-3 font-medium text-white transition hover:bg-slate-800">Verify certificate</button>
                </form>

                <div class="mt-8 text-sm text-slate-500">
                    Need a system account?
                    <a href="../auth/register.php" class="font-medium text-emerald-700 transition hover:text-emerald-600">Register here</a>
                </div>
            </section>
        </div>
    </div>
    </div>
</body>
</html>
