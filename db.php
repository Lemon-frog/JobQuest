<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Temporary hardcoded credentials for local XAMPP
$dbHost = '127.0.0.1';
$dbName = 'jobquest';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Database connection failed. Check that Apache/MySQL are running and that DB_HOST, DB_NAME, DB_USER, and DB_PASS are correct.');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function normalize_role(?string $role): string
{
    $role = strtolower(trim((string) $role));

    if ($role === 'student') {
        return 'applicant';
    }

    return $role;
}

function app_base_path(): string
{
    static $basePath = null;

    if ($basePath !== null) {
        return $basePath;
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $directory = str_replace('\\', '/', dirname($scriptName));
    $directory = $directory === '/' ? '' : rtrim($directory, '/.');

    $basePath = $directory;

    return $basePath;
}

function app_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $basePath = app_base_path();

    if ($path === '') {
        return $basePath === '' ? '/' : $basePath . '/';
    }

    return $basePath === '' ? '/' . $path : $basePath . '/' . $path;
}

function redirect(string $location): never
{
    $target = preg_match('#^https?://#i', $location) ? $location : app_url($location);
    header("Location: {$target}");
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_auth(?string $role = null): array
{
    $user = current_user();

    if (!$user) {
        set_flash('error', 'Please sign in to continue.');
        redirect('index.php');
    }

    if ($role !== null && normalize_role($user['role'] ?? '') !== $role) {
        set_flash('error', 'You are not authorized to access that page.');
        redirect(normalize_role($user['role'] ?? '') === 'employer' ? 'employer_dashboard.php' : 'applicant_dashboard.php');
    }

    return $user;
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

function login_user(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => normalize_role($user['role'] ?? ''),
    ];
}

function fetch_user_by_email(PDO $pdo, string $email): ?array
{
    $statement = $pdo->prepare(
        'SELECT id, name, email, password_hash, role, resume_path
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $statement->execute(['email' => $email]);
    $user = $statement->fetch();

    if (!$user) {
        return null;
    }

    $user['role'] = normalize_role($user['role'] ?? '');

    return $user;
}

function fetch_user_by_id(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare(
        'SELECT id, name, email, role, resume_path
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $statement->execute(['id' => $id]);
    $user = $statement->fetch();

    if (!$user) {
        return null;
    }

    $user['role'] = normalize_role($user['role'] ?? '');

    return $user;
}

function create_user_account(PDO $pdo, string $name, string $email, string $password, string $role): void
{
    $statement = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, resume_path)
         VALUES (:name, :email, :password_hash, :role, NULL)'
    );
    $statement->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
    ]);
}

function ensure_resume_upload_directory(): string
{
    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'resumes';

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create the resume upload directory.');
    }

    if (!is_writable($directory)) {
        throw new RuntimeException('The uploads/resumes directory is not writable.');
    }

    return $directory;
}

