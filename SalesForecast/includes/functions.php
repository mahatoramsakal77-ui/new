<?php

// =====================================================
// Common Helper Functions
// =====================================================

/**
 * Safely escape a string for HTML output.
 */
function e($string)
{
    return htmlspecialchars($string ?? "", ENT_QUOTES, "UTF-8");
}

/**
 * Format a number as currency (Rs. 1,234.00)
 */
function formatCurrency($amount, $symbol = "Rs.")
{
    return $symbol . " " . number_format((float) $amount, 2);
}

/**
 * Format a date into a readable string.
 */
function formatDate($date, $format = "d M, Y")
{
    if (empty($date) || $date == "0000-00-00") {
        return "N/A";
    }

    return date($format, strtotime($date));
}

/**
 * Format a date + time into a readable string.
 */
function formatDateTime($date, $format = "d M, Y h:i A")
{
    if (empty($date) || $date == "0000-00-00 00:00:00") {
        return "N/A";
    }

    return date($format, strtotime($date));
}

/**
 * Calculate percentage change between two numbers.
 */
function percentChange($current, $previous)
{
    $current = (float) $current;
    $previous = (float) $previous;

    if ($previous == 0) {
        return $current > 0 ? 100 : 0;
    }

    return round((($current - $previous) / $previous) * 100, 1);
}

/**
 * Generate a unique invoice number.
 */
function generateInvoiceNo($conn)
{
    do {
        $invoice_no = "INV" . date("y") . strtoupper(substr(uniqid(), -5));
        $check = mysqli_query($conn, "SELECT sale_id FROM sales WHERE invoice_no = '$invoice_no'");
    } while ($check && mysqli_num_rows($check) > 0);

    return $invoice_no;
}

/**
 * Generate a unique report reference number.
 */
function generateReportNo()
{
    return "RPT" . date("ymd") . rand(100, 999);
}

/**
 * Get a single application setting (from `settings` table, row #1).
 * Falls back to defaults if the settings row / columns are missing.
 */
function getSetting($conn, $key, $default = "")
{
    static $settings = null;

    if ($settings === null) {
        $settings = [];

        $result = @mysqli_query($conn, "SELECT * FROM settings WHERE setting_id = 1 LIMIT 1");

        if ($result && mysqli_num_rows($result) > 0) {
            $settings = mysqli_fetch_assoc($result);
        }
    }

    return (isset($settings[$key]) && $settings[$key] !== null && $settings[$key] !== "")
        ? $settings[$key]
        : $default;
}

/**
 * Get the currently logged-in user's full record.
 */
function getCurrentUser($conn)
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $user_id = (int) $_SESSION['user_id'];

    $result = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id LIMIT 1");

    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }

    return null;
}

/**
 * Redirect helper.
 */
function redirectTo($url)
{
    header("Location: " . $url);
    exit();
}

/**
 * Check whether a table column exists (used for safe optional-column reads).
 */
function columnExists($conn, $table, $column)
{
    static $cache = [];

    $cacheKey = $table . "." . $column;

    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);

    $result = @mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");

    $exists = ($result && mysqli_num_rows($result) > 0);

    $cache[$cacheKey] = $exists;

    return $exists;
}


/**
 * Strict validation helpers used by AJAX endpoints.
 */
function jsonResponse($status, $message, $extra = [])
{
    $data = array_merge(['status' => $status, 'message' => $message], $extra);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonError($message, $field = null)
{
    $extra = [];
    if ($field !== null) $extra['field'] = $field;
    jsonResponse('error', $message, $extra);
}

function jsonSuccess($message, $extra = [])
{
    jsonResponse('success', $message, $extra);
}

function isValidName($value, $min = 2, $max = 100)
{
    $value = trim((string)$value);
    return $value !== ''
        && strlen($value) >= $min
        && strlen($value) <= $max
        && preg_match("/^[A-Za-z][A-Za-z .'-]*$/", $value)
        && preg_match('/[A-Za-z]/', $value);
}

function isValidProductName($value)
{
    $value = trim((string)$value);
    return $value !== ''
        && strlen($value) >= 2
        && strlen($value) <= 150
        && preg_match("/^[A-Za-z0-9][A-Za-z0-9 &().,'+\-\/]*$/", $value)
        && preg_match('/[A-Za-z]/', $value);
}

function isValidCategoryName($value)
{
    $value = trim((string)$value);
    return $value !== ''
        && strlen($value) >= 2
        && strlen($value) <= 100
        && preg_match("/^[A-Za-z][A-Za-z &'-.]*$/", $value)
        && preg_match('/[A-Za-z]/', $value);
}

function isValidEmail($value, $max = 100)
{
    $value = trim((string)$value);

    // Keep email validation practical but strict: the local part must start
    // with a letter, contain at least one letter, and the domain must have a
    // real-looking dotted suffix. This rejects values such as 46545@gmail.com
    // while still accepting normal addresses such as aakash123@gmail.com.
    if ($value === '' || strlen($value) > $max) return false;
    if (!preg_match('/^[A-Za-z][A-Za-z0-9._%+\-]*@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+$/', $value)) {
        return false;
    }
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPhone($value, $required = false)
{
    $value = trim((string)$value);
    if ($value === '') return !$required;

    // Nepal mobile number: 10 digits beginning with 96, 97 or 98.
    // Optional +977 country code is supported. Separators are intentionally
    // rejected so the stored value remains consistent.
    return (bool) preg_match('/^(?:\+977)?9[6-8][0-9]{8}$/', $value);
}

function isValidMoney($value, $allowZero = false)
{
    $value = trim((string)$value);
    if ($value === '' || !preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) return false;

    $number = (float)$value;
    if (!$allowZero && $number <= 0) return false;
    if ($allowZero && $number < 0) return false;
    return $number <= 99999999.99;
}

function isValidDateYmd($date)
{
    $date = (string)$date;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function isValidText($value, $min = 0, $max = 255)
{
    $value = trim((string)$value);
    return strlen($value) >= $min && strlen($value) <= $max;
}

?>
