<?php
declare(strict_types=1);

namespace App\Utility;

use Cake\Core\Configure;
use Cake\I18n\I18n;
use Cake\ORM\TableRegistry;

/**
 * SystemDate - single parser for date strings posted by the UI. POCOR-9947
 *
 * Datepickers render dates in the System Configuration "date_format"
 * ('F d, Y', 'd-m-Y', 'd/m/Y', 'm/d/Y', ...). Such values must never be handed
 * to strtotime()/new DateTime(): PHP always reads "a/b/Y" as US m/d/Y, so on a
 * 'd/m/Y' site '09/10/2020' (9 Oct) silently became 2020-09-10 (10 Sep).
 *
 * Accepted, in order:
 *  1. the configured date_format (with and without a literal ' H:i:s' suffix,
 *     which AuditsTable::checkForDateFields() appends - see AppTable::parseReportDate());
 *     month names in the UI language ('octobre', 'oct.') are read as well, see toEnglishMonthNames();
 *  2. ISO 'Y-m-d' / 'Y-m-d H:i:s' (also unpadded 'Y-n-j', which createFromFormat accepts);
 *  3. ISO 8601 timestamps ('2020-10-09T16:00:00.000Z'), converted to the
 *     organisation display timezone before the date part is taken.
 *
 * Deliberately NO strtotime() fallback and no 'd/m/Y' / 'm/d/Y' guess: those are
 * ambiguous, so anything the formats above reject returns null and the caller
 * reports it, rather than storing a date with day and month swapped.
 */
class SystemDate
{
    /**
     * Format used when the date_format ConfigItem is not set. Shared with the display formatter
     * (AppTable::formatDateTime) and the Angular formatDate() fallback, so a value the UI rendered
     * is always parseable.
     */
    public const DEFAULT_FORMAT = 'Y-m-d';

    /** @var array<string, array<string, string>> Per-locale "local month name => English" maps. */
    private static $monthNameMaps = [];

    /**
     * @param mixed $value Raw date value from the request.
     * @param string|null $dateFormat PHP date format; defaults to the date_format ConfigItem.
     * @param string|null $locale UI locale used for month names; defaults to the current I18n locale.
     * @return string|null 'Y-m-d', or null when empty or unparseable.
     */
    public static function toYmd($value, ?string $dateFormat = null, ?string $locale = null): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        // Strip ordinals: "31st" typed by hand, and the literal "9S" that a datepicker emitted
        // before 'S' was mapped out of its format (OpenEmisComponent).
        $normalized = preg_replace('/(\d+)(st|nd|rd|th)\b/i', '$1', $value);
        $normalized = trim(preg_replace('/(\d+)S\b/', '$1', $normalized));

        $editableFormat = self::editableFormat($dateFormat);

        $formats = [
            // ' H:i:s' is a hard-coded literal suffix produced by AuditsTable, not time_format.
            $editableFormat . ' H:i:s',
            $editableFormat,
            'Y-m-d H:i:s',
            'Y-m-d',
        ];

        // PHP only reads English month names. On a month-name format ('F d, Y', 'd-M-Y') with a
        // non-English UI the datepicker shows e.g. 'octobre 09, 2020', so also try the value with
        // the month name translated to English.
        $candidates = [$normalized];
        if (strpbrk($editableFormat, 'FM') !== false) {
            $english = self::toEnglishMonthNames($normalized, $locale ?? I18n::getLocale());
            if ($english !== $normalized) {
                $candidates[] = $english;
            }
        }
        foreach ($candidates as $candidate) {
            foreach ($formats as $format) {
                $date = self::strict($format, $candidate);
                if ($date !== null) {
                    return $date->format('Y-m-d');
                }
            }
        }

        // ISO 8601 timestamps. One with an offset ('Z', '+08:00') is an instant, so take the
        // calendar date in the organisation timezone - not the UTC date, which can be a day off.
        $isoFormats = ['Y-m-d\TH:i:s.uP', 'Y-m-d\TH:i:sP', 'Y-m-d\TH:i:s.u', 'Y-m-d\TH:i:s'];
        foreach ($isoFormats as $format) {
            $date = self::strict($format, $normalized);
            if ($date === null) {
                continue;
            }
            if (substr($format, -1) === 'P') {
                $timezone = Configure::read('App.displayTimezone') ?: date_default_timezone_get();
                try {
                    $date = $date->setTimezone(new \DateTimeZone($timezone));
                } catch (\Exception $e) {
                    // Unknown timezone identifier - keep the date as posted.
                }
            }
            return $date->format('Y-m-d');
        }

