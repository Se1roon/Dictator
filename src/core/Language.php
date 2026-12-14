<?php

declare(strict_types=1);

require_once __DIR__ . '/Translator.php';
require_once __DIR__ . '/Session.php';

/**
 * Which language a request is shown in, and remembering the visitor's choice.
 *
 * Order: the language cookie (set by the PL/EN switch or at sign-in), then the signed-in
 * user's saved language, then the browser's Accept-Language, then English.
 */
final class Language
{
    public const COOKIE = 'dictator_lang';

    private const COOKIE_DAYS = 365;

    /**
     * @param callable(): ?string $savedLocale the signed-in user's saved language (asked only without a cookie)
     */
    public static function resolve(callable $savedLocale): string
    {
        $cookie = $_COOKIE[self::COOKIE] ?? null;

        if (is_string($cookie) && Translator::isSupported($cookie))
            return $cookie;

        $saved = $savedLocale();

        if ($saved !== null && Translator::isSupported($saved))
            return $saved;

        return self::fromAcceptLanguage($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    }

    /**
     * The supported language the browser prefers most, e.g. "pl-PL,pl;q=0.9,en;q=0.8" -> "pl".
     */
    public static function fromAcceptLanguage(string $header): string
    {
        $best = null;
        $bestQuality = 0.0;

        foreach (explode(',', $header) as $position => $part) {
            $pieces = explode(';', trim($part));
            $code = strtolower(substr(trim($pieces[0]), 0, 2));
            $quality = 1.0;

            foreach (array_slice($pieces, 1) as $parameter)
                if (preg_match('/^\s*q=([01](?:\.\d{1,3})?)\s*$/', $parameter, $match))
                    $quality = (float) $match[1];

            ## ? Equal quality: the earlier entry wins (subtracting a tiny amount per position)
            $score = $quality - $position / 1000;

            if ($quality > 0 && Translator::isSupported($code) && $score > $bestQuality) {
                $best = $code;
                $bestQuality = $score;
            }
        }

        return $best ?? Translator::DEFAULT_LOCALE;
    }

    /**
     * Remembers the language in this browser for a year.
     */
    public static function remember(string $locale): void
    {
        if (!Translator::isSupported($locale))
            return;

        setcookie(self::COOKIE, $locale, [
            'expires' => time() + self::COOKIE_DAYS * 86400,
            'path' => '/',
            'secure' => Session::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE] = $locale;
    }

    /**
     * The language chosen in this browser, or null if none was chosen yet.
     */
    public static function chosen(): ?string
    {
        $cookie = $_COOKIE[self::COOKIE] ?? null;

        return is_string($cookie) && Translator::isSupported($cookie) ? $cookie : null;
    }
}
