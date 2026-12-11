<?php
declare(strict_types=1);

$wedding = require __DIR__ . '/config/wedding.php';
$coupleText = $wedding['names']['first'] . ' & ' . $wedding['names']['second'];
$coupleEscaped = htmlspecialchars($coupleText, ENT_QUOTES, 'UTF-8');
$coupleDisplay = htmlspecialchars($wedding['names']['first'], ENT_QUOTES, 'UTF-8')
    . ' <span>&amp;</span> '
    . htmlspecialchars($wedding['names']['second'], ENT_QUOTES, 'UTF-8');
$musicPath = implode('/', array_map('rawurlencode', explode('/', $wedding['music']['file'])));
$weddingDate = new DateTimeImmutable($wedding['date']);
$weddingMonthStart = $weddingDate->modify('first day of this month');
$saveDateDayOffset = (int) $weddingMonthStart->format('w');
$saveDateDayCount = (int) $weddingDate->format('t');
$weddingDayNumber = (int) $weddingDate->format('j');
$wedding['couple'] = $coupleText;
$mapsDirectionsUrl = static function (string $destination): string {
    if (trim($destination) === '') {
        return '';
    }
    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode(trim($destination))
        . '&travelmode=driving';
};
$locationMapUrl = $mapsDirectionsUrl($wedding['location_map_destination']);
$ceremonyMapUrl = $mapsDirectionsUrl(
    $wedding['ceremony_venue'] . ', ' . $wedding['ceremony_address']
);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5eee2">
    <meta name="description" content="A digital wedding invitation for <?= $coupleEscaped ?>.">
    <title><?= $coupleEscaped ?> — Wedding Invitation</title>
    <link rel="preload" as="image" href="image/first.jpg" fetchpriority="high">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Dancing+Script:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css?v=<?= (int) filemtime(__DIR__ . '/assets/styles.css') ?>-tv-screen-fill">
    <script>
        window.WEDDING = <?= json_encode($wedding, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="assets/music.js?v=<?= (int) filemtime(__DIR__ . '/assets/music.js') ?>" defer></script>
    <script src="assets/app.js?v=<?= (int) filemtime(__DIR__ . '/assets/app.js') ?>" defer></script>
</head>
<body>
    <div class="sky-wash" aria-hidden="true"></div>
    <div class="page-florals page-florals--left" aria-hidden="true">
        <svg viewBox="0 0 170 290" role="presentation">
            <path d="M22 281C70 206 57 115 148 15" class="stem"/>
            <path d="M64 206C24 208 13 183 15 158 45 159 64 176 64 206Z" class="leaf"/>
            <path d="M78 161C119 161 138 139 142 112 108 114 86 130 78 161Z" class="leaf"/>
            <path d="M98 115C61 113 48 90 50 68 78 70 98 88 98 115Z" class="leaf"/>
            <g class="blossom blossom--blue"><circle cx="142" cy="38" r="13"/><circle cx="127" cy="31" r="12"/><circle cx="154" cy="22" r="12"/><circle cx="145" cy="10" r="11"/><circle cx="160" cy="43" r="11"/><circle cx="132" cy="49" r="10"/></g>
            <g class="blossom blossom--white"><circle cx="54" cy="246" r="12"/><circle cx="40" cy="239" r="11"/><circle cx="63" cy="232" r="11"/><circle cx="55" cy="221" r="10"/><circle cx="69" cy="250" r="10"/></g>
        </svg>
    </div>
    <div class="page-florals page-florals--right" aria-hidden="true">
        <svg viewBox="0 0 170 290" role="presentation">
            <path d="M148 282C100 207 113 116 22 16" class="stem"/>
            <path d="M106 207C146 209 157 184 155 159 125 160 106 177 106 207Z" class="leaf"/>
            <path d="M92 162C51 162 32 140 28 113 62 115 84 131 92 162Z" class="leaf"/>
            <path d="M72 116C109 114 122 91 120 69 92 71 72 89 72 116Z" class="leaf"/>
            <g class="blossom blossom--white"><circle cx="29" cy="39" r="13"/><circle cx="44" cy="32" r="12"/><circle cx="17" cy="23" r="12"/><circle cx="27" cy="11" r="11"/><circle cx="11" cy="44" r="11"/><circle cx="39" cy="50" r="10"/></g>
            <g class="blossom blossom--blue"><circle cx="116" cy="247" r="12"/><circle cx="130" cy="240" r="11"/><circle cx="107" cy="233" r="11"/><circle cx="115" cy="222" r="10"/><circle cx="101" cy="251" r="10"/></g>
        </svg>
    </div>

    <main class="experience" id="experience">
        <section class="screen opening-screen is-active" id="opening-screen" aria-labelledby="opening-title">
            <div class="opening-copy">
                <p class="eyebrow">A WEDDING INVITATION</p>
                <h1 class="script-title" id="opening-title"><?= $coupleEscaped ?> Day</h1>
                <p class="opening-subtitle">A little note, sealed with love</p>
                <button class="envelope-button" id="open-invitation" type="button" aria-label="Open the wedding invitation">
                    <span class="envelope" aria-hidden="true">
                        <span class="envelope-back"></span>
                        <span class="envelope-card"><span>YOU ARE INVITED</span><strong><?= $coupleEscaped ?></strong></span>
                        <span class="envelope-flap"></span>
                        <span class="envelope-fold envelope-fold--left"></span>
                        <span class="envelope-fold envelope-fold--right"></span>
                        <span class="envelope-fold envelope-fold--bottom"></span>
                        <span class="wax-seal">M <span aria-hidden="true">&amp;</span> P</span>
                    </span>
                </button>
                <p class="opening-date"><?= htmlspecialchars($wedding['date'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </section>

        <section class="screen invitation-screen" id="invitation-screen" aria-labelledby="invite-title" hidden>
            <article class="invitation-card">
                <div class="invite-cover-copy">
                    <figure class="photo-placeholder">
                        <img src="image/first.jpg" alt="Karl and Princess sharing a kiss beneath an umbrella">
                        <figcaption class="photo-caption">With love, <?= $coupleEscaped ?></figcaption>
                    </figure>
                    <div class="invite-heading-copy invite-hero">
                        <p class="eyebrow">WE’RE GETTING MARRIED</p>
                        <h2 class="script-title invite-names" id="invite-title"><?= $coupleDisplay ?></h2>
                        <div class="fine-rule"><span aria-hidden="true">♡</span></div>
                        <p class="invite-tagline"><?= htmlspecialchars($wedding['date'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
                <p class="invite-message">We would be delighted to have you join us as we celebrate the beginning of our forever.</p>

                <div class="invite-panels">
                    <div class="invite-book-group">
                        <div class="date-panel" id="date-book" role="group" tabindex="0" aria-expanded="false" aria-label="Open the wedding storybook. Press Enter or Space to open." data-current-page="-1">
                        <span class="date-book-page" aria-hidden="true"></span>
                        <span class="date-book-leaf date-book-leaf--album" data-book-page="0" hidden><img src="image/wedding-album-page-1.jpg" width="960" height="640" alt="Karl and Princess holding hands beneath umbrellas in a pine forest" loading="lazy" decoding="async"></span>
                        <span class="date-book-leaf date-book-leaf--album" data-book-page="1" hidden><img src="image/wedding-album-page-2.jpg" width="960" height="640" alt="Karl and Princess smiling at each other beneath umbrellas among the trees" loading="lazy" decoding="async"></span>
                        <span class="date-book-leaf date-book-leaf--album" data-book-page="2" hidden><img src="image/wedding-album-page-3.jpg" width="960" height="640" alt="Karl and Princess holding hands beneath umbrellas in the woods" loading="lazy" decoding="async"></span>
                        <span class="date-book-leaf date-book-leaf--album" data-book-page="3" hidden><img src="image/wedding-album-page-4.jpg" width="960" height="640" alt="Karl and Princess looking at each other outdoors" loading="lazy" decoding="async"></span>
                        <span class="date-book-leaf date-book-leaf--album" data-book-page="4" hidden><img src="image/wedding-album-page-5.jpg" width="960" height="640" alt="Karl and Princess standing together among tall pine trees" loading="lazy" decoding="async"></span>
                        <span class="date-book-leaf date-book-leaf--album" data-book-page="5" hidden><img src="image/wedding-album-page-6.jpg" width="960" height="640" alt="Karl and Princess embracing among the mountain pines" loading="lazy" decoding="async"></span>
                        <span class="date-book-leaf date-book-leaf--album" data-book-page="6" hidden><img src="image/wedding-album-page-7.jpg" width="960" height="640" alt="Karl and Princess walking hand in hand along a forest path" loading="lazy" decoding="async"></span>
                        <span class="date-book-leaf date-book-leaf--video" data-book-page="7" hidden>
                            <video controls playsinline preload="none" poster="image/first.jpg" aria-label="Wedding video of Karl and Princess">
                                <source src="assets/video/our-story-720p.mp4?v=<?= (int) filemtime(__DIR__ . '/assets/video/our-story-720p.mp4') ?>" type="video/mp4">
                                Your browser does not support HTML video.
                            </video>
                        </span>
                        <span class="date-book-cover">
                            <span class="date-book-cover-border">
                                <span class="date-book-cover-flourish" aria-hidden="true">❧</span>
                                <span class="date-book-title"><?= strtoupper($coupleEscaped) ?><br>DAY</span>
                                <span class="date-book-day"><?= htmlspecialchars($wedding['date'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="date-book-open">TAP TO OPEN</span>
                            </span>
                        </span>
                        </div>
                        <figure class="invite-memory-photo">
                            <img src="image/book-memory-6.jpg" alt="Karl and Princess embracing beneath the pine trees" loading="lazy" decoding="async">
                        </figure>
                    </div>

                    <nav class="invite-button-stack" aria-label="Invitation sections">
                        <a class="invite-badge invite-badge--flower invite-badge--details" href="#details-screen" data-screen="details-screen">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20V10m0 4c-4 0-6-2-6-5 4 0 6 2 6 5Zm0-3c0-4 2-6 5-6 0 4-2 6-5 6Z"/><path d="M8 20h8"/></svg>
                            <span>WEDDING DETAILS</span>
                            <i aria-hidden="true">♡</i>
                        </a>
                        <a class="invite-badge invite-badge--envelope invite-badge--rsvp" href="#details-rsvp" data-screen="details-screen">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="1"/><path d="m4 7 8 6 8-6"/></svg>
                            <span>KINDLY RSVP</span>
                            <i aria-hidden="true">♡</i>
                        </a>
                        <a class="invite-badge invite-badge--paper" href="admin/index.php">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/></svg>
                            <span>COUPLE RSVP MONITOR</span>
                        </a>
                        <a class="invite-badge invite-badge--flower" href="guest-list.php">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20V12m0 0c-4 0-6-2-6-5 4 0 6 2 6 5Zm0-2c0-4 2-6 5-6 0 4-2 6-5 6Z"/><path d="M8 20h8"/></svg>
                            <span>GUEST LIST</span>
                        </a>
                    </nav>
                </div>

                <div class="photo-strip">
                    <figure class="mini-photo mini-photo--bouquet"><img src="image/invitation-couple-forest.jpg" alt="Karl and Princess holding hands in a forest" loading="lazy" decoding="async"></figure>
                    <figure class="mini-photo mini-photo--shore"><img src="image/event-details-couple.jpg" alt="Karl and Princess walking beneath umbrellas on a wooded path" loading="lazy" decoding="async"></figure>
                </div>
                <footer class="invitation-footer"><span>WITH LOVE, <?= $coupleEscaped ?> ♡</span></footer>
                <a class="text-button" href="#opening-screen" data-screen="opening-screen">← BACK TO THE ENVELOPE</a>
            </article>
        </section>

        <section class="screen details-screen" id="details-screen" hidden>
            <div class="wedding-site" id="wedding-site">
                <section class="wedding-hero" id="details-hero" aria-labelledby="details-hero-title">
                    <img class="wedding-hero-image" src="image/first.jpg" alt="Karl and Princess beneath an umbrella" loading="lazy" decoding="async">
                    <div class="wedding-hero-shade" aria-hidden="true"></div>
                    <div class="wedding-hero-copy">
                        <p class="wedding-eyebrow">WE’RE GETTING MARRIED</p>
                        <h1 class="wedding-script" id="details-hero-title"><?= htmlspecialchars($wedding['names']['second'], ENT_QUOTES, 'UTF-8') ?> <span>&amp;</span> <?= htmlspecialchars($wedding['names']['first'], ENT_QUOTES, 'UTF-8') ?></h1>
                        <span class="wedding-gold-rule" aria-hidden="true">♡</span>
                        <p class="wedding-hero-date"><?= htmlspecialchars($wedding['date'], ENT_QUOTES, 'UTF-8') ?></p>
                        <a class="wedding-hero-cta" href="#details-save-date" data-screen="details-screen">WEDDING DETAILS <span aria-hidden="true">↓</span></a>
                    </div>
                    <a class="wedding-scroll-cue" href="#details-save-date" data-screen="details-screen" aria-label="Scroll to the Save the Date section"><span>SCROLL</span><i aria-hidden="true">⌄</i></a>
                </section>

                <section class="wedding-section save-date-section reveal-on-scroll" id="details-save-date" aria-labelledby="details-save-date-title">
                    <div class="save-date-layout">
                        <div class="save-date-calendar">
                            <h2 class="save-date-title" id="details-save-date-title">Save the Date</h2>
                            <p class="save-date-month"><?= htmlspecialchars($weddingDate->format('F Y'), ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="save-date-weekdays" aria-hidden="true">
                                <span>sun</span><span>mon</span><span>tue</span><span>wed</span><span>thu</span><span>fri</span><span>sat</span>
                            </div>
                            <ol class="save-date-grid" aria-label="Calendar for <?= htmlspecialchars($weddingDate->format('F Y'), ENT_QUOTES, 'UTF-8') ?>">
                                <?php for ($blankDay = 0; $blankDay < $saveDateDayOffset; $blankDay++): ?>
                                    <li class="save-date-day save-date-day--empty" aria-hidden="true"></li>
                                <?php endfor; ?>
                                <?php for ($day = 1; $day <= $saveDateDayCount; $day++):
                                    $calendarDay = $weddingDate->setDate(
                                        (int) $weddingDate->format('Y'),
                                        (int) $weddingDate->format('n'),
                                        $day
                                    );
                                    $isWeddingDay = $day === $weddingDayNumber;
                                ?>
                                    <li class="save-date-day<?= $isWeddingDay ? ' save-date-day--wedding' : '' ?>">
                                        <time datetime="<?= $calendarDay->format('Y-m-d') ?>" aria-label="<?= htmlspecialchars($calendarDay->format('F j, Y') . ($isWeddingDay ? ', wedding day' : ''), ENT_QUOTES, 'UTF-8') ?>"><?= $day ?></time>
                                    </li>
                                <?php endfor; ?>
                            </ol>
                        </div>
                        <figure class="save-date-photo">
                            <img src="image/save-the-date-couple.jpg" alt="Karl and Princess sitting together outdoors" loading="lazy" decoding="async">
                        </figure>
                    </div>
                </section>

                <section class="wedding-section countdown-section reveal-on-scroll" id="details-countdown" aria-labelledby="details-countdown-title">
                    <span class="wedding-hanging-ornament" aria-hidden="true"></span>
                    <div class="wedding-column wedding-column--left" aria-hidden="true">❧</div>
                    <div class="wedding-column wedding-column--right" aria-hidden="true">❧</div>
                    <div class="countdown-copy">
                        <p class="wedding-eyebrow">TO THE MOST SPECIAL DAY OF OUR LIVES</p>
                        <h2 class="wedding-script" id="details-countdown-title">Where love begins,<br>forever quietly unfolds.</h2>
                        <div class="wedding-countdown" aria-label="Countdown to the wedding">
                            <div><strong data-countdown="days">—</strong><span>DAYS</span></div>
                            <div><strong data-countdown="hours">—</strong><span>HOURS</span></div>
                            <div><strong data-countdown="minutes">—</strong><span>MINUTES</span></div>
                            <div><strong data-countdown="seconds">—</strong><span>SECONDS</span></div>
                        </div>
                        <p class="wedding-section-date"><?= htmlspecialchars($wedding['date'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </section>

                <section class="wedding-section story-section reveal-on-scroll" id="details-story" aria-labelledby="details-story-title">
                    <p class="wedding-eyebrow">A LOVE STORY, STILL UNFOLDING</p>
                    <h2 class="wedding-section-heading" id="details-story-title">OUR JOURNEY</h2>
                    <div class="story-layout">
                        <div class="story-copy">
                            <div class="story-chapter story-chapter--first">
                                <p class="wedding-year">A STORY IN THE MAKING</p>
                                <h3 class="wedding-script">A Chance Meeting</h3>
                                <p>Some of life’s most beautiful chapters begin with a simple hello. Every shared moment brought Karl and Princess closer to the promise of forever.</p>
                            </div>
                            <span class="wedding-gold-rule story-divider" aria-hidden="true">♡</span>
                            <div class="story-chapter story-chapter--second">
                                <p class="wedding-year">TOGETHER, EVERY STEP</p>
                                <h3 class="wedding-script">The Adventure</h3>
                                <p>Through every season, their love has grown into a journey filled with laughter, devotion, and dreams they look forward to sharing.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="wedding-section entourage-section reveal-on-scroll" aria-hidden="true"></section>

                <section class="wedding-section video-section reveal-on-scroll" id="details-video" aria-labelledby="details-video-title">
                    <p class="wedding-eyebrow">A MOMENT TO REMEMBER</p>
                    <h2 class="wedding-section-heading" id="details-video-title">OUR VIDEO</h2>
                    <figure class="video-frame">
                        <img class="video-tv-art" src="image/wedding-tv-transparent.png" alt="" aria-hidden="true" loading="lazy" decoding="async">
                        <div class="video-screen">
                            <video controls playsinline preload="none" poster="image/first.jpg" aria-label="Wedding video of Karl and Princess">
                                <source src="assets/video/our-story-720p.mp4?v=<?= (int) filemtime(__DIR__ . '/assets/video/our-story-720p.mp4') ?>" type="video/mp4">
                                Your browser does not support HTML video.
                            </video>
                        </div>
                    </figure>
                </section>

                <section class="wedding-section event-section reveal-on-scroll" id="details-event" aria-labelledby="details-event-title">
                    <p class="wedding-eyebrow">LET’S CELEBRATE</p>
                    <h2 class="wedding-section-heading" id="details-event-title">EVENT DETAILS</h2>
                    <div class="event-layout">
                        <div class="event-columns">
                            <article class="event-card">
                                <figure class="event-photo">
                                    <img src="image/journey-background.jpg" alt="Karl and Princess walking together among tall trees" loading="lazy" decoding="async">
                                </figure>
                                <span class="event-icon" aria-hidden="true">♧</span>
                                <h3 class="wedding-script">Wedding Locations</h3>
                                <p class="wedding-eyebrow">DATE: <?= htmlspecialchars($wedding['date'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="event-venue">Church</p>
                                <p><?= htmlspecialchars($wedding['ceremony_venue'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="event-address">
                                    <a href="<?= htmlspecialchars($ceremonyMapUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Directions to <?= htmlspecialchars($wedding['ceremony_venue'], ENT_QUOTES, 'UTF-8') ?> in Google Maps">
                                        <?= htmlspecialchars($wedding['ceremony_address'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </p>
                                <p class="event-venue">Reception</p>
                                <p><?= htmlspecialchars($wedding['reception_venue'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="event-address">
                                    <a href="<?= htmlspecialchars($locationMapUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Directions to <?= htmlspecialchars($wedding['reception_venue'], ENT_QUOTES, 'UTF-8') ?> in Google Maps">
                                        <?= htmlspecialchars($wedding['reception_address'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </p>
                                <p class="event-time"><?= htmlspecialchars($wedding['time'], ENT_QUOTES, 'UTF-8') ?></p>
                            </article>
                        </div>
                        <figure class="event-map">
                            <a href="<?= htmlspecialchars($locationMapUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Open reception directions in Google Maps">
                                <img src="image/wedding-location-map.png" alt="Map preview, opens directions to the reception venue" loading="lazy" decoding="async">
                            </a>
                            <figcaption>DIRECTIONS TO RECEPTION</figcaption>
                        </figure>
                    </div>
                </section>

                <section class="wedding-section entourage-list-section reveal-on-scroll" id="details-entourage" aria-labelledby="details-entourage-title">
                    <p class="wedding-eyebrow">SURROUNDED BY LOVE</p>
                    <h2 class="wedding-section-heading" id="details-entourage-title">Wedding Entourage</h2>
                    <div class="entourage-grid">
                        <?php foreach ($wedding['entourage'] as $role): ?>
                            <article class="entourage-card<?= isset($role['groups']) ? ' entourage-card--wide' : '' ?>">
                                <h3><?= htmlspecialchars($role['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <?php if (isset($role['groups'])): ?>
                                    <div class="entourage-sponsor-groups">
                                        <?php foreach ($role['groups'] as $group): ?>
                                            <section class="entourage-sponsor-group" aria-labelledby="entourage-group-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $group['title'])), ENT_QUOTES, 'UTF-8') ?>">
                                                <h4 id="entourage-group-<?= htmlspecialchars(strtolower(str_replace(' ', '-', $group['title'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($group['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                                                <ol>
                                                    <?php foreach ($group['members'] as $member): ?>
                                                        <li><?= htmlspecialchars($member, ENT_QUOTES, 'UTF-8') ?></li>
                                                    <?php endforeach; ?>
                                                </ol>
                                            </section>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <ol>
                                        <?php foreach ($role['members'] as $member): ?>
                                            <li><?= htmlspecialchars($member, ENT_QUOTES, 'UTF-8') ?></li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="wedding-section rsvp-section reveal-on-scroll" id="details-rsvp" aria-labelledby="details-rsvp-title">
                    <div class="rsvp-arch">
                        <p class="wedding-eyebrow">KINDLY RESPOND</p>
                        <h2 class="wedding-script" id="details-rsvp-title">RSVP</h2>
                        <p class="rsvp-intro">We look forward to celebrating with you.</p>
                        <form id="rsvp-form" novalidate>
                            <div class="form-grid">
                                <div class="form-field form-field--wide guest-name-autocomplete">
                                    <label for="guest-name-input">Full Name <span aria-hidden="true">*</span></label>
                                    <input id="guest-name-input" name="guestName" type="text" autocomplete="off" maxlength="120" role="combobox" aria-expanded="false" aria-controls="guest-name-suggestions" aria-autocomplete="list" required>
                                    <div class="guest-name-suggestions" id="guest-name-suggestions" role="listbox" hidden></div>
                                    <small class="field-error" data-error-for="guestName"></small>
                                </div>
                                <div class="guest-seat-details" id="guest-seat-details" hidden aria-live="polite">
                                    <span class="guest-seat-table"></span>
                                </div>
                                <label class="form-field form-field--wide">Attendance Confirmation <span aria-hidden="true">*</span>
                                    <select name="attendance" required>
                                        <option value="">Please select</option>
                                        <option value="accepts">Joyfully accepts</option>
                                        <option value="declines">Unable to attend</option>
                                    </select>
                                    <small class="field-error" data-error-for="attendance"></small>
                                </label>
                                <label class="form-field form-field--wide" id="guest-count-field">Number of Guests
                                    <input name="guestCount" type="number" min="1" max="<?= (int) $wedding['max_guests'] ?>" value="1" required>
                                    <small class="field-hint">Including yourself · maximum of 1 companion · no plus-one</small>
                                    <small class="field-error" data-error-for="guestCount"></small>
                                </label>
                                <div class="form-field form-field--wide" id="additional-guests-wrap" hidden>
                                        <span class="field-label">One companion only</span>
                                        <small class="field-hint">Choose a name from the suggestions or type another companion’s name.</small>
                                    <div id="additional-guests"></div>
                                    <small class="field-error" data-error-for="additionalGuestNames"></small>
                                </div>
                                <label class="form-field form-field--wide">Email or phone number <span class="optional">(optional)</span>
                                    <input name="contact" type="text" autocomplete="email" maxlength="254" placeholder="How can we reach you?">
                                    <small class="field-error" data-error-for="contact"></small>
                                </label>
                                <label class="form-field form-field--wide">Optional Message
                                    <textarea name="message" rows="3" maxlength="1000" placeholder="Leave a note for the couple"></textarea>
                                </label>
                            </div>
                            <label class="honeypot" aria-hidden="true">Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                            <p class="privacy-note">Your response is shared privately with the couple.</p>
                            <p class="form-status" id="form-status" role="status" aria-live="polite"></p>
                            <button class="send-rsvp-button submit-button" type="submit"><span class="submit-label">SEND RSVP</span><span class="button-spinner" aria-hidden="true"></span></button>
                        </form>
                        <div class="rsvp-success" id="rsvp-success" role="status" hidden>
                            <p class="rsvp-success-title">THANK YOU</p>
                            <p class="rsvp-success-message">Your response has been received.</p>
                            <p class="rsvp-success-welcome"></p>
                            <button type="button" class="rsvp-success-close" id="rsvp-success-close">CLOSE</button>
                        </div>
                    </div>
                </section>
                <a class="text-button" href="#invitation-screen" data-screen="invitation-screen">← BACK TO THE DATE BOOK</a>
                <footer class="wedding-footer">WITH LOVE, <?= $coupleEscaped ?> <span aria-hidden="true">♡</span></footer>
            </div>
        </section>
    </main>


    <div class="wedding-music-control">
        <button class="music-disc" id="music-disc" type="button" aria-pressed="false" aria-label="Play the wedding song">
            <span class="music-disc-label" aria-hidden="true">♡</span>
        </button>
        <span class="wedding-music-caption"><?= htmlspecialchars($wedding['music']['title'], ENT_QUOTES, 'UTF-8') ?></span>
        <span class="music-playback-status" id="music-playback-status" role="status" aria-live="polite" hidden></span>
    </div>
    <audio id="wedding-music" src="<?= htmlspecialchars($musicPath, ENT_QUOTES, 'UTF-8') ?>" preload="none" playsinline loop></audio>
</body>
</html>
