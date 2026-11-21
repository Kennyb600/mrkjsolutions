<?php

declare(strict_types=1);

/**
 * Session-based one-time flash messaging utility.
 */
class Flash
{
    private const SESSION_KEY = '_flash_messages';

    public static function set(string $type, string $message): void
    {
        $_SESSION[self::SESSION_KEY][$type] = $message;
    }

    public static function getAll(): array
    {
        $messages = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);

        return $messages;
    }

    public static function setFormState(array $oldInput, array $errors): void
    {
        $_SESSION['_form_old'] = $oldInput;
        $_SESSION['_form_errors'] = $errors;
    }

    public static function pullFormState(): array
    {
        $old = $_SESSION['_form_old'] ?? [];
        $errors = $_SESSION['_form_errors'] ?? [];
        unset($_SESSION['_form_old'], $_SESSION['_form_errors']);

        return [$old, $errors];
    }
}

