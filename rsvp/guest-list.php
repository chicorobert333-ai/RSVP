<?php
declare(strict_types=1);

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

$wedding = require __DIR__ . '/config/wedding.php';
$musicPath = implode('/', array_map('rawurlencode', explode('/', $wedding['music']['file'])));

function escapeGuestListHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$guestNames = [];
$tableGroups = [];

$loadError = '';

try {
    require_once __DIR__ . '/config/database.php';
    $pdo = connectToDatabase();
    $query = $pdo->query(
        "SELECT invited.guest_name,
                invited.table_name,
                invited.seat_number
         FROM invited_guests AS invited
         WHERE invited.guest_name IS NOT NULL AND invited.guest_name <> ''

         UNION ALL

         SELECT invited.companion_name AS guest_name,
                invited.table_name,
                invited.seat_number
         FROM invited_guests AS invited
         INNER JOIN rsvps ON rsvps.id = invited.rsvp_id
         WHERE invited.companion_name IS NOT NULL
           AND rsvps.attendance = 'accepts'
           AND rsvps.approval_status = 'accepted'
         ORDER BY LOWER(guest_name) ASC, guest_name ASC"
    );
    $guestNames = $query->fetchAll();
    foreach ($guestNames as $guest) {
        $tableName = trim((string) ($guest['table_name'] ?? '')) ?: 'TABLE';
        $seatNumber = (int) ($guest['seat_number'] ?? 0);
        $tableGroups[$tableName][$seatNumber][] = $guest['guest_name'];
    }
    ksort($tableGroups, SORT_NATURAL);
    foreach ($tableGroups as &$seats) {
        ksort($seats, SORT_NUMERIC);
    }
    unset($seats);
} catch (Throwable $exception) {
    error_log('Public guest list load error: ' . $exception->getMessage());
    $loadError = 'The accepted guest list is temporarily unavailable. Please try again later.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#f5eee2">
    <title>Guest List — Karl &amp; Princess</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Dancing+Script:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
    <link rel="stylesheet" href="admin/admin.css?v=<?= (int) filemtime(__DIR__ . '/admin/admin.css') ?>">
    <script src="assets/music.js?v=<?= (int) filemtime(__DIR__ . '/assets/music.js') ?>" defer></script>
</head>
<body class="admin-page public-guest-list-page">
    <main class="public-guest-list-shell">
        <section class="public-guest-list" aria-labelledby="guest-list-title">
            <h1 id="guest-list-title">Guest List</h1>
            <div class="public-guest-list-content">
                <?php if ($loadError !== ''): ?>
                    <p class="admin-empty" role="alert"><?= escapeGuestListHtml($loadError) ?></p>
                <?php elseif ($tableGroups === []): ?>
                    <p class="admin-empty">Approved guest names will appear here after the couple accepts their RSVPs.</p>
                <?php else: ?>
                    <p class="public-guest-list-count"><?= count($guestNames) ?> guests</p>
                    <div class="seating-chart">
                        <?php foreach ($tableGroups as $tableName => $seats): ?>
                    <section class="table-group">
                        <h2><?= escapeGuestListHtml($tableName) ?></h2>
                        <div class="seat-grid">
                            <?php foreach ($seats as $seatNumber => $names): ?>
                                <article class="seat-card">
                                    <?php foreach ($names as $name): ?>
                                        <p><?= escapeGuestListHtml($name) ?></p>
                                    <?php endforeach; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <p class="public-guest-list-back"><a href="./">← BACK TO THE INVITATION</a></p>
    </main>
    <div class="wedding-music-control">
        <button class="music-disc" id="music-disc" type="button" aria-pressed="false" aria-label="Play the wedding song">
            <span class="music-disc-label" aria-hidden="true">♡</span>
        </button>
        <span class="wedding-music-caption"><?= escapeGuestListHtml($wedding['music']['title']) ?></span>
        <span class="music-playback-status" id="music-playback-status" role="status" aria-live="polite" hidden></span>
    </div>
    <audio id="wedding-music" src="<?= escapeGuestListHtml($musicPath) ?>" preload="none" playsinline loop></audio>
</body>
</html>
