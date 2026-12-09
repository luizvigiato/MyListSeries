<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class TranslationKeysTest extends TestCase
{
    private const LANG = __DIR__.'/../../lang';

    public function test_json_files_have_the_same_keys()
    {
        $en = $this->jsonKeys('en');

        foreach ($this->otherLocales() as $locale) {
            $this->assertSame([], array_values(array_diff($en, $this->jsonKeys($locale))), "Missing in {$locale}.json");
            $this->assertSame([], array_values(array_diff($this->jsonKeys($locale), $en)), "Only in {$locale}.json (add to en.json)");
        }
    }

    public function test_php_files_have_the_same_files_and_keys()
    {
        foreach ($this->otherLocales() as $locale) {
            $this->assertSame($this->phpFiles('en'), $this->phpFiles($locale), "lang/{$locale} must have the same files as lang/en");

            foreach ($this->phpFiles('en') as $file) {
                $en = $this->flatKeys(require self::LANG."/en/{$file}");
                $other = $this->flatKeys(require self::LANG."/{$locale}/{$file}");

                $this->assertSame([], array_values(array_diff($en, $other)), "Missing in lang/{$locale}/{$file}");
            }
        }
    }

    /** @return list<string> */
    private function otherLocales(): array
    {
        return array_values(array_filter(
            array_map(fn ($path) => basename($path, '.json'), glob(self::LANG.'/*.json')),
            fn ($locale) => $locale !== 'en',
        ));
    }

    /** @return list<string> */
    private function jsonKeys(string $locale): array
    {
        return array_keys(json_decode(file_get_contents(self::LANG."/{$locale}.json"), true, flags: JSON_THROW_ON_ERROR));
    }

    /** @return list<string> */
    private function phpFiles(string $locale): array
    {
        return array_map('basename', glob(self::LANG."/{$locale}/*.php"));
    }

    /** @return list<string> */
    private function flatKeys(array $lines, string $prefix = ''): array
    {
        $keys = [];

        foreach ($lines as $key => $value) {
            $keys = is_array($value)
                ? [...$keys, ...$this->flatKeys($value, "{$prefix}{$key}.")]
                : [...$keys, "{$prefix}{$key}"];
        }

        return $keys;
    }
}
