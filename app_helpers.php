<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/id_utils.php';

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function ensureCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfInput(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(ensureCsrfToken()) . '">';
}

function verifyCsrfTokenFromRequest(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function setFlashMessage(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function consumeFlashMessages(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);

    return is_array($messages) ? $messages : [];
}

function redirectTo(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function normalizeEmail(string $email): string
{
    return strtolower(trim($email));
}

function normalizeText(string $value): string
{
    return trim(preg_replace('/\s+/', ' ', $value));
}

function isPasswordHash(string $value): bool
{
    $info = password_get_info($value);

    return !empty($info['algo']);
}

function verifyStoredPassword(string $plainPassword, $storedPassword): bool
{
    if (!is_string($storedPassword) || $storedPassword === '') {
        return false;
    }

    if (isPasswordHash($storedPassword)) {
        return password_verify($plainPassword, $storedPassword);
    }

    return hash_equals($storedPassword, $plainPassword);
}

function hashPasswordForStorage(string $plainPassword): string
{
    return password_hash($plainPassword, PASSWORD_BCRYPT);
}

function shouldUpgradeStoredPassword($storedPassword): bool
{
    if (!is_string($storedPassword) || $storedPassword === '') {
        return true;
    }

    if (!isPasswordHash($storedPassword)) {
        return true;
    }

    return password_needs_rehash($storedPassword, PASSWORD_BCRYPT);
}

function mongoDateToString($value, string $format = 'Y-m-d'): string
{
    if ($value instanceof MongoDB\BSON\UTCDateTime) {
        return $value->toDateTime()->format($format);
    }

    if ($value instanceof DateTimeInterface) {
        return $value->format($format);
    }

    return $value ? (string) $value : '-';
}

function mongoNumericToFloat($value): float
{
    if (class_exists('MongoDB\\BSON\\Decimal128') && $value instanceof MongoDB\BSON\Decimal128) {
        return (float) (string) $value;
    }

    if (class_exists('MongoDB\\BSON\\Int32') && $value instanceof MongoDB\BSON\Int32) {
        return (float) $value->getValue();
    }

    if (class_exists('MongoDB\\BSON\\Int64') && $value instanceof MongoDB\BSON\Int64) {
        return (float) $value->getValue();
    }

    return (float) $value;
}

function formatCurrency($amount): string
{
    return '&#8377;' . number_format(mongoNumericToFloat($amount), 2);
}

function shortMongoId($value): string
{
    $stringValue = (string) $value;

    return strlen($stringValue) > 5 ? substr($stringValue, -5) : $stringValue;
}

function normalizedRentalStatus($status): string
{
    $normalized = strtolower(trim((string) $status));

    if ($normalized === 'canceled') {
        return 'cancelled';
    }

    return $normalized !== '' ? $normalized : 'unknown';
}

function fetchDocumentsByIds(MongoDB\Driver\Manager $manager, string $namespace, array $ids): array
{
    $normalized = [];

    foreach ($ids as $id) {
        $mongoId = toFlexibleMongoId($id);
        if ($mongoId !== null) {
            $normalized[(string) $mongoId] = $mongoId;
        }
    }

    if (empty($normalized)) {
        return [];
    }

    $query = new MongoDB\Driver\Query([
        '_id' => ['$in' => array_values($normalized)],
    ]);

    $documents = [];
    foreach ($manager->executeQuery($namespace, $query) as $document) {
        $documents[(string) $document->_id] = $document;
    }

    return $documents;
}

function validateImageUpload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [true, null];
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return [false, 'Photo upload failed.'];
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return [false, 'Photo must be 5 MB or smaller.'];
    }

    $tmpName = $file['tmp_name'] ?? '';
    $mimeType = '';

    if (function_exists('finfo_open') && is_file($tmpName)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mimeType = (string) finfo_file($finfo, $tmpName);
            finfo_close($finfo);
        }
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    if (!isset($allowedTypes[$mimeType])) {
        return [false, 'Photo must be a JPG, PNG, WEBP, or GIF image.'];
    }

    return [true, $allowedTypes[$mimeType]];
}

function storeUploadedImage(array $file, string $directory = 'uploads'): array
{
    [$isValid, $extensionOrError] = validateImageUpload($file);
    if (!$isValid) {
        return [false, null, $extensionOrError];
    }

    if ($extensionOrError === null) {
        return [true, null, null];
    }

    $targetDirectory = __DIR__ . DIRECTORY_SEPARATOR . trim($directory, '\\/');
    if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0777, true) && !is_dir($targetDirectory)) {
        return [false, null, 'Unable to create the upload folder.'];
    }

    $filename = 'car_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extensionOrError;
    $targetPath = $targetDirectory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return [false, null, 'Unable to save the uploaded photo.'];
    }

    return [true, trim($directory, '\\/') . '/' . $filename, null];
}
