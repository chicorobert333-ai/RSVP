<?php
declare(strict_types=1);

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
$applicationPath = dirname(dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/admin/index.php')));
session_set_cookie_params([
    'lifetime' => 0,
    'path' => rtrim($applicationPath, '/') . '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirectToDashboard(): never
{
    header('Location: index.php', true, 303);
    exit;
}

function fetchRegisteredRsvps(PDO $pdo, string $attendance): array
{
    $query = $pdo->prepare(
        'SELECT id, guest_name, guest_count, additional_guest_names, created_at, message
         FROM rsvps
         WHERE attendance = :attendance
         ORDER BY created_at DESC, id DESC'
    );
    $query->execute(['attendance' => $attendance]);
    return $query->fetchAll();
}

function normalizeMonitorGuestName(string $name): string
{
    $normalized = preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name);
    return function_exists('mb_strtolower')
        ? mb_strtolower($normalized, 'UTF-8')
        : strtolower($normalized);
}

$adminUsername = getenv('RSVP_ADMIN_USERNAME') ?: '';
$adminPasswordHash = getenv('RSVP_ADMIN_PASSWORD_HASH') ?: '';
if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
$errorMessage = '';
$noticeMessage = is_string($_SESSION['notice'] ?? null) ? $_SESSION['notice'] : '';
unset($_SESSION['notice']);

if (isset($_SESSION['admin_authenticated'])) {
    if (time() - (int) ($_SESSION['last_activity'] ?? 0) > 1800) {
        unset($_SESSION['admin_authenticated'], $_SESSION['last_activity']);
        session_regenerate_id(true);
        $errorMessage = 'You were signed out after being inactive. Please log in again.';
    } else {
        $_SESSION['last_activity'] = time();
    }
}

$isAuthenticated = ($_SESSION['admin_authenticated'] ?? false) === true;
$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    if ($postedToken === '' || !hash_equals($csrfToken, $postedToken)) {
        $errorMessage = 'Your session expired. Please refresh the page and try again.';
    } elseif ($action === 'login') {
        $submittedUsername = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        $submittedPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($adminUsername === '' || $adminPasswordHash === '') {
            $errorMessage = 'The couple’s monitor login has not been configured on the server yet.';
        } elseif (
            hash_equals($adminUsername, $submittedUsername)
            && $submittedPassword !== ''
            && password_verify($submittedPassword, $adminPasswordHash)
        ) {
            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            $_SESSION['last_activity'] = time();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            redirectToDashboard();
        } else {
            $errorMessage = 'The username or password is incorrect.';
        }
    } elseif ($action === 'logout' && $isAuthenticated) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['notice'] = 'You have been securely logged out.';
        redirectToDashboard();
    }
}

