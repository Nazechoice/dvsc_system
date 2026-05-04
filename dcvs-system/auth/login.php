<?php
require_once __DIR__ . "/../config/app.php";

if (isset($_SESSION["user_id"], $_SESSION["role"])) {
    redirect_to_dashboard($_SESSION["role"]);
}

$error = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = mysqli_prepare($conn, "SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1");
    $user = null;

    if (!$stmt) {
        $error = "Login is temporarily unavailable. Please confirm the database schema is installed.";
    } else {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        $passwordMatches = false;

        if ($user) {
            $passwordMatches = password_verify($password, $user["password"]) || $password === $user["password"];
        }

        if ($passwordMatches) {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["role"] = $user["role"];

            if (!password_needs_rehash($user["password"], PASSWORD_DEFAULT) && $password !== $user["password"]) {
                // Already hashed with a current algorithm.
            } elseif ($password === $user["password"]) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $update = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");

                if ($update) {
                    mysqli_stmt_bind_param($update, "si", $newHash, $user["id"]);
                    mysqli_stmt_execute($update);
                    mysqli_stmt_close($update);
                }
            }

            log_activity("Login success for {$user["email"]} as {$user["role"]}");

            if ($user["role"] === "user") {
                $notification = app_send_certificate_access_email($conn, $user);

                if (!empty($notification["message"])) {
                    app_set_flash($notification["sent"] ? "success" : "warning", $notification["message"]);
                }
            }

            redirect_to_dashboard($user["role"]);
        }

        if ($error === "") {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | DCVS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100">
    <div class="grid min-h-screen bg-[radial-gradient(circle_at_top,_rgba(16,185,129,0.12),_transparent_32%),linear-gradient(180deg,_#f8fafc_0%,_#e2e8f0_100%)] lg:grid-cols-2">
        <section class="hidden bg-slate-950 px-12 py-16 text-white lg:flex lg:flex-col lg:justify-between">
            <div>
                <a href="../index.php" class="text-lg font-semibold">DCVS</a>
                <p class="mt-16 max-w-md text-sm font-medium uppercase tracking-[0.25em] text-emerald-300">Organization access</p>
                <h1 class="mt-4 text-5xl font-semibold tracking-tight">Secure sign in for certificate operations.</h1>
                <p class="mt-6 max-w-xl text-lg text-slate-300">Manage records, review recent activity, and keep your verification workflow consistent across admin and user roles.</p>
<div class="mt-10 grid gap-4">
                    <div class="rounded-3xl border border-white/10 bg-white/5 p-5">
                        <p class="text-sm font-medium text-white">Secure access</p>
                        <p class="mt-3 text-sm text-slate-300">Enter your credentials below to access the verification portal.</p>
                    </div>
                </div>
            </div>
            <div class="rounded-3xl border border-white/10 bg-white/5 p-6 text-sm text-slate-300">
                Clean SaaS-style workspace with role-based access and fast certificate lookup.
            </div>
        </section>

        <section class="flex items-center justify-center px-6 py-12">
            <div class="w-full max-w-md rounded-[2rem] border border-white/70 bg-white/95 p-8 shadow-xl shadow-slate-300/40 backdrop-blur">
                <div class="mb-8">
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-600">Welcome back</p>
                    <h2 class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">Login to your account</h2>
                    <p class="mt-2 text-sm text-slate-500">Use your admin or user credentials to continue.</p>
                </div>

                <?php if ($error !== ""): ?>
                    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" class="space-y-5">
                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email address</label>
                        <input id="email" type="email" name="email" value="<?= e($email) ?>" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                    </div>
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                            <button type="button" data-toggle-password data-target="password" class="text-sm font-medium text-emerald-700 transition hover:text-emerald-600">Show</button>
                        </div>
                        <input id="password" type="password" name="password" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                    </div>
                    <button type="submit" class="w-full rounded-2xl bg-slate-950 px-4 py-3 font-medium text-white transition hover:bg-slate-800">Login</button>
                </form>

<div class="mt-6 rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-4 text-sm text-emerald-900 lg:hidden">
                    <p class="font-medium">Secure login</p>
                    <p class="mt-2">Use your credentials to login</p>
                </div>

                <p class="mt-6 text-center text-sm text-slate-500">
                    Need an account?
                    <a href="register.php" class="font-medium text-emerald-700 transition hover:text-emerald-600">Register</a>
                </p>
            </div>
        </section>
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
