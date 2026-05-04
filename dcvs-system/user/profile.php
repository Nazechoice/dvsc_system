<?php
require_once __DIR__ . "/../config/app.php";
require_role(["user", "admin"]);

$currentUser = app_current_user($conn);
$message = "";
$error = "";
$activeTab = "profile";
$pageWarning = "";

if (!$currentUser) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $formAction = $_POST["form_action"] ?? "";

    if ($formAction === "profile") {
        $activeTab = "profile";
        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");

        if ($name === "" || $email === "") {
            $error = "Name and email are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
            $emailTaken = false;

            if (!$check) {
                $error = "Profile updates are temporarily unavailable. Please confirm the database schema is installed.";
            } else {
                mysqli_stmt_bind_param($check, "si", $email, $currentUser["id"]);
                mysqli_stmt_execute($check);
                $existing = mysqli_stmt_get_result($check);
                $emailTaken = $existing && mysqli_fetch_assoc($existing);
                mysqli_stmt_close($check);
            }

            if ($error !== "") {
                // Preparation error already set.
            } elseif ($emailTaken) {
                $error = "That email address is already in use.";
            } else {
                $update = mysqli_prepare($conn, "UPDATE users SET name = ?, email = ? WHERE id = ?");

                if (!$update) {
                    $error = "Profile updates are temporarily unavailable. Please confirm the database schema is installed.";
                } else {
                    mysqli_stmt_bind_param($update, "ssi", $name, $email, $currentUser["id"]);

                    if (mysqli_stmt_execute($update)) {
                        $message = "Profile details updated successfully.";
                        log_activity("Profile updated for user {$currentUser["id"]}");
                        $currentUser = app_current_user($conn);
                    } else {
                        $error = "Profile details could not be updated.";
                    }

                    mysqli_stmt_close($update);
                }
            }
        }
    }

    if ($formAction === "password") {
        $activeTab = "security";
        $currentPassword = $_POST["current_password"] ?? "";
        $newPassword = $_POST["new_password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        $passwordStmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ? LIMIT 1");
        $passwordRow = null;

        if (!$passwordStmt) {
            $error = "Password updates are temporarily unavailable. Please confirm the database schema is installed.";
        } else {
            mysqli_stmt_bind_param($passwordStmt, "i", $currentUser["id"]);
            mysqli_stmt_execute($passwordStmt);
            $passwordResult = mysqli_stmt_get_result($passwordStmt);
            $passwordRow = $passwordResult ? mysqli_fetch_assoc($passwordResult) : null;
            mysqli_stmt_close($passwordStmt);
        }

        $storedPassword = $passwordRow["password"] ?? "";
        $matchesCurrent = $storedPassword !== "" && (password_verify($currentPassword, $storedPassword) || $currentPassword === $storedPassword);

        if ($error !== "") {
            // Preparation error already set.
        } elseif (!$matchesCurrent) {
            $error = "Your current password is incorrect.";
        } elseif (strlen($newPassword) < 6) {
            $error = "New password must be at least 6 characters.";
        } elseif ($newPassword !== $confirmPassword) {
            $error = "New password confirmation does not match.";
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $updatePassword = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");

            if (!$updatePassword) {
                $error = "Password updates are temporarily unavailable. Please confirm the database schema is installed.";
            } else {
                mysqli_stmt_bind_param($updatePassword, "si", $newHash, $currentUser["id"]);

                if (mysqli_stmt_execute($updatePassword)) {
                    $message = "Password updated successfully.";
                    log_activity("Password changed for user {$currentUser["id"]}");
                } else {
                    $error = "Password could not be updated.";
                }

                mysqli_stmt_close($updatePassword);
            }
        }
    }
}

