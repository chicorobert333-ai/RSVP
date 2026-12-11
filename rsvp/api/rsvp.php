<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

function characterLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Use POST to submit an RSVP.']);
}

$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 16384) {
    respond(413, ['error' => 'Your response is too large. Please shorten your message and try again.']);
}

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
    respond(400, ['error' => 'We could not read your response. Please check the form and try again.']);
}

if (trim((string) ($input['website'] ?? '')) !== '') {
    respond(400, ['error' => 'We could not submit this response. Please try again.']);
}

$wedding = require __DIR__ . '/../config/wedding.php';
$errors = [];
$guestName = is_string($input['guestName'] ?? null) ? trim($input['guestName']) : '';
$attendance = is_string($input['attendance'] ?? null) ? $input['attendance'] : '';
if (!in_array($attendance, ['accepts', 'declines'], true)) {
    $errors['attendance'] = 'Please confirm whether you can attend.';
    $attendance = 'accepts';
}
$guestCount = filter_var($input['guestCount'] ?? null, FILTER_VALIDATE_INT);
$additionalNames = $input['additionalGuestNames'] ?? [];
if ($attendance === 'declines') {
    $guestCount = 1;
    $additionalNames = [];
}
$contact = is_string($input['contact'] ?? null) ? trim($input['contact']) : '';
$message = is_string($input['message'] ?? null) ? trim($input['message']) : '';
$submissionId = is_string($input['submissionId'] ?? null) ? strtolower(trim($input['submissionId'])) : '';
$invitedGuest = false;

if ($guestName === '' || characterLength($guestName) > 120) {
    $errors['guestName'] = 'Please enter your name (up to 120 characters).';
}
if ($guestName !== '' && $attendance === 'accepts') {
    $normalizedGuestName = function_exists('mb_strtolower')
        ? mb_strtolower(preg_replace('/\s+/u', ' ', trim($guestName)) ?? '', 'UTF-8')
        : strtolower(preg_replace('/\s+/u', ' ', trim($guestName)) ?? '');
    try {
        require_once __DIR__ . '/../config/database.php';
        $inviteCheck = connectToDatabase()->prepare(
            'SELECT id, guest_name, table_name, rsvp_id FROM invited_guests
             WHERE guest_name_normalized = :guest_name_normalized'
        );
        $inviteCheck->execute(['guest_name_normalized' => $normalizedGuestName]);
        $invitedGuest = $inviteCheck->fetch();
        if ($invitedGuest === false) {
            $errors['guestName'] = 'Please enter the full name exactly as listed on your invitation.';
        }
    } catch (Throwable $exception) {
        error_log('Invited guest lookup error: ' . $exception->getMessage());
        respond(503, ['error' => 'We could not verify the invitation right now. Please try again.']);
    }
}
if ($attendance === 'accepts' && ($guestCount === false || $guestCount < 1 || $guestCount > (int) $wedding['max_guests'])) {
    $errors['guestCount'] = 'Please choose a guest count within the allowed limit.';
}
if (!is_array($additionalNames)) {
    $errors['additionalGuestNames'] = 'Please check the additional guest names.';
    $additionalNames = [];
}
$cleanAdditionalNames = [];
$namesToValidate = $attendance === 'accepts' ? $additionalNames : [];
if ($attendance === 'accepts' && count($additionalNames) !== ($guestCount === false ? 0 : max(0, $guestCount - 1))) {
    $errors['additionalGuestNames'] = 'Please enter a name for each additional guest.';
}
if ($attendance === 'accepts' && count($additionalNames) > max(0, (int) $wedding['max_guests'] - 1)) {
    $errors['additionalGuestNames'] = 'There are too many additional guest names.';
}
foreach ($namesToValidate as $name) {
    if (!is_string($name) || trim($name) === '' || characterLength(trim($name)) > 120) {
        $errors['additionalGuestNames'] = 'Each additional guest needs a name of 120 characters or fewer.';
        break;
    }
    $cleanAdditionalNames[] = trim($name);
}
if (characterLength($message) > 1000) {
    $errors['message'] = 'Please keep your message to 1,000 characters or fewer.';
}
if ($contact !== '' && characterLength($contact) > 254) {
    $errors['contact'] = 'Please enter an email or phone number under 255 characters.';
} elseif ($contact !== '' && filter_var($contact, FILTER_VALIDATE_EMAIL) === false && !preg_match('/^\+?[0-9][0-9\s().-]{5,24}$/', $contact)) {
    $errors['contact'] = 'Please enter a valid email address or phone number.';
}
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $submissionId)) {
    $errors['submissionId'] = 'Please refresh the page and submit your response again.';
}
if ($errors !== []) {
    respond(422, ['error' => 'Please review the highlighted fields.', 'fields' => $errors]);
}

$encryptionKey = getenv('APP_ENCRYPTION_KEY') ?: '';
if (!preg_match('/^[a-fA-F0-9]{64}$/', $encryptionKey)) {
    error_log('RSVP configuration error: APP_ENCRYPTION_KEY must be a 64-character hexadecimal key.');
    respond(503, ['error' => 'RSVP submissions are temporarily unavailable. Please try again later or contact the couple.']);
}

$contactCiphertext = null;
$contactNonce = null;
$contactTag = null;
if ($contact !== '') {
    $contactNonce = random_bytes(12);
    $contactCiphertext = openssl_encrypt($contact, 'aes-256-gcm', hex2bin($encryptionKey), OPENSSL_RAW_DATA, $contactNonce, $contactTag);
    if ($contactCiphertext === false) {
        error_log('RSVP encryption error: contact information could not be encrypted.');
        respond(500, ['error' => 'We could not securely process your response. Please try again.']);
    }
}

