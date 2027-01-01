<?php
// core/helpers.php

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function time_elapsed_string($datetime, $full = false)
{
    if (empty($datetime)) {
        return 'now';
    }

    try {
        $now = new DateTime;
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);

        if (!$diff) {
            return 'now';
        }

        $units = [
            'y' => 'year',
            'm' => 'month',
            'd' => 'day',
            'h' => 'hour',
            'i' => 'minute',
            's' => 'second',
        ];

        $parts = [];

        foreach ($units as $key => $label) {
            if (isset($diff->$key) && $diff->$key > 0) {
                $parts[] = $diff->$key . ' ' . $label . ($diff->$key > 1 ? 's' : '');
            }
        }

        if (empty($parts)) {
            return 'now';
        }

        if (!$full) {
            return $parts[0] . ' ago';
        }

        return implode(', ', $parts) . ' ago';
    } catch (Exception $e) {
        error_log("Error in time_elapsed_string: " . $e->getMessage());
        return 'now';
    }
}


function set_flash($key, $message)
{
    $_SESSION['flash'][$key] = $message;
}


function get_flash($key)
{
    if (isset($_SESSION['flash'][$key])) {
        $message = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $message;
    }
    return null;
}


function has_flash($key)
{
    return isset($_SESSION['flash'][$key]);
}



// Cryptographically secure random integer helper
function safe_random($min, $max)
{
    return random_int($min, $max);
}

/**
 * Facility setting from the `settings` table, or $default when unset.
 * Works in both web and CLI contexts.
 */
function setting($key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $pdo = Database::getInstance();
            foreach ($pdo->query("SELECT key_name, value FROM settings")->fetchAll() as $r) {
                $cache[$r->key_name] = $r->value;
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return $cache[$key] ?? $default;
}

/**
 * Return the request body as an array: $_POST for form submissions,
 * decoded JSON when Content-Type is application/json.
 */
function request_body()
{
    if (!empty($_POST)) {
        return $_POST;
    }
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($type, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }
    return $_POST;
}


function csrf_field()
{
    return CSRF::field();
}


function csrf_check()
{
    return CSRF::checkPost();
}


function csrf_token()
{
    return CSRF::getToken();
}

function validateId($id, $redirectUrl = null)
{
    if (!is_numeric($id) || $id <= 0) {
        if ($redirectUrl) {
            Session::flash('error', 'Invalid ID');
            header('Location: ' . BASE_URL . $redirectUrl);
            exit;
        }
        return false;
    }
    return (int)$id;
}

/**
 * Page through a SELECT statement. The base SQL must not contain LIMIT;
 * ORDER BY is fine (it is wrapped for the count query).
 *
 * Reads ?page=N from the request. Returns [rows, pager] where $pager is
 * ['page','per','total','pages'] - pass it to the view and render
 * views/partials/pagination.php.
 */
function paginate(PDO $pdo, $sql, array $params = [], $perPage = 25)
{
    $per = min(100, max(5, (int)$perPage));
    $page = max(1, (int)($_GET['page'] ?? 1));

    $cs = $pdo->prepare("SELECT COUNT(*) AS c FROM ($sql) AS _pg");
    $cs->execute($params);
    $total = (int)$cs->fetch()->c;

    $pages = max(1, (int)ceil($total / $per));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per;

    $stmt = $pdo->prepare($sql . " LIMIT $per OFFSET $offset");
    $stmt->execute($params);

    return [$stmt->fetchAll(), compact('page', 'per', 'total', 'pages')];
}

/**
 * Stream a CSV file download and exit.
 * $headers: column headings; $rows: array of row arrays (same order).
 * Call after building the data, before any output.
 */
function csv_download($filename, array $headers, array $rows)
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM so Excel detects the encoding correctly
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $r) {
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}