        return null;
    }

    /**
     * Format a date the way the datepickers show it: the configured date_format without the ordinal 'S'
     * (bootstrap-datepicker cannot produce it). The inverse of toYmd(), so its output always parses back.
     *
     * Used where a stored date is put back into a datepicker field, e.g. selecting an existing user in the
     * add-user wizards - otherwise that DOB showed as '2000-10-09' next to typed dates like '09/10/2000'.
     *
     * @param mixed $date A date object (Cake Date / DateTimeInterface) or a 'Y-m-d' string.
     * @param string|null $dateFormat PHP date format; defaults to the date_format ConfigItem.
     * @return string|null Formatted date, or null when empty or not a date.
     */
    public static function toDisplay($date, ?string $dateFormat = null): ?string
    {
        if (is_string($date)) {
            $date = trim($date) === '' ? null : self::strict('Y-m-d', substr(trim($date), 0, 10));
        }
        if (!is_object($date) || !method_exists($date, 'format')) {
            return null;
        }
        return $date->format(self::editableFormat($dateFormat));
    }

    /**
     * The configured date_format as the datepicker emits it: ordinal 'S' removed, whitespace collapsed.
     */
    private static function editableFormat(?string $dateFormat): string
    {
        if ($dateFormat === null) {
            $dateFormat = TableRegistry::getTableLocator()->get('Configuration.ConfigItems')->value('date_format');
        }
        $systemDateFormat = $dateFormat ?: self::DEFAULT_FORMAT;
        return preg_replace('/\s+/', ' ', trim(str_replace('S', '', $systemDateFormat))) ?: self::DEFAULT_FORMAT;
    }

    /**
     * Replace month names written in $locale with their English full name ('octobre' / 'oct.' => 'October').
     *
     * Names come from ICU (intl), in full, standalone and abbreviated forms, each also without a trailing
     * dot - bootstrap-datepicker's locale files are close to ICU but not identical (fr short April is
     * 'avril' there, 'avr.' in ICU). English full names are enough: createFromFormat()'s 'F' and 'M'
     * both accept full and short names. Done in ONE pass so a replaced English name is never re-matched.
     */
    private static function toEnglishMonthNames(string $value, ?string $locale): string
    {
        if (empty($locale) || preg_match('/^en(?:[_-]|$)/i', $locale) || !class_exists(\IntlDateFormatter::class)) {
            return $value;
        }

        if (!isset(self::$monthNameMaps[$locale])) {
            $map = [];
            foreach (['MMMM', 'LLLL', 'MMM', 'LLL'] as $pattern) {
                $formatter = new \IntlDateFormatter(
                    $locale,
                    \IntlDateFormatter::NONE,
                    \IntlDateFormatter::NONE,
                    'UTC',
                    \IntlDateFormatter::GREGORIAN,
                    $pattern
                );
                for ($month = 1; $month <= 12; $month++) {
                    $timestamp = gmmktime(0, 0, 0, $month, 15, 2000);
                    $local = $formatter->format($timestamp);
                    if (!is_string($local) || trim($local) === '') {
                        continue;
                    }
                    $english = gmdate('F', $timestamp);
                    foreach ([$local, rtrim($local, '.')] as $name) {
                        $key = mb_strtolower(trim($name));
                        // Skip names PHP already understands ('mars' is not English, but 'May' is).
                        if ($key !== '' && $key !== mb_strtolower($english)) {
                            $map[$key] = $english;
                        }
                    }
                }
            }
            // Longest first, so 'juil.' wins over 'juil' and 'janvier' over 'janv'.
            uksort($map, function ($a, $b) {
                return mb_strlen($b) - mb_strlen($a);
            });
            self::$monthNameMaps[$locale] = $map;
        }

        $map = self::$monthNameMaps[$locale];
        if (empty($map)) {
            return $value;
        }
        $alternatives = implode('|', array_map(function ($name) {
            return preg_quote($name, '/');
        }, array_keys($map)));

        $result = preg_replace_callback('/(?<!\pL)(?:' . $alternatives . ')(?!\pL)/iu', function ($match) use ($map) {
            return $map[mb_strtolower($match[0])] ?? $match[0];
        }, $value);

        return is_string($result) ? $result : $value;
    }

    /**
     * createFromFormat() that rejects overflow ('31/02/2020', '2020-13-45') instead of rolling it over.
     */
    private static function strict(string $format, string $value): ?\DateTimeImmutable
    {
        // '!' resets unspecified fields to the epoch instead of "now".
        $date = \DateTimeImmutable::createFromFormat('!' . $format, $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($errors && (!empty($errors['error_count']) || !empty($errors['warning_count'])))
        ) {
            return null;
        }
        return $date;
    }
}
