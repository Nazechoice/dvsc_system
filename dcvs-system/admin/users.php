<?php
require_once __DIR__ . "/../config/app.php";
require_role(["admin"]);

$pageWarning = "";
$currentUser = app_current_user($conn);
$message = app_get_flash("success");
$error = "";
$name = "";
$email = "";
$role = "user";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "user";
    $allowedRoles = ["user", "admin"];

    if ($name === "" || $email === "" || $password === "") {
        $error = "Name, email, and password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (!in_array($role, $allowedRoles, true)) {
        $error = "Please choose a valid role.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");

        if (!$check) {
            $error = "User creation is temporarily unavailable. Please confirm the database schema is installed.";
        } else {
            mysqli_stmt_bind_param($check, "s", $email);
            mysqli_stmt_execute($check);
            $existing = mysqli_stmt_get_result($check);
            $alreadyExists = $existing && mysqli_fetch_assoc($existing);
            mysqli_stmt_close($check);

            if ($alreadyExists) {
                $error = "A user with that email already exists.";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insert = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");

                if (!$insert) {
                    $error = "User creation is temporarily unavailable. Please confirm the database schema is installed.";
                } else {
                    mysqli_stmt_bind_param($insert, "ssss", $name, $email, $hashedPassword, $role);

                    if (mysqli_stmt_execute($insert)) {
                        $newUserId = (int) mysqli_insert_id($conn);
                        app_link_certificates_to_user($conn, $newUserId, $email);
                        log_activity("Admin created {$role} account for {$email}");
                        app_set_flash("success", "User account created successfully.");
                        mysqli_stmt_close($insert);
                        header("Location: users.php");
                        exit();
                    }

                    $error = "The user account could not be created.";
                    mysqli_stmt_close($insert);
                }
            }
        }
    }
}

$users = mysqli_query($conn, "SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC, id DESC");

if (!$users) {
    $pageWarning = "User records could not be loaded. Import the latest database schema if this setup is incomplete.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users | DCVS</title>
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
                <a href="certificates.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Manage Certificates</a>
                <a href="users.php" class="block rounded-2xl bg-white/10 px-4 py-3 font-medium text-white">Users</a>
                <a href="../user/profile.php" class="block rounded-2xl px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Profile & Security</a>
                <a href="../auth/logout.php" class="mt-4 block rounded-2xl border border-white/15 px-4 py-3 text-slate-300 transition hover:bg-white/10 hover:text-white">Logout</a>
            </nav>
        </aside>

        <main class="flex-1 px-6 py-8 lg:px-10">
            <?php if ($pageWarning !== ""): ?>
                <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><?= e($pageWarning) ?></div>
            <?php endif; ?>
            <?php if ($message !== ""): ?>
                <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= e($message) ?></div>
            <?php endif; ?>
            <?php if ($error !== ""): ?>
                <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
            <?php endif; ?>

            <div>
                <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-600">Accounts</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight">System users</h2>
            </div>

            <section class="mt-8 rounded-[2rem] bg-white p-6 shadow-md shadow-slate-200">
                <div class="max-w-3xl">
                    <p class="text-sm font-medium uppercase tracking-[0.18em] text-emerald-600">Create account</p>
                    <h3 class="mt-2 text-2xl font-semibold text-slate-900">Add a student or staff account</h3>
                    <p class="mt-2 text-sm text-slate-500">Use the student email that should receive certificate IDs after login.</p>
                </div>

                <form method="post" class="mt-6 grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="name" class="mb-2 block text-sm font-medium text-slate-700">Full name</label>
                        <input id="name" type="text" name="name" value="<?= e($name) ?>" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                    </div>
                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email address</label>
                        <input id="email" type="email" name="email" value="<?= e($email) ?>" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                    </div>
                    <div>
                        <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Temporary password</label>
                        <input id="password" type="password" name="password" minlength="6" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                    </div>
                    <div>
                        <label for="role" class="mb-2 block text-sm font-medium text-slate-700">Role</label>
                        <select id="role" name="role" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100">
                            <option value="user" <?= $role === "user" ? "selected" : "" ?>>User</option>
                            <option value="admin" <?= $role === "admin" ? "selected" : "" ?>>Admin</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="rounded-2xl bg-slate-950 px-6 py-3 font-medium text-white transition hover:bg-slate-800">Create account</button>
                    </div>
                </form>
            </section>

            <div class="mt-8 overflow-x-auto rounded-[2rem] bg-white shadow-md shadow-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500">
                        <tr>
                            <th class="px-6 py-4 font-medium">Name</th>
                            <th class="px-6 py-4 font-medium">Email</th>
                            <th class="px-6 py-4 font-medium">Role</th>
                            <th class="px-6 py-4 font-medium">Created</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php if ($users && mysqli_num_rows($users) > 0): ?>
                            <?php while ($user = mysqli_fetch_assoc($users)): ?>
                                <tr class="transition hover:bg-slate-50">
                                    <td class="px-6 py-4 font-medium text-slate-800"><?= e($user["name"]) ?></td>
                                    <td class="px-6 py-4 text-slate-500"><?= e($user["email"]) ?></td>
                                    <td class="px-6 py-4">
                                        <span class="rounded-full <?= $user["role"] === "admin" ? "bg-sky-100 text-sky-700" : "bg-emerald-100 text-emerald-700" ?> px-3 py-1 text-xs font-medium"><?= e(ucfirst($user["role"])) ?></span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500"><?= e(date("M d, Y", strtotime($user["created_at"]))) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-slate-500">No users found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
