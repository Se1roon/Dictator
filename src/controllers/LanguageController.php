<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/core/Language.php';
require_once dirname(__DIR__) . '/repositories/UserRepository.php';

/**
 *   POST /language   switch the interface language (the PL/EN switch on every page)
 *
 * Remembered in a cookie; for a signed-in user also saved to the account, so emails follow it.
 */
final class LanguageController extends AppController
{
    public function switch(): void
    {
        $locale = $this->postString('locale');
        $returnTo = self::safeReturnPath($this->postString('return_to'));

        ## ? A forged request could only change someone's language, but there's no reason to allow even that
        if (!$this->hasValidCsrfToken() || !Translator::isSupported($locale))
            $this->redirect($returnTo);

        Language::remember($locale);

        $user = Auth::user();
        if ($user !== null && $user->locale !== $locale)
            UserRepository::getInstance()->setLocale($user->id, $locale);

        $this->redirect($returnTo);
    }

    /**
     * Only a path on this site ("/servers/3?range=7d"), never another site ("//evil.test", "https://...").
     */
    public static function safeReturnPath(string $path): string
    {
        $isLocalPath = str_starts_with($path, '/')
            && !str_starts_with($path, '//')
            && !str_contains($path, '\\')
            && !preg_match('/[\x00-\x1F\x7F]/', $path);

        return $isLocalPath ? $path : '/';
    }
}