$existing = null;
try {
    require_once __DIR__ . '/../config/database.php';
    $pdo = connectToDatabase();

    $existing = $pdo->prepare('SELECT attendance FROM rsvps WHERE submission_id = :submission_id');
    if ($existing instanceof PDOStatement) {
        $existing->execute(['submission_id' => $submissionId]);
        $savedResponse = $existing->fetch();
    } else {
        $savedResponse = false;
    }
    if ($savedResponse !== false) {
        $duplicateLookup = null;
        if ($savedResponse['attendance'] === 'accepts') {
            $duplicateLookup = $pdo->prepare(
                'SELECT guest_name, table_name, seat_number FROM invited_guests WHERE rsvp_id = (
                    SELECT id FROM rsvps WHERE submission_id = :submission_id
                 )'
            );
            $duplicateLookup->execute(['submission_id' => $submissionId]);
            $duplicateInvitation = $duplicateLookup->fetch();
        }
        respond(200, [
            'success' => true,
            'attendance' => $savedResponse['attendance'],
            'guest_name' => $duplicateInvitation['guest_name'] ?? null,
            'table_name' => $duplicateInvitation['table_name'] ?? null,
            'seat_number' => isset($duplicateInvitation['seat_number']) ? (int) $duplicateInvitation['seat_number'] : null,
            'duplicate' => true,
        ]);
    }

    $pdo->beginTransaction();
    $insert = $pdo->prepare(
        'INSERT INTO rsvps (
            submission_id, guest_name, attendance, approval_status, guest_count, additional_guest_names,
            message, contact_ciphertext, contact_nonce, contact_tag
        ) VALUES (
            :submission_id, :guest_name, :attendance, :approval_status, :guest_count, :additional_guest_names,
            :message, :contact_ciphertext, :contact_nonce, :contact_tag
        )'
    );
    $insert->execute([
        'submission_id' => $submissionId,
        'guest_name' => $guestName,
        'attendance' => $attendance,
        'approval_status' => 'pending',
        'guest_count' => $guestCount,
        'additional_guest_names' => $cleanAdditionalNames === [] ? null : json_encode($cleanAdditionalNames, JSON_UNESCAPED_UNICODE),
        'message' => $message === '' ? null : $message,
        'contact_ciphertext' => $contactCiphertext,
        'contact_nonce' => $contactNonce,
        'contact_tag' => $contactTag,
    ]);

    if ($attendance === 'accepts') {
        $rsvpId = (int) $pdo->lastInsertId();
        $insertGuest = $pdo->prepare(
            'INSERT INTO rsvp_guests (rsvp_id, guest_position, guest_name, approval_status)
             VALUES (:rsvp_id, :guest_position, :guest_name, :approval_status)'
        );
        foreach (array_merge([$guestName], $cleanAdditionalNames) as $position => $name) {
            $insertGuest->execute([
                'rsvp_id' => $rsvpId,
                'guest_position' => $position,
                'guest_name' => $name,
                'approval_status' => 'pending',
            ]);
        }

        $invitedLookup = $pdo->prepare(
            'SELECT id, guest_name, table_name, seat_number FROM invited_guests
             WHERE guest_name_normalized = :guest_name_normalized'
        );
        $invitedLookup->execute([
            'guest_name_normalized' => function_exists('mb_strtolower')
                ? mb_strtolower(preg_replace('/\s+/u', ' ', trim($guestName)) ?? '', 'UTF-8')
                : strtolower(preg_replace('/\s+/u', ' ', trim($guestName)) ?? ''),
        ]);
        $invitedRecord = $invitedLookup->fetch();
        if ($invitedRecord === false) {
            throw new RuntimeException('The guest name could not be matched to the invitation.');
        }

        $bindCompanion = $pdo->prepare(
            'UPDATE invited_guests
             SET rsvp_id = :rsvp_id, companion_name = :companion_name
             WHERE id = :invited_guest_id'
        );
        $bindCompanion->execute([
            'rsvp_id' => $rsvpId,
            'invited_guest_id' => (int) $invitedRecord['id'],
            'companion_name' => $cleanAdditionalNames[0] ?? null,
        ]);
    }

    $pdo->commit();
    if ($attendance === 'accepts') {
        respond(201, [
            'success' => true,
            'status' => 'pending',
            'guest_name' => $guestName,
            'table_name' => $invitedRecord['table_name'] ?? null,
            'seat_number' => isset($invitedRecord['seat_number']) ? (int) $invitedRecord['seat_number'] : null,
        ]);
    }
    respond(201, ['success' => true, 'status' => 'pending']);
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($exception->getCode() === '23000') {
        $existing->execute(['submission_id' => $submissionId]);
        $savedResponse = $existing->fetch();
        if ($savedResponse !== false) {
            respond(200, ['success' => true, 'attendance' => $savedResponse['attendance'], 'duplicate' => true]);
        }
    }
    error_log('RSVP database error: ' . $exception->getMessage());
    respond(503, ['error' => 'We could not save your response right now. Make sure the individual guest approval migration has been applied, then try again.']);
} catch (RuntimeException $exception) {
    error_log('RSVP configuration error: ' . $exception->getMessage());
    respond(503, ['error' => 'RSVP submissions are temporarily unavailable. Please try again later or contact the couple.']);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('RSVP processing error: ' . $exception->getMessage());
    respond(500, ['error' => 'We could not process your response right now. Please try again.']);
}
