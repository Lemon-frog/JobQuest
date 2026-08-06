<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$user = require_auth('applicant');

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    logout_user();
    set_flash('success', 'You have been logged out.');
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['upload_resume'])) {
            handle_resume_upload($pdo, (int) $user['id'], $_FILES['resume'] ?? []);
            $freshUser = fetch_user_by_id($pdo, (int) $user['id']);
            if ($freshUser) {
                login_user($freshUser);
            }
            set_flash('success', 'Resume uploaded successfully.');
        }

        if (isset($_POST['apply_job'])) {
            $jobId = filter_input(INPUT_POST, 'job_id', FILTER_VALIDATE_INT);

            if (!$jobId) {
                throw new RuntimeException('Invalid job selection.');
            }

            if (!applicant_has_resume($pdo, (int) $user['id'])) {
                throw new RuntimeException('Upload your resume before applying.');
            }

            create_application($pdo, (int) $user['id'], $jobId);
            set_flash('success', 'Application submitted successfully.');
        }
    } catch (PDOException $exception) {
        if ((int) $exception->getCode() === 23000) {
            set_flash('error', 'You have already applied to this job.');
        } else {
            set_flash('error', 'A database error occurred while processing your request.');
        }
    } catch (Throwable $throwable) {
        set_flash('error', $throwable->getMessage());
    }

    redirect('applicant_dashboard.php');
}

$user = require_auth('applicant');
$jobs = fetch_jobs($pdo);
$applicationsByJob = fetch_applicant_applications($pdo, (int) $user['id']);
$freshApplicant = fetch_user_by_id($pdo, (int) $user['id']);
$resumePath = $freshApplicant['resume_path'] ?? null;
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobQuest | Applicant Dashboard</title>
    <link rel="stylesheet" href="<?= e(app_url('style.css')); ?>">
