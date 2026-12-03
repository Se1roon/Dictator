<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Csrf.php';
require_once dirname(__DIR__) . '/core/Flash.php';
require_once dirname(__DIR__) . '/core/helpers.php';
require_once dirname(__DIR__) . '/core/Auth.php';
require_once dirname(__DIR__) . '/core/View.php';
require_once dirname(__DIR__) . '/repositories/IncidentRepository.php';

abstract class AppController
{
    /**
     * Renders a full-page view (login, register, error pages).
     */
    protected function render(string $template, array $variables = [], int $status = 200): void
    {
        $html = View::render($template, $variables);

        http_response_code($status);
        echo $html;
    }

    /**
     * Renders a signed-in page: the view's HTML goes inside the app layout (sidebar, top bar),
     * together with any one-time success/error message.
     *
     * @param array{pageTitle: string, activeNav: string, breadcrumbs: list<string>} $variables
     *        plus any variables the view itself needs
     */
    protected function renderApp(string $template, array $variables, int $status = 200): void
    {
        $user = Auth::user() ?? throw new \LogicException('renderApp() needs a signed-in user; call requireAuth() first.');

        $this->render('layouts/app', $variables + [
            'content' => View::render($template, $variables + ['user' => $user]),
            'user' => $user,
            'flashSuccess' => Flash::pull('success'),
            'flashError' => Flash::pull('error'),
            'ongoingIncidentCount' => IncidentRepository::getInstance()->countOngoingForUser($user->id),
        ], $status);
    }

    protected const NOT_FOUND_PAGE = [
        'pageTitle' => 'Dictator | Error',
        'code' => 404,
        'heading' => 'Page not found.',
        'message' => 'The page you’re looking for doesn’t exist or has moved.',
    ];

    /**
     * Shows the 404 page and stops, e.g. for a server that doesn't exist or isn't the user's.
     */
    protected function abortNotFound(): never
    {
        $this->render('clientError', self::NOT_FOUND_PAGE, 404);
        exit;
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
     * Reads a query string parameter (?key=value) as a string. Missing ones and arrays become ''.
     */
    protected function queryString(string $key): string
    {
        $value = $_GET[$key] ?? '';

        return is_string($value) ? $value : '';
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
     * For app forms: without a valid token, go back to $path with a message instead of acting.
     */
    protected function requireValidCsrfToken(string $path): void
    {
        if ($this->hasValidCsrfToken())
            return;

        Flash::set('error', 'Your session has expired. Please try again.');
        $this->redirect($path);
    }

    /**
     * For pages that need a signed-in user. Sends guests to the login page.
     */
    protected function requireAuth(): User
    {
        return Auth::user() ?? $this->redirect('/login');
    }

    /**
     * For login/register. Sends signed-in users to the overview.
     */
    protected function requireGuest(): void
    {
        if (Auth::check())
            $this->redirect('/');
    }
};