$dashboardPath = app_dashboard_path($currentUser["role"]);
$memberSince = isset($currentUser["created_at"]) ? date("M d, Y", strtotime($currentUser["created_at"])) : "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | DCVS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="min-h-screen bg-[radial-gradient(circle_at_top_right,_rgba(16,185,129,0.12),_transparent_28%),linear-gradient(180deg,_#f8fafc_0%,_#edf2f7_100%)]">
        <div class="mx-auto max-w-6xl px-6 py-8 lg:px-8">
            <?php if ($pageWarning !== ""): ?>
                <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><?= e($pageWarning) ?></div>
            <?php endif; ?>

            <div class="rounded-[2rem] bg-slate-950 px-8 py-8 text-white shadow-xl shadow-slate-300/40">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-300">Account center</p>
                        <h1 class="mt-3 text-3xl font-semibold tracking-tight">Profile and security settings</h1>
                        <p class="mt-3 max-w-2xl text-sm text-slate-300">Keep your account details current, protect your login, and move back into your workspace when you are done.</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="<?= e($dashboardPath) ?>" class="rounded-2xl border border-white/15 px-5 py-3 text-sm font-medium text-white transition hover:bg-white/10">Back to dashboard</a>
                        <a href="../auth/logout.php" class="rounded-2xl bg-emerald-400 px-5 py-3 text-sm font-medium text-slate-950 transition hover:bg-emerald-300">Logout</a>
                    </div>
                </div>
            </div>

            <?php if ($message !== ""): ?>
                <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= e($message) ?></div>
            <?php endif; ?>
            <?php if ($error !== ""): ?>
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="mt-8 grid gap-6 lg:grid-cols-[0.85fr,1.15fr]">
                <aside class="space-y-6">
                    <div class="rounded-[2rem] bg-white p-6 shadow-md shadow-slate-200">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm text-slate-500">Signed in as</p>
                                <h2 class="mt-1 text-2xl font-semibold text-slate-900"><?= e($currentUser["name"]) ?></h2>
                            </div>
                            <span class="rounded-full <?= $currentUser["role"] === "admin" ? "bg-sky-100 text-sky-700" : "bg-emerald-100 text-emerald-700" ?> px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em]"><?= e($currentUser["role"]) ?></span>
                        </div>
                        <div class="mt-6 space-y-4 text-sm">
                            <div class="rounded-2xl border border-slate-200 px-4 py-4">
                                <p class="text-slate-500">Email address</p>
                                <p class="mt-1 font-medium text-slate-900"><?= e($currentUser["email"]) ?></p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 px-4 py-4">
                                <p class="text-slate-500">Member since</p>
                                <p class="mt-1 font-medium text-slate-900"><?= e($memberSince) ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-[2rem] bg-white p-6 shadow-md shadow-slate-200">
                        <p class="text-sm font-medium uppercase tracking-[0.18em] text-emerald-600">Quick tips</p>
                        <div class="mt-4 space-y-3 text-sm text-slate-600">
                            <div class="rounded-2xl bg-slate-50 px-4 py-4">Use a real email address so password resets and admin communication stay reliable.</div>
                            <div class="rounded-2xl bg-slate-50 px-4 py-4">Change the default admin password after setup if this system will be used in production.</div>
                        </div>
                    </div>
                </aside>

                <main class="space-y-6">
                    <section class="rounded-[2rem] bg-white p-6 shadow-md shadow-slate-200">
                        <div class="mb-6 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium uppercase tracking-[0.18em] text-emerald-600">Profile details</p>
                                <h2 class="mt-2 text-2xl font-semibold text-slate-900">Update your personal information</h2>
                            </div>
                            <?php if ($activeTab === "profile"): ?>
                                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Active</span>
                            <?php endif; ?>
                        </div>
                        <form method="post" class="space-y-5">
                            <input type="hidden" name="form_action" value="profile">
                            <div class="grid gap-5 md:grid-cols-2">
                                <div>
                                    <label for="name" class="mb-2 block text-sm font-medium text-slate-700">Full name</label>
                                    <input id="name" type="text" name="name" value="<?= e($currentUser["name"]) ?>" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                                </div>
                                <div>
                                    <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email address</label>
                                    <input id="email" type="email" name="email" value="<?= e($currentUser["email"]) ?>" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                                </div>
                            </div>
                            <button type="submit" class="rounded-2xl bg-slate-950 px-6 py-3 font-medium text-white transition hover:bg-slate-800">Save profile changes</button>
                        </form>
                    </section>

                    <section class="rounded-[2rem] bg-white p-6 shadow-md shadow-slate-200">
                        <div class="mb-6 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium uppercase tracking-[0.18em] text-emerald-600">Security</p>
                                <h2 class="mt-2 text-2xl font-semibold text-slate-900">Change your password</h2>
                            </div>
                            <?php if ($activeTab === "security"): ?>
                                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">Review</span>
                            <?php endif; ?>
                        </div>
                        <form method="post" class="space-y-5">
                            <input type="hidden" name="form_action" value="password">
                            <div>
                                <div class="mb-2 flex items-center justify-between gap-3">
                                    <label for="current_password" class="block text-sm font-medium text-slate-700">Current password</label>
                                    <button type="button" data-toggle-password data-target="current_password" class="text-sm font-medium text-emerald-700 transition hover:text-emerald-600">Show</button>
                                </div>
                                <input id="current_password" type="password" name="current_password" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                            </div>
                            <div class="grid gap-5 md:grid-cols-2">
                                <div>
                                    <div class="mb-2 flex items-center justify-between gap-3">
                                        <label for="new_password" class="block text-sm font-medium text-slate-700">New password</label>
                                        <button type="button" data-toggle-password data-target="new_password" class="text-sm font-medium text-emerald-700 transition hover:text-emerald-600">Show</button>
                                    </div>
                                    <input id="new_password" type="password" name="new_password" minlength="6" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                                </div>
                                <div>
                                    <div class="mb-2 flex items-center justify-between gap-3">
                                        <label for="confirm_password" class="block text-sm font-medium text-slate-700">Confirm new password</label>
                                        <button type="button" data-toggle-password data-target="confirm_password" class="text-sm font-medium text-emerald-700 transition hover:text-emerald-600">Show</button>
                                    </div>
                                    <input id="confirm_password" type="password" name="confirm_password" minlength="6" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                                </div>
                            </div>
                            <button type="submit" class="rounded-2xl bg-emerald-500 px-6 py-3 font-medium text-white transition hover:bg-emerald-600">Update password</button>
                        </form>
                    </section>
                </main>
            </div>
        </div>
    </div>
    <script>
        document.querySelectorAll("[data-toggle-password]").forEach((button) => {
            button.addEventListener("click", () => {
                const input = document.getElementById(button.dataset.target);

                if (!input) {
                    return;
                }

                const isPassword = input.type === "password";
                input.type = isPassword ? "text" : "password";
                button.textContent = isPassword ? "Hide" : "Show";
            });
        });
    </script>
</body>
</html>
