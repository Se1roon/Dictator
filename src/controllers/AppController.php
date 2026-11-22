<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Csrf.php';
require_once dirname(__DIR__) . '/core/Flash.php';
require_once dirname(__DIR__) . '/core/helpers.php';

abstract class AppController
{
    protected function render(string $template, array $variables = [], int $status = 200): void
    {
        $templatePath = dirname(__DIR__) . '/views/' . $template . '.html.php';

        if (!is_file($templatePath))
            throw new \RuntimeException('View not found: ' . $template);

        http_response_code($status);

        extract($variables, EXTR_SKIP); ## ? Make elemets of the array available as variables
        require $templatePath;          ## ? Include contents of a file
    }

    /**
     * Sends the browser to another page and stops the request.
     * 303 makes the browser follow up with GET, so refreshing never resubmits a form.
     */
    protected function redirect(string $path, int $status = 303): never
    {
        header('Location: ' . $path, true, $status);
        exit;
    }

    /**
     * Reads a POST field as a string. Missing fields and arrays (e.g. name[]=x) become ''.
     */
    protected function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    protected function hasValidCsrfToken(): bool
    {
        return Csrf::isValid($_POST[Csrf::FIELD_NAME] ?? null);
    }
};