$isAuthenticated = ($_SESSION['admin_authenticated'] ?? false) === true;
$acceptingRsvps = [];
$declinedRsvps = [];
$listedCompanionsByRsvp = [];
$unlistedCompanions = [];
$recordsAvailable = false;
if ($isAuthenticated) {
    try {
        require_once __DIR__ . '/../config/database.php';
        $pdo = connectToDatabase();
        $acceptingRsvps = fetchRegisteredRsvps($pdo, 'accepts');
        $declinedRsvps = fetchRegisteredRsvps($pdo, 'declines');
        $invitedNames = $pdo->query('SELECT guest_name_normalized FROM invited_guests')->fetchAll(PDO::FETCH_COLUMN);
        $invitedNameSet = array_fill_keys($invitedNames, true);
        foreach ($acceptingRsvps as $rsvp) {
            $companions = json_decode((string) ($rsvp['additional_guest_names'] ?? ''), true);
            if (!is_array($companions)) {
                continue;
            }
            foreach ($companions as $companion) {
                if (!is_string($companion) || trim($companion) === '') {
                    continue;
                }
                $companion = trim($companion);
                if (isset($invitedNameSet[normalizeMonitorGuestName($companion)])) {
                    $listedCompanionsByRsvp[(int) $rsvp['id']][] = $companion;
                } else {
                    $unlistedCompanions[] = [
                        'name' => $companion,
                        'inviter' => (string) $rsvp['guest_name'],
                        'created_at' => (string) $rsvp['created_at'],
                    ];
                }
            }
        }
        $recordsAvailable = true;
    } catch (Throwable $exception) {
        error_log('RSVP monitor load error: ' . $exception->getMessage());
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Couple’s RSVP Monitor</title>
    <link rel="stylesheet" href="../assets/styles.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body class="admin-page">
    <main class="admin-shell">
        <header class="admin-header">
            <p class="eyebrow">MARK &amp; PRINCESS</p>
            <h1 class="script-title">RSVP Monitor</h1>
        </header>
        <?php if ($noticeMessage !== ''): ?>
            <p class="admin-alert admin-alert--success" role="status"><?= escapeHtml($noticeMessage) ?></p>
        <?php endif; ?>
        <?php if ($errorMessage !== ''): ?>
            <p class="admin-alert admin-alert--error" role="alert"><?= escapeHtml($errorMessage) ?></p>
        <?php endif; ?>

        <?php if (!$isAuthenticated): ?>
            <section class="admin-card admin-login" aria-labelledby="login-title">
                <h2 id="login-title">Couple login</h2>
                <p>This private page is for the couple to review RSVPs.</p>
                <form method="post" class="admin-form">
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>">
                    <label>Username
                        <input name="username" type="text" autocomplete="username" maxlength="120" required>
                    </label>
                    <label>Password
                        <input name="password" type="password" autocomplete="current-password" maxlength="1024" required>
                    </label>
                    <button class="button button--blue" type="submit">LOG IN</button>
                </form>
            </section>
        <?php else: ?>
            <?php if ($recordsAvailable): ?>
                <section class="admin-card" aria-labelledby="pending-title">
                <div class="admin-section-heading">
                    <h2 id="pending-title">Joyfully Attends</h2>
                    <span class="admin-count"><?= count($acceptingRsvps) ?> RSVPs</span>
                </div>
                <?php if ($acceptingRsvps === []): ?>
                    <p class="admin-empty">No guests have confirmed they can attend.</p>
                <?php else: ?>
                    <div class="admin-list">
                        <?php foreach ($acceptingRsvps as $rsvp): ?>
                            <?php $companions = $listedCompanionsByRsvp[(int) $rsvp['id']] ?? []; ?>
                            <article class="rsvp-entry rsvp-entry--accepted">
                                <div class="rsvp-entry__details">
                                    <h3><?= escapeHtml($rsvp['guest_name']) ?></h3>
                                    <p class="rsvp-entry__date"><?= (int) $rsvp['guest_count'] ?> guest(s) · <?= escapeHtml(date('M j, Y g:i a', strtotime($rsvp['created_at']))) ?></p>
                                    <?php if (is_array($companions) && $companions !== []): ?>
                                        <p class="rsvp-entry__message">Companion: <?= escapeHtml(implode(', ', $companions)) ?></p>
                                    <?php endif; ?>
                                    <?php if (is_string($rsvp['message']) && trim($rsvp['message']) !== ''): ?>
                                        <p class="rsvp-entry__message"><?= escapeHtml($rsvp['message']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
                <section class="admin-card" aria-labelledby="unlisted-companions-title">
                    <div class="admin-section-heading">
                        <h2 id="unlisted-companions-title">Companions Not on the Guest List</h2>
                        <span class="admin-count"><?= count($unlistedCompanions) ?></span>
                    </div>
                    <?php if ($unlistedCompanions === []): ?>
                        <p class="admin-empty">No unlisted companions have been submitted.</p>
                    <?php else: ?>
                        <div class="admin-list">
                            <?php foreach ($unlistedCompanions as $companion): ?>
                                <article class="rsvp-entry">
                                    <div class="rsvp-entry__details">
                                        <h3><?= escapeHtml($companion['name']) ?></h3>
                                        <p class="rsvp-entry__date">Companion of <?= escapeHtml($companion['inviter']) ?> · <?= escapeHtml(date('M j, Y g:i a', strtotime($companion['created_at']))) ?></p>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
                <section class="admin-card" aria-labelledby="declined-title">
                    <div class="admin-section-heading">
                        <h2 id="declined-title">Unable to Attend</h2>
                        <span class="admin-count"><?= count($declinedRsvps) ?> RSVPs</span>
                    </div>
                    <?php if ($declinedRsvps === []): ?>
                        <p class="admin-empty">No guests have declined the invitation.</p>
                    <?php else: ?>
                        <div class="admin-list">
                            <?php foreach ($declinedRsvps as $rsvp): ?>
                                <article class="rsvp-entry">
                                    <div class="rsvp-entry__details">
                                        <h3><?= escapeHtml($rsvp['guest_name']) ?></h3>
                                        <p class="rsvp-entry__date"><?= escapeHtml(date('M j, Y g:i a', strtotime($rsvp['created_at']))) ?></p>
                                        <?php if (is_string($rsvp['message']) && trim($rsvp['message']) !== ''): ?>
                                            <p class="rsvp-entry__message"><?= escapeHtml($rsvp['message']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($isAuthenticated): ?>
            <form method="post" class="admin-bottom-actions">
                <input type="hidden" name="action" value="logout">
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>">
                <button class="button button--outline" type="submit">LOG OUT</button>
            </form>
        <?php endif; ?>
        <p class="admin-footer"><a href="../">← Back to the invitation</a></p>
    </main>
</body>
</html>
