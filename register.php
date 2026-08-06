<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

if (current_user()) {
    $user = current_user();
    redirect($user['role'] === 'employer' ? 'employer_dashboard.php' : 'applicant_dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $role = trim((string) ($_POST['role'] ?? ''));

    if ($name === '' || $email === '' || $password === '' || !in_array($role, ['employer', 'applicant'], true)) {
        set_flash('error', 'Please complete every required field.');
        redirect('register.php');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Please provide a valid email address.');
        redirect('register.php');
    }

    if (strlen($password) < 8) {
        set_flash('error', 'Password must be at least 8 characters long.');
        redirect('register.php');
    }

    if (fetch_user_by_email($pdo, $email)) {
        set_flash('error', 'An account with that email already exists.');
        redirect('register.php');
    }

    try {
        create_user_account($pdo, $name, $email, $password, $role);
    } catch (PDOException $exception) {
        set_flash('error', 'Account creation failed. Please verify your database schema and try again.');
        redirect('register.php');
    }

    set_flash('success', 'Account created successfully. Sign in with your new credentials.');
    redirect('index.php');
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobQuest | Register</title>
    <link rel="stylesheet" href="<?= e(app_url('style.css')); ?>">
</head>
<body class="landing-page" data-app-base-url="<?= e(app_url()); ?>">
    <div class="landing-backdrop"></div>
    <main class="landing-shell landing-shell-register">
        <section class="landing-copy">
            <img src="<?= e(app_url('log.png')); ?>" alt="JobQuest logo" class="landing-logo">
            <span class="eyebrow">Create Account</span>
            <h1>Join the hiring workflow built for clarity and speed.</h1>
            <p class="landing-text">
                Register as an employer to post jobs and manage applicants, or as an applicant to upload your resume and apply across the board.
            </p>
        </section>

        <section class="auth-card">
            <div class="auth-card-head">
                <span class="eyebrow">Registration</span>
                <h2>Create your JobQuest account</h2>
                <p>Choose your role now. Access is enforced after sign-in.</p>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']); ?>"><?= e($flash['message']); ?></div>
            <?php endif; ?>

            <form action="<?= e(app_url('register.php')); ?>" method="post" class="stack-form">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" maxlength="120" required>

                <label for="email">Email</label>
                <input type="email" id="email" name="email" autocomplete="email" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>

                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <option value="applicant">Applicant</option>
                    <option value="employer">Employer</option>
                </select>

                <button type="submit" class="btn btn-primary btn-full">Create Account</button>
            </form>

            <div class="auth-footer">
                <p>Already have an account? <a href="<?= e(app_url('index.php')); ?>">Sign in</a></p>
            </div>
        </section>
    </main>

    <script src="<?= e(app_url('app.js')); ?>"></script>
</body>
</html>
