<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Csrf.php';
require_once dirname(__DIR__) . '/core/Flash.php';
require_once dirname(__DIR__) . '/core/helpers.php';
require_once dirname(__DIR__) . '/core/Auth.php';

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

    /**
     * The visitor's IP as seen by Nginx. Behind another proxy or load balancer this would be the proxy's IP.
     */
    protected function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '0.0.0.0';
    }

    protected function hasValidCsrfToken(): bool
    {
        return Csrf::isValid($_POST[Csrf::FIELD_NAME] ?? null);
    }

    /**
     * For pages that need a signed-in user. Sends guests to the login page.
     */
    protected function requireAuth(): User
    {
        return Auth::user() ?? $this->redirect('/login');
    }

    /**
     * For login/register. Sends signed-in users to their dashboard.
     */
    protected function requireGuest(): void
    {
        if (Auth::check())
            $this->redirect('/dashboard');
    }
};