</head>
<body class="dashboard-page dashboard-page-app" data-app-base-url="<?= e(app_url()); ?>">
    <div class="dashboard-backdrop"></div>
    <div class="page-shell">
        <header class="dashboard-header">
            <a href="<?= e(app_url('applicant_dashboard.php')); ?>" class="brand">
                <img src="<?= e(app_url('log.png')); ?>" alt="JobQuest logo" class="brand-logo">
                <div>
                    <span class="brand-kicker">Applicant Portal</span>
                    <h1>JobQuest</h1>
                </div>
            </a>
            <div class="dashboard-header-actions">
                <div class="user-chip">
                    <strong>Hello, <?= e($user['name']); ?></strong>
                    <span><?= e($user['email']); ?></span>
                </div>
                <a href="<?= e(app_url('applicant_dashboard.php?logout=1')); ?>" class="btn btn-secondary">Logout</a>
            </div>
        </header>

        <main class="page-content">
            <section class="hero-panel">
                <div>
                    <span class="eyebrow">Dashboard</span>
                    <h2>Browse roles, keep your resume current, and apply with confidence.</h2>
                    <p class="muted-copy">Search the board live by title or skills and confirm each application inside a guided modal.</p>
                </div>
                <div class="hero-metrics">
                    <div class="metric-card">
                        <span class="metric-label">Resume Status</span>
                        <strong><?= !empty($resumePath) ? 'Uploaded' : 'Missing'; ?></strong>
                        <span class="metric-subtle">PDF only, max 2MB</span>
                    </div>
                    <div class="metric-card">
                        <span class="metric-label">Applications</span>
                        <strong><?= count($applicationsByJob); ?></strong>
                        <span class="metric-subtle">tracked from this dashboard</span>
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
                            <span class="eyebrow">Resume Upload</span>
                            <h3>Submit your latest PDF</h3>
                        </div>
                    </div>
                    <form action="<?= e(app_url('applicant_dashboard.php')); ?>" method="post" enctype="multipart/form-data" class="stack-form">
                        <label for="resume">Resume File</label>
                        <input type="file" id="resume" name="resume" accept="application/pdf" required>
                        <p class="field-hint">Server-side MIME verification is enforced. Files above 2MB are rejected.</p>
                        <?php if (!empty($resumePath)): ?>
                            <p class="inline-note">Current upload: <a href="<?= e(app_url($resumePath)); ?>" target="_blank" rel="noopener">View PDF resume</a></p>
                        <?php endif; ?>
                        <button type="submit" name="upload_resume" class="btn btn-primary">Upload Resume</button>
                    </form>
                </section>

                <section class="panel panel-wide">
                    <div class="panel-heading panel-heading-stack">
                        <div>
                            <span class="eyebrow">Job Board</span>
                            <h3>Available roles</h3>
                        </div>
                        <div class="search-shell">
                            <input type="search" id="job-search" class="search-input" placeholder="Filter by title or skills">
                        </div>
                    </div>
                    <div class="job-grid" id="job-grid">
                        <?php foreach ($jobs as $job): ?>
                            <?php $applicationStatus = $applicationsByJob[(int) $job['id']] ?? null; ?>
                            <article
                                class="job-card"
                                data-job-card
                                data-job-id="<?= (int) $job['id']; ?>"
                                data-title="<?= e($job['title']); ?>"
                                data-skills="<?= e($job['skills']); ?>"
                                data-description="<?= e($job['description']); ?>"
                                data-salary="<?= e($job['salary']); ?>"
                                data-employer="<?= e($job['employer_name']); ?>"
                                data-date="<?= e(date('M d, Y', strtotime((string) $job['date_posted']))); ?>"
                            >
                                <div class="job-card-top">
                                    <span class="job-badge"><?= e($job['employer_name']); ?></span>
                                    <span class="job-date"><?= e(date('M d, Y', strtotime((string) $job['date_posted']))); ?></span>
                                </div>
                                <h4><?= e($job['title']); ?></h4>
                                <p class="job-snippet"><?= e(truncate_text($job['description'])); ?></p>
                                <div class="tag-list">
                                    <?php foreach (array_filter(array_map('trim', explode(',', $job['skills']))) as $skill): ?>
                                        <span class="tag"><?= e($skill); ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <div class="job-card-footer">
                                    <div>
                                        <span class="job-label">Salary</span>
                                        <strong><?= e($job['salary']); ?></strong>
                                    </div>
                                    <?php if ($applicationStatus): ?>
                                        <span class="status-pill"><?= e($applicationStatus); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="job-card-actions">
                                    <button type="button" class="btn btn-secondary" data-open-job-modal>View Job</button>
                                    <button type="button" class="btn btn-primary" data-open-apply-modal <?= $applicationStatus ? 'disabled' : ''; ?>>
                                        <?= $applicationStatus ? 'Applied' : 'Apply' ?>
                                    </button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p id="job-empty-state" class="empty-state hidden">No jobs match your current filter.</p>
                </section>
            </div>
        </main>
    </div>

    <div class="modal hidden" id="job-details-modal" aria-hidden="true">
        <div class="modal-dialog">
            <button type="button" class="modal-close" data-modal-close aria-label="Close modal">&times;</button>
            <span class="eyebrow">Job Details</span>
            <h3 id="modal-job-title">Job title</h3>
            <p id="modal-job-meta" class="modal-meta"></p>
            <p id="modal-job-description" class="modal-body-copy"></p>
            <div class="modal-summary">
                <div>
                    <span class="job-label">Skills</span>
                    <p id="modal-job-skills"></p>
                </div>
                <div>
                    <span class="job-label">Salary</span>
                    <p id="modal-job-salary"></p>
                </div>
            </div>
        </div>
    </div>

    <div class="modal hidden" id="apply-modal" aria-hidden="true">
        <div class="modal-dialog">
            <button type="button" class="modal-close" data-modal-close aria-label="Close modal">&times;</button>
            <span class="eyebrow">Confirm Application</span>
            <h3 id="apply-modal-title">Apply to this role</h3>
            <p class="modal-body-copy">Your stored PDF resume will be sent to the employer for review.</p>
            <form action="<?= e(app_url('applicant_dashboard.php')); ?>" method="post" class="stack-form">
                <input type="hidden" id="apply-job-id" name="job_id">
                <button type="submit" name="apply_job" class="btn btn-primary">Confirm Application</button>
            </form>
        </div>
    </div>

    <script src="<?= e(app_url('app.js')); ?>"></script>
</body>
</html>
