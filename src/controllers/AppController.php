<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Csrf.php';
require_once dirname(__DIR__) . '/core/Flash.php';
require_once dirname(__DIR__) . '/core/helpers.php';
require_once dirname(__DIR__) . '/core/Auth.php';
require_once dirname(__DIR__) . '/core/View.php';
require_once dirname(__DIR__) . '/core/SecurityLog.php';
require_once dirname(__DIR__) . '/repositories/IncidentRepository.php';

abstract class AppController
{
    ## ? For JSON-only endpoints: errors answer in JSON even without Accept: application/json
    protected bool $alwaysJson = false;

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
     * Renders a page outside the app (sign-in, registration, password reset, errors): the view's HTML
     * goes into the card of layouts/auth. Layout options travel with the variables:
     * pageTitle, topbarLink (question, label, href), noReferrer.
     *
     * @param array{pageTitle: string} $variables plus any variables the view itself needs
     */
    protected function renderAuth(string $template, array $variables, int $status = 200): void
    {
        $this->render('layouts/auth', $variables + [
            'content' => View::render($template, $variables),
        ], $status);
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

    /**
     * Variables of an error page (clientError) in the request's language, e.g. errorPage(404, 'not_found').
     *
     * @return array{pageTitle: string, code: int, heading: string, message: string}
     */
    protected static function errorPage(int $code, string $name): array
    {
        return [
            'pageTitle' => t('app.page_title_error'),
            'code' => $code,
            'heading' => t('errors.' . $name . '.heading'),
            'message' => t('errors.' . $name . '.message'),
        ];
    }

    /**
     * Shows the 404 page (or a JSON error to fetch() calls) and stops, e.g. for a server that
     * doesn't exist or isn't the user's.
     */
    protected function abortNotFound(): never
    {
        if ($this->wantsJson())
            $this->respondJson(['error' => 'not_found', 'message' => t('errors.json.not_found')], 404);

        $this->renderAuth('clientError', self::errorPage(404, 'not_found'), 404);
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
     * A fetch() call gets 403 with the same message as JSON.
     */
    protected function requireValidCsrfToken(string $path): void
    {
        if ($this->hasValidCsrfToken())
            return;

        if ($this->wantsJson())
            $this->respondJson(['error' => 'invalid_csrf_token', 'message' => t('session.expired')], 403);

        Flash::set('error', t('session.expired'));
        $this->redirect($path);
    }

    /**
     * For pages that need a signed-in user. Sends guests to the login page, or answers 401 when
     * the request wants JSON (a script can't follow a redirect to a login form).
     *
     * Signed-in pages are never cached, so after signing out the Back button can't show them again.
     */
    protected function requireAuth(): User
    {
        $user = Auth::user();

        if ($user === null) {
            if ($this->wantsJson()) {
                header('WWW-Authenticate: Session realm="Dictator"');
                $this->respondJson(['error' => 'unauthenticated', 'message' => t('errors.json.unauthenticated')], 401);
            }

            $this->redirect('/login');
        }

        header('Cache-Control: no-store');

        return $user;
    }

    /**
     * For administrator pages. Guests are handled as in requireAuth(); signed-in users without
     * the admin role get 403 Forbidden (hiding a link isn't protection, this check is).
     */
    protected function requireAdmin(): User
    {
        $user = $this->requireAuth();

        if ($user->isAdmin())
            return $user;

        SecurityLog::event('access_denied', [
            'user_id' => $user->id,
            'path' => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
            'ip' => $this->clientIp(),
        ]);

        if ($this->wantsJson())
            $this->respondJson(['error' => 'forbidden', 'message' => t('errors.json.forbidden')], 403);

        $this->renderAuth('clientError', self::errorPage(403, 'forbidden'), 403);
        exit;
    }

    /**
     * True when the client asked for JSON (Accept: application/json), e.g. a fetch() call.
     */
    protected function wantsJson(): bool
    {
        return $this->alwaysJson || str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    }

    /**
     * Sends a JSON response and stops the request.
     *
     * @param array<string, mixed> $data
     */
    protected function respondJson(array $data, int $status = 200): never
    {
        while (ob_get_level() > 0)
            ob_end_clean();

        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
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
