<?php

declare(strict_types=1);

/**
 * Shared presentation, security, and formatting helper functions.
 */

/**
 * Escape untrusted output for safe HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Compute the application base URL dynamically so it works in both Docker (/) and XAMPP (/mrkjsolutions/public).
 */
function base_url(string $path = ''): string
{
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $baseDir = str_replace('\\', '/', dirname($scriptName));
    $baseDir = ($baseDir === '/' || $baseDir === '.') ? '' : rtrim($baseDir, '/');

    if ($path === '') {
        return $baseDir === '' ? '/' : $baseDir;
    }

    return $baseDir . '/' . ltrim($path, '/');
}

/**
 * Retrieve previously submitted form input after a validation failure.
 */
function old(string $key, array $oldInput = [], string $default = ''): string
{
    return isset($oldInput[$key]) ? (string) $oldInput[$key] : $default;
}

/**
 * Check whether a specific form field has a validation error.
 */
function has_error(string $key, array $errors = []): bool
{
    return isset($errors[$key]) && $errors[$key] !== '';
}

/**
 * Retrieve the validation error message for a specific form field.
 */
function error_for(string $key, array $errors = []): string
{
    return $errors[$key] ?? '';
}

/**
 * Generate or retrieve the per-session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Validate a submitted CSRF token using constant-time comparison.
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || $token === null) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Map a ticket status to its Bootstrap badge style class.
 */
function status_badge_class(string $status): string
{
    $map = [
        'Open' => 'text-bg-primary',
        'In Progress' => 'text-bg-warning',
        'Waiting on Client' => 'text-bg-info',
        'Resolved' => 'text-bg-success',
        'Closed' => 'text-bg-secondary',
    ];

    return $map[$status] ?? 'text-bg-light';
}

/**
 * Map a ticket priority to its Bootstrap badge style class.
 */
function priority_badge_class(string $priority): string
{
    $map = [
        'Low' => 'badge-priority-low',
        'Medium' => 'badge-priority-medium',
        'High' => 'badge-priority-high',
        'Critical' => 'badge-priority-critical',
    ];

    return $map[$priority] ?? 'text-bg-secondary';
}

/**
 * Format an ISO/datetime string into a readable date format.
 */
function format_date(string $datetime): string
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }

    return date('M j, Y g:i A', $timestamp);
}

/**
 * Return a clean inline SVG icon by name (zero Unicode emojis).
 */
function icon_svg(string $name, int $size = 18, string $class = ''): string
{
    $attrs = sprintf(
        'width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="%s"',
        $size,
        $size,
        e($class)
    );

    $paths = [
        'ticket' => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/>',
        'plus' => '<path d="M12 5v14"/><path d="M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'alert' => '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'filter' => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>',
    ];

    $inner = $paths[$name] ?? '';

    return "<svg {$attrs}>{$inner}</svg>";
}

