<?php

declare(strict_types=1);

/**
 * Simple MVC view renderer that keeps presentation separate from controller logic.
 */
class View
{
    public static function render(string $viewPath, array $data = [], string $layout = 'layouts/main'): void
    {
        $fullViewPath = __DIR__ . '/../Views/' . $viewPath . '.php';
        $fullLayoutPath = __DIR__ . '/../Views/' . $layout . '.php';

        if (!is_file($fullViewPath)) {
            http_response_code(500);
            echo 'View template not found.';
            return;
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $fullViewPath;
        $content = (string) ob_get_clean();

        if (is_file($fullLayoutPath)) {
            require $fullLayoutPath;
        } else {
            echo $content;
        }
    }
}

