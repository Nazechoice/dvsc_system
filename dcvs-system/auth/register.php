<?php
require_once __DIR__ . "/../config/app.php";

if (isset($_SESSION["user_id"], $_SESSION["role"])) {
    redirect_to_dashboard($_SESSION["role"]);
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
    
    if (!$check) {
        $error = "Registration is temporarily unavailable. Please confirm the database schema is installed.";
    } else {
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $error = "An account with that email already exists.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'user')");

            if (!$stmt) {
                $error = "Registration is temporarily unavailable. Please confirm the database schema is installed.";
            } else {
                mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hashedPassword);

                if (mysqli_stmt_execute($stmt)) {
                    $newUserId = (int) mysqli_insert_id($conn);
                    app_link_certificates_to_user($conn, $newUserId, $email);
                    log_activity("New user registration for {$email}");
                    mysqli_stmt_close($stmt);
                    header("Location: login.php");
                    exit();
                }

                $error = "Registration could not be completed.";
                mysqli_stmt_close($stmt);
            }
        }

        mysqli_stmt_close($check);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | DCVS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100">
    <div class="grid min-h-screen lg:grid-cols-2">
        <section class="hidden bg-white px-12 py-16 lg:flex lg:flex-col lg:justify-between">
            <div>
                <a href="../index.php" class="text-lg font-semibold text-slate-900">DCVS</a>
                <p class="mt-16 max-w-md text-sm font-medium uppercase tracking-[0.25em] text-emerald-600">New account</p>
                <h1 class="mt-4 text-5xl font-semibold tracking-tight text-slate-900">Join the certificate verification workspace.</h1>
                <p class="mt-6 max-w-xl text-lg text-slate-600">Create a user account to access your dashboard, verify records, and collaborate with administrators inside one clean system.</p>
            </div>
            <div class="rounded-3xl border border-slate-200 bg-slate-50 p-6 text-sm text-slate-500">
                Public registration creates a user account. Admin accounts can be provisioned directly in the database.
            </div>
        </section>

        <section class="flex items-center justify-center bg-slate-950 px-6 py-12">
            <div class="w-full max-w-md rounded-[2rem] bg-white p-8 shadow-md shadow-slate-950/20">
                <div class="mb-8">
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-emerald-600">Create account</p>
                    <h2 class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">Register</h2>
                    <p class="mt-2 text-sm text-slate-500">Set up your user profile to access the verification portal.</p>
                </div>

                <?php if ($error !== ""): ?>
                    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" class="space-y-5">
                    <div>
                        <label for="name" class="mb-2 block text-sm font-medium text-slate-700">Full name</label>
                        <input id="name" type="text" name="name" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                    </div>
                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email address</label>
                        <input id="email" type="email" name="email" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                    </div>
                    <div>
                        <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Password</label>
                        <input id="password" type="password" name="password" minlength="6" class="w-full rounded-2xl border border-slate-200 px-4 py-3 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" required>
                    </div>
                    <button type="submit" class="w-full rounded-2xl bg-slate-950 px-4 py-3 font-medium text-white transition hover:bg-slate-800">Create account</button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-500">
                    Already registered?
                    <a href="login.php" class="font-medium text-emerald-700 transition hover:text-emerald-600">Login</a>
                </p>
            </div>
        </section>
    </div>
</body>
</html>
