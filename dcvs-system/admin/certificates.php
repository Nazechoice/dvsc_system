<?php
require_once __DIR__ . "/../config/app.php";
require_role(["admin"]);

$currentUser = app_current_user($conn);
$search = trim($_GET["search"] ?? "");
$pageWarning = "";

if ($search !== "") {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT c.id, c.student_name, c.student_email, c.certificate_id, c.course, c.file_path, c.created_at,
                u.name AS created_by_name, owner.name AS owner_name
         FROM certificates c
         LEFT JOIN users u ON u.id = c.created_by
         LEFT JOIN users owner ON owner.id = c.user_id
         WHERE c.student_name LIKE CONCAT('%', ?, '%')
            OR c.student_email LIKE CONCAT('%', ?, '%')
            OR c.certificate_id LIKE CONCAT('%', ?, '%')
            OR c.course LIKE CONCAT('%', ?, '%')
         ORDER BY c.created_at DESC, c.id DESC"
    );
    mysqli_stmt_bind_param($stmt, "ssss", $search, $search, $search, $search);
} else {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT c.id, c.student_name, c.student_email, c.certificate_id, c.course, c.file_path, c.created_at,
                u.name AS created_by_name, owner.name AS owner_name
         FROM certificates c
         LEFT JOIN users u ON u.id = c.created_by
         LEFT JOIN users owner ON owner.id = c.user_id
         ORDER BY c.created_at DESC, c.id DESC"
    );
}

$certificates = false;

if ($stmt) {
    mysqli_stmt_execute($stmt);
    $certificates = mysqli_stmt_get_result($stmt);
} else {
    $pageWarning = "Certificate records could not be loaded. Import the latest database schema if this setup is incomplete.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Certificates | DCVS</title>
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
                <a href="upload.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Upload Certificate</a>
                <a href="certificates.php" class="block rounded-2xl bg-white/10 px-4 py-3 font-medium text-white">Manage Certificates</a>
                <a href="users.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Users</a>
                <a href="../user/profile.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Profile & Security</a>
                <a href="../auth/logout.php" class="mt-4 block rounded-2xl border border-white/15 px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Logout</a>
            </nav>
        </aside>

        <main class="flex-1 px-6 py-8 lg:px-10">
            <?php if ($pageWarning !== ""): ?>
                <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><?= e($pageWarning) ?></div>
            <?php endif; ?>

            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-600">Certificate records</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-tight">Manage certificates</h2>
                </div>
                <a href="upload.php" class="inline-flex items-center justify-center rounded-2xl bg-slate-950 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-800">Add certificate</a>
            </div>

            <div class="mt-8 rounded-[2rem] bg-white p-6 shadow-md shadow-slate-200">
                <form method="get" class="flex flex-col gap-3 md:flex-row">
                    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by certificate ID, student name, student email, or course" class="flex-1 rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100">
                    <button type="submit" class="rounded-2xl bg-slate-950 px-6 py-3 font-medium text-white transition hover:bg-slate-800">Search</button>
                </form>

                <div class="mt-6 overflow-x-auto rounded-3xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-slate-500">
                            <tr>
                                <th class="px-5 py-4 font-medium">Student</th>
                                <th class="px-5 py-4 font-medium">Email</th>
                                <th class="px-5 py-4 font-medium">Certificate ID</th>
                                <th class="px-5 py-4 font-medium">Course</th>
                                <th class="px-5 py-4 font-medium">Account Link</th>
                                <th class="px-5 py-4 font-medium">Uploaded By</th>
                                <th class="px-5 py-4 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            <?php if ($certificates && mysqli_num_rows($certificates) > 0): ?>
                                <?php while ($item = mysqli_fetch_assoc($certificates)): ?>
                                    <tr class="transition hover:bg-slate-50">
                                        <td class="px-5 py-4 font-medium text-slate-800"><?= e($item["student_name"]) ?></td>
                                        <td class="px-5 py-4 text-slate-500"><?= e($item["student_email"]) ?></td>
                                        <td class="px-5 py-4 text-slate-500"><?= e($item["certificate_id"]) ?></td>
                                        <td class="px-5 py-4 text-slate-500"><?= e($item["course"]) ?></td>
                                        <td class="px-5 py-4 text-slate-500"><?= e($item["owner_name"] ?: "Pending login") ?></td>
                                        <td class="px-5 py-4 text-slate-500"><?= e($item["created_by_name"] ?: "System") ?></td>
                                        <td class="px-5 py-4">
                                            <div class="flex flex-wrap gap-2">
                                                <a href="../verify/view.php?id=<?= e((string) $item["id"]) ?>" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-100">View</a>
                                                <a href="download.php?id=<?= e((string) $item["id"]) ?>" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-100">Download</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-slate-500">No certificates matched your search.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
<?php if ($stmt) { mysqli_stmt_close($stmt); } ?>
