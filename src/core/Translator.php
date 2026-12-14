<?php

declare(strict_types=1);

/**
 * Interface texts in Polish and English. Texts live in lang/<locale>/<area>.php as flat keys
 * ("auth.login.title" => "Back in control."); views, controllers and emails ask for them by key:
 *
 *   t('servers.count', ['count' => 3])     -> uses the current request's language
 *   Translator::for('pl')->get('...')      -> a specific language, e.g. for someone else's email
 *
 * Placeholders are written {name}. A key missing in Polish falls back to English, and a key
 * missing everywhere shows the key itself (tests check that both files have the same keys).
 */
final class Translator
{
    /** Supported languages: code => name in that language */
    public const LOCALES = ['en' => 'English', 'pl' => 'Polski'];

    public const DEFAULT_LOCALE = 'en';

    /** @var array<string, self> */
    private static array $instances = [];

    private static ?self $current = null;

    /**
     * @param array<string, string|array<string, string>|list<string>> $messages
     */
    private function __construct(
        private readonly string $locale,
        private readonly array $messages,
        private readonly ?self $fallback,
    ) {}

    public static function isSupported(string $locale): bool
    {
        return array_key_exists($locale, self::LOCALES);
    }

    /**
     * The translator for one language (unknown codes get the default language).
     */
    public static function for(string $locale): self
    {
        if (!self::isSupported($locale))
            $locale = self::DEFAULT_LOCALE;

        if (!isset(self::$instances[$locale])) {
            $fallback = $locale === self::DEFAULT_LOCALE ? null : self::for(self::DEFAULT_LOCALE);
            self::$instances[$locale] = new self($locale, self::load($locale), $fallback);
        }

        return self::$instances[$locale];
    }

    /**
     * The language of the current request (English until setCurrent() is called).
     */
    public static function current(): self
    {
        return self::$current ?? self::for(self::DEFAULT_LOCALE);
    }

    public static function setCurrent(string $locale): void
    {
        self::$current = self::for($locale);
    }

    /**
     * Runs $build with another current language and switches back afterwards, e.g. to write an
     * email in its recipient's language (labels from models use the current language too).
     *
     * @template T
     * @param callable(): T $build
     * @return T
     */
    public static function withLocale(string $locale, callable $build): mixed
    {
        $previous = self::$current;
        self::$current = self::for($locale);

        try {
            return $build();
        } finally {
            self::$current = $previous;
        }
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function has(string $key): bool
    {
        return isset($this->messages[$key]) || ($this->fallback?->has($key) ?? false);
    }

    /**
     * The text for a key, with {placeholders} filled in from $params.
     *
     * @param array<string, string|int|float> $params
     */
    public function get(string $key, array $params = []): string
    {
        $message = $this->raw($key);

        if (!is_string($message))
            return $key;

        return self::fill($message, $params);
    }

    /**
     * A text that depends on a number: "1 server" / "3 servers", "1 serwer" / "3 serwery" / "5 serwerów".
     * The value in the language file is an array of plural forms; {count} is filled in automatically.
     *
     * @param array<string, string|int|float> $params
     */
    public function plural(string $key, int $count, array $params = []): string
    {
        $forms = $this->raw($key);

        if (!is_array($forms))
            return $key;

        $message = $forms[$this->pluralForm($count)] ?? $forms['other'] ?? reset($forms);

        return self::fill((string) $message, $params + ['count' => $count]);
    }

    /**
     * A list stored under one key, e.g. month names.
     *
     * @return list<string>
     */
    public function list(string $key): array
    {
        $value = $this->raw($key);

        return is_array($value) ? array_values(array_map('strval', $value)) : [];
    }

    /**
     * A date in this language's format. $format is a key under "date.format.", e.g. "date" -> "Dec 13, 2026".
     * Tokens: {day}, {month} (short month name), {year}, {time} (H:i), {time_seconds} (H:i:s).
     */
    public function date(DateTimeInterface $time, string $format): string
    {
        $months = $this->list('date.months_short');

        return strtr($this->get('date.format.' . $format), [
            '{day}' => $time->format('j'),
            '{month}' => $months[(int) $time->format('n') - 1] ?? $time->format('M'),
            '{year}' => $time->format('Y'),
            '{time}' => $time->format('H:i'),
            '{time_seconds}' => $time->format('H:i:s'),
        ]);
    }

    /**
     * A number with this language's decimal and thousands separators: 99.98 / 99,98.
     */
    public function number(float|int $number, int $decimals = 0): string
    {
        return number_format($number, $decimals, $this->get('number.decimal'), $this->get('number.thousands'));
    }

    /**
     * Plural category of a whole number (CLDR rules for the supported languages).
     */
    private function pluralForm(int $count): string
    {
        $count = abs($count);

        if ($this->locale !== 'pl')
            return $count === 1 ? 'one' : 'other';

        if ($count === 1)
            return 'one';

        $lastDigit = $count % 10;
        $lastTwo = $count % 100;

        return $lastDigit >= 2 && $lastDigit <= 4 && ($lastTwo < 12 || $lastTwo > 14) ? 'few' : 'many';
    }

    /**
     * @return string|array<array-key, string>|null
     */
    private function raw(string $key): string|array|null
    {
        return $this->messages[$key] ?? $this->fallback?->raw($key);
    }

    /**
     * @param array<string, string|int|float> $params
     */
    private static function fill(string $message, array $params): string
    {
        if ($params === [])
            return $message;

        $replacements = [];
        foreach ($params as $name => $value)
            $replacements['{' . $name . '}'] = (string) $value;

        return strtr($message, $replacements);
    }

    /**
     * All files of one language (lang/<locale>/*.php, one per area of the app) merged together.
     *
     * @return array<string, string|array<array-key, string>>
     */
    private static function load(string $locale): array
    {
        $messages = [];

        foreach (glob(dirname(__DIR__, 2) . '/lang/' . $locale . '/*.php') ?: [] as $file) {
            $part = require $file;

            if (!is_array($part))
                throw new \LogicException($file . ' must return an array');

            $messages += $part;
        }

        return $messages;
    }
}
