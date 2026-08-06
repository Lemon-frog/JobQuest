<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    logout_user();
    set_flash('success', 'You have been logged out.');
    redirect('index.php');
}

$sessionUser = current_user();
if ($sessionUser) {
    redirect($sessionUser['role'] === 'employer' ? 'employer_dashboard.php' : 'applicant_dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $roleSelection = trim((string) ($_POST['role'] ?? 'auto'));

    if ($email === '' || $password === '') {
        set_flash('error', 'Email and password are required.');
        redirect('index.php');
    }

    $user = fetch_user_by_email($pdo, $email);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        set_flash('error', 'Invalid email or password.');
        redirect('index.php');
    }

    if ($roleSelection !== 'auto' && $roleSelection !== $user['role']) {
        set_flash('error', 'Selected role does not match this account.');
        redirect('index.php');
    }

    login_user($user);
    redirect($user['role'] === 'employer' ? 'employer_dashboard.php' : 'applicant_dashboard.php');
}

$flash = get_flash();
$jobCount = count_jobs($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobQuest | Login</title>
    <link rel="stylesheet" href="<?= e(app_url('style.css')); ?>">
</head>
<body class="landing-page" data-app-base-url="<?= e(app_url()); ?>">
    <div class="landing-backdrop"></div>
    <main class="landing-shell">
        <section class="landing-copy">
            <img src="<?= e(app_url('log.png')); ?>" alt="JobQuest logo" class="landing-logo">
            <span class="eyebrow">Recruitment Platform</span>
            <h1>Navigate your next hire or your next opportunity.</h1>
            <p class="landing-text">
                JobQuest gives employers and applicants a focused workspace for posting roles, managing resumes, and moving through the hiring funnel with speed.
            </p>
            <div class="landing-stats">
                <div class="landing-stat-card">
                    <strong><?= $jobCount; ?>+</strong>
                    <span>active opportunities ready to browse</span>
                </div>
                <div class="landing-stat-card">
                    <strong>1 platform</strong>
                    <span>for applicants and employers</span>
                </div>
            </div>
        </section>

        <section class="auth-card">
            <div class="auth-card-head">
                <span class="eyebrow">Welcome Back</span>
                <h2>Sign in to JobQuest</h2>
                <p>Role-aware login with automatic dashboard routing.</p>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']); ?>"><?= e($flash['message']); ?></div>
            <?php endif; ?>

            <form action="<?= e(app_url('index.php')); ?>" method="post" class="stack-form">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" autocomplete="email" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>

                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <option value="auto">Auto Detect</option>
                    <option value="employer">Employer</option>
                    <option value="applicant">Applicant</option>
                </select>

                <button type="submit" class="btn btn-primary btn-full">Sign In</button>
            </form>

            <div class="auth-footer">
                <p>New to JobQuest? <a href="<?= e(app_url('register.php')); ?>">Create an account</a></p>
                <p class="demo-note">Demo accounts after importing schema: `employer@jobquest.test` / `password`, `applicant@jobquest.test` / `password`.</p>
            </div>
        </section>
    </main>

    <script src="<?= e(app_url('app.js')); ?>"></script>
</body>
</html>