function handle_resume_upload(PDO $pdo, int $userId, array $file): string
{
    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($uploadError !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the server upload_max_filesize limit.',
            UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the maximum form size.',
            UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Please choose a PDF resume under 2MB.',
            UPLOAD_ERR_NO_TMP_DIR => 'PHP is missing a temporary upload directory.',
            UPLOAD_ERR_CANT_WRITE => 'PHP could not write the uploaded file to disk.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension blocked the upload.',
        ];

        throw new RuntimeException($messages[$uploadError] ?? 'Resume upload failed unexpectedly.');
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        throw new RuntimeException('Resume must be a PDF file no larger than 2MB.');
    }

    $tmpName = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpName)) {
        throw new RuntimeException('Invalid upload source detected.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($tmpName);

    if ($mimeType !== 'application/pdf') {
        throw new RuntimeException('Only PDF resumes are allowed.');
    }

    $uploadDirectory = ensure_resume_upload_directory();
    $fileName = bin2hex(random_bytes(16)) . '.pdf';
    $absolutePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
    $relativePath = 'uploads/resumes/' . $fileName;

    if (!move_uploaded_file($tmpName, $absolutePath)) {
        throw new RuntimeException('Unable to save the uploaded resume.');
    }

    $statement = $pdo->prepare(
        'UPDATE users
         SET resume_path = :resume_path
         WHERE id = :id'
    );
    $statement->execute([
        'resume_path' => $relativePath,
        'id' => $userId,
    ]);

    return $relativePath;
}

function fetch_jobs(PDO $pdo): array
{
    $statement = $pdo->prepare(
        'SELECT jobs.id, jobs.employer_id, jobs.title, jobs.description, jobs.skills, jobs.salary, jobs.date_posted, users.name AS employer_name
         FROM jobs
         INNER JOIN users ON users.id = jobs.employer_id
         ORDER BY jobs.date_posted DESC, jobs.id DESC'
    );
    $statement->execute();

    return $statement->fetchAll();
}

function fetch_applicant_applications(PDO $pdo, int $userId): array
{
    $statement = $pdo->prepare(
        'SELECT job_id, status
         FROM applications
         WHERE user_id = :user_id'
    );
    $statement->execute(['user_id' => $userId]);
    $rows = $statement->fetchAll();
    $applications = [];

    foreach ($rows as $row) {
        $applications[(int) $row['job_id']] = $row['status'];
    }

    return $applications;
}

function applicant_has_resume(PDO $pdo, int $userId): bool
{
    $statement = $pdo->prepare(
        'SELECT resume_path
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $statement->execute(['id' => $userId]);
    $resumePath = $statement->fetchColumn();

    return !empty($resumePath);
}

function create_application(PDO $pdo, int $userId, int $jobId): void
{
    $statement = $pdo->prepare(
        'INSERT INTO applications (user_id, job_id, status, applied_at)
         VALUES (:user_id, :job_id, :status, NOW())'
    );
    $statement->execute([
        'user_id' => $userId,
        'job_id' => $jobId,
        'status' => 'Pending',
    ]);
}

function create_job(PDO $pdo, int $employerId, string $title, string $description, string $skills, string $salary): void
{
    $statement = $pdo->prepare(
        'INSERT INTO jobs (employer_id, title, description, skills, salary, date_posted)
         VALUES (:employer_id, :title, :description, :skills, :salary, NOW())'
    );
    $statement->execute([
        'employer_id' => $employerId,
        'title' => $title,
        'description' => $description,
        'skills' => $skills,
        'salary' => $salary,
    ]);
}

function fetch_employer_applications(PDO $pdo, int $employerId): array
{
    $statement = $pdo->prepare(
        'SELECT
            applications.id,
            applications.status,
            applications.applied_at,
            users.name AS applicant_name,
            users.email AS applicant_email,
            users.resume_path,
            jobs.title AS job_title
         FROM applications
         INNER JOIN users ON users.id = applications.user_id
         INNER JOIN jobs ON jobs.id = applications.job_id
         WHERE jobs.employer_id = :employer_id
         ORDER BY applications.applied_at DESC, applications.id DESC'
    );
    $statement->execute(['employer_id' => $employerId]);

    return $statement->fetchAll();
}

function update_application_status(PDO $pdo, int $employerId, int $applicationId, string $status): bool
{
    $statement = $pdo->prepare(
        'UPDATE applications
         INNER JOIN jobs ON jobs.id = applications.job_id
         SET applications.status = :status
         WHERE applications.id = :application_id
           AND jobs.employer_id = :employer_id'
    );
    $statement->execute([
        'status' => $status,
        'application_id' => $applicationId,
        'employer_id' => $employerId,
    ]);

    return $statement->rowCount() > 0;
}

function count_employer_jobs(PDO $pdo, int $employerId): int
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) AS total
         FROM jobs
         WHERE employer_id = :employer_id'
    );
    $statement->execute(['employer_id' => $employerId]);
    $row = $statement->fetch();

    return (int) ($row['total'] ?? 0);
}

function count_employer_applications(PDO $pdo, int $employerId): int
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) AS total
         FROM applications
         INNER JOIN jobs ON jobs.id = applications.job_id
         WHERE jobs.employer_id = :employer_id'
    );
    $statement->execute(['employer_id' => $employerId]);
    $row = $statement->fetch();

    return (int) ($row['total'] ?? 0);
}

function count_jobs(PDO $pdo): int
{
    $statement = $pdo->prepare('SELECT COUNT(*) AS total FROM jobs');
    $statement->execute();
    $row = $statement->fetch();

    return (int) ($row['total'] ?? 0);
}

function truncate_text(string $text, int $limit = 160): string
{
    if (strlen($text) <= $limit) {
        return $text;
    }

    return rtrim(substr($text, 0, $limit - 3)) . '...';
}
