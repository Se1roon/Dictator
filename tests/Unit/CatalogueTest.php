<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The language files themselves: every text exists in both languages, with the same placeholders,
 * so switching the language never shows a key or loses a value.
 */
final class CatalogueTest extends TestCase
{
    /**
     * @return array<string, string|array<array-key, string>>
     */
    private static function catalogue(string $locale): array
    {
        $messages = [];

        foreach (glob(dirname(__DIR__, 2) . '/lang/' . $locale . '/*.php') as $file) {
            $part = require $file;
            $duplicates = array_intersect_key($messages, $part);
            self::assertSame([], array_keys($duplicates), basename($file) . ' repeats keys from another file');
            $messages += $part;
        }

        return $messages;
    }

    /**
     * @param string|array<array-key, string> $value
     * @return list<string> the {placeholders} used, sorted; for plurals, from all forms (without {count})
     */
    private static function placeholders(string|array $value): array
    {
        $text = is_array($value) ? implode(' ', $value) : $value;
        preg_match_all('/\{([a-z_]+)\}/', $text, $matches);
        $names = array_values(array_unique(array_diff($matches[1], is_array($value) ? ['count'] : [])));
        sort($names);

        return $names;
    }

    public function testBothLanguagesHaveTheSameFiles(): void
    {
        $files = static fn (string $locale): array => array_map('basename', glob(dirname(__DIR__, 2) . "/lang/$locale/*.php"));

        self::assertSame($files('en'), $files('pl'));
    }

    public function testEveryEnglishTextHasAPolishTranslationAndViceVersa(): void
    {
        $en = array_keys(self::catalogue('en'));
        $pl = array_keys(self::catalogue('pl'));

        self::assertSame([], array_values(array_diff($en, $pl)), 'missing in Polish');
        self::assertSame([], array_values(array_diff($pl, $en)), 'only in Polish');
    }

    public function testTranslationsUseTheSamePlaceholders(): void
    {
        $en = self::catalogue('en');
        $pl = self::catalogue('pl');
        $different = [];

        foreach ($en as $key => $value) {
            if (isset($pl[$key]) && self::placeholders($value) !== self::placeholders($pl[$key]))
                $different[] = $key;
        }

        self::assertSame([], $different);
    }

    public function testPluralsHaveTheFormsEachLanguageNeeds(): void
    {
        foreach (['en' => ['one', 'other'], 'pl' => ['one', 'few', 'many']] as $locale => $forms) {
            foreach (self::catalogue($locale) as $key => $value) {
                if (!is_array($value) || array_is_list($value))
                    continue; // a plain list (month names) is not a plural

                $keys = array_keys($value);
                sort($keys);
                $expected = $forms;
                sort($expected);
                self::assertSame($expected, $keys, "$locale: $key");
            }
        }
    }

    public function testNoTextIsEmpty(): void
    {
        foreach (['en', 'pl'] as $locale) {
            foreach (self::catalogue($locale) as $key => $value) {
                foreach ((array) $value as $form)
                    self::assertNotSame('', trim($form), "$locale: $key");
            }
        }
    }

    public function testMonthNamesAreComplete(): void
    {
        self::assertCount(12, self::catalogue('en')['date.months_short']);
        self::assertCount(12, self::catalogue('pl')['date.months_short']);
    }
}
