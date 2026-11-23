<?php

declare(strict_types=1);

/**
 * Renders a template from src/views to a string. Views can use it for partials:
 *   <?= View::render('servers/_dialog', [...]) ?>
 */
final class View
{
    public static function render(string $template, array $variables = []): string
    {
        $templatePath = dirname(__DIR__) . '/views/' . $template . '.html.php';

        if (!is_file($templatePath))
            throw new \RuntimeException('View not found: ' . $template);

        return self::renderFile($templatePath, $variables);
    }

    private static function renderFile(string $__templatePath, array $__variables): string
    {
        extract($__variables, EXTR_SKIP); ## ? Make elements of the array available as variables

        ob_start();

        try {
            require $__templatePath;
            return (string) ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
    }
}
