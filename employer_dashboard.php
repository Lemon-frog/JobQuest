<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$user = require_auth('employer');
$validStatuses = ['Pending', 'Under Review', 'Hired'];

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    logout_user();
    set_flash('success', 'You have been logged out.');
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update_status') {
    header('Content-Type: application/json');

    try {
        $applicationId = filter_input(INPUT_POST, 'application_id', FILTER_VALIDATE_INT);
        $status = trim((string) ($_POST['status'] ?? ''));

        if (!$applicationId || !in_array($status, $validStatuses, true)) {
            throw new RuntimeException('Invalid request payload.');
        }

        $updated = update_application_status($pdo, (int) $user['id'], $applicationId, $status);

        if (!$updated) {
            throw new RuntimeException('Application not found or update not permitted.');
        }

        echo json_encode([
            'success' => true,
            'message' => 'Status updated successfully.',
        ]);
    } catch (Throwable $throwable) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $throwable->getMessage(),
        ]);
    }

    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $skills = trim((string) ($_POST['skills'] ?? ''));
    $salary = trim((string) ($_POST['salary'] ?? ''));

    try {
        if ($title === '' || $description === '' || $skills === '' || $salary === '') {
            throw new RuntimeException('Title, description, skills, and salary are required.');
        }

        if (strlen($title) > 150) {
            throw new RuntimeException('Title must be 150 characters or fewer.');
        }

        create_job($pdo, (int) $user['id'], $title, $description, $skills, $salary);
        set_flash('success', 'Job posted successfully.');
    } catch (Throwable $throwable) {
        set_flash('error', $throwable->getMessage());
    }

    redirect('employer_dashboard.php');
}

$applications = fetch_employer_applications($pdo, (int) $user['id']);
$jobCount = count_employer_jobs($pdo, (int) $user['id']);
$applicationCount = count_employer_applications($pdo, (int) $user['id']);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobQuest | Employer Dashboard</title>
    <link rel="stylesheet" href="<?= e(app_url('style.css')); ?>">
</head>
<body class="dashboard-page dashboard-page-employer" data-app-base-url="<?= e(app_url()); ?>">
    <div class="dashboard-backdrop"></div>
    <div class="page-shell">
        <header class="dashboard-header">
            <a href="<?= e(app_url('employer_dashboard.php')); ?>" class="brand">
                <img src="<?= e(app_url('log.png')); ?>" alt="JobQuest logo" class="brand-logo">
                <div>
                    <span class="brand-kicker">Employer Console</span>
                    <h1>JobQuest</h1>
                </div>
            </a>
            <div class="dashboard-header-actions">
                <div class="user-chip">
                    <strong><?= e($user['name']); ?></strong>
                    <span><?= e($user['email']); ?></span>
                </div>
                <a href="<?= e(app_url('employer_dashboard.php?logout=1')); ?>" class="btn btn-secondary">Logout</a>
            </div>
        </header>

        <main class="page-content">
            <section class="hero-panel">
                <div>
                    <span class="eyebrow">Employer Dashboard</span>
                    <h2>Publish openings and review applicants without leaving the page.</h2>
                    <p class="muted-copy">Status updates are saved asynchronously so your review workflow stays fast and uninterrupted.</p>
                </div>
                <div class="hero-metrics">
                    <div class="metric-card">
                        <span class="metric-label">Jobs Posted</span>
                        <strong><?= $jobCount; ?></strong>
                        <span class="metric-subtle">active posts under your account</span>
                    </div>
                    <div class="metric-card">
                        <span class="metric-label">Applications</span>
                        <strong><?= $applicationCount; ?></strong>
                        <span class="metric-subtle">candidates currently in review</span>
                    </div>
                </div>
            </section>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']); ?>"><?= e($flash['message']); ?></div>
            <?php endif; ?>

            <div class="dashboard-grid">
                <section class="panel">
                    <div class="panel-heading">
                        <div>
                            <span class="eyebrow">Post Job</span>
                            <h3>Create a new listing</h3>
                        </div>
                    </div>
                    <form action="<?= e(app_url('employer_dashboard.php')); ?>" method="post" class="stack-form" id="post-job-form" novalidate>
                        <label for="title">Title</label>
                        <input type="text" id="title" name="title" maxlength="150" required>

                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="6" required></textarea>

                        <label for="skills">Skills</label>
                        <input type="text" id="skills" name="skills" required>

                        <label for="salary">Salary</label>
                        <input type="text" id="salary" name="salary" required>

                        <button type="submit" class="btn btn-primary">Post Job</button>
                    </form>
                </section>

                <section class="panel panel-wide">
                    <div class="panel-heading">
                        <div>
                            <span class="eyebrow">Applicant Review</span>
                            <h3>Manage candidate status</h3>
                        </div>
                    </div>
                    <div class="table-shell">
                        <table>
                            <thead>
                                <tr>
                                    <th>Applicant</th>
                                    <th>Job</th>
                                    <th>Applied</th>
                                    <th>Resume</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($applications): ?>
                                    <?php foreach ($applications as $application): ?>
                                        <tr>
                                            <td>
                                                <strong><?= e($application['applicant_name']); ?></strong>
                                                <span class="table-subtle"><?= e($application['applicant_email']); ?></span>
                                            </td>
                                            <td><?= e($application['job_title']); ?></td>
                                            <td><?= e(date('M d, Y', strtotime((string) $application['applied_at']))); ?></td>
                                            <td>
                                                <?php if (!empty($application['resume_path'])): ?>
                                                    <a href="<?= e(app_url($application['resume_path'])); ?>" target="_blank" rel="noopener">View PDF</a>
                                                <?php else: ?>
                                                    <span class="table-subtle">No resume uploaded</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <select
                                                    class="status-select"
                                                    data-status-select
                                                    data-application-id="<?= (int) $application['id']; ?>"
                                                    data-update-url="<?= e(app_url('employer_dashboard.php?action=update_status')); ?>"
                                                >
                                                    <?php foreach ($validStatuses as $status): ?>
                                                        <option value="<?= e($status); ?>" <?= $application['status'] === $status ? 'selected' : ''; ?>>
                                                            <?= e($status); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="empty-table">No applications yet. Candidates will appear here after they apply.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script src="<?= e(app_url('app.js')); ?>"></script>
</body>
</html>
