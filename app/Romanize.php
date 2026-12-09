<?php

declare(strict_types=1);

/**
 * Revised Romanization of Korean (국어의 로마자 표기법) for names and short text.
 *
 * Liaison (연음) is applied when a batchim is followed by a vowel-initial syllable,
 * and ㄴ/ㄹ assimilation is applied (신라 → silla, 한라 → halla, 설악 → seorak).
 * Nasalization such as 독립 → dongnip is not applied. Personal names are split into
 * surname and given name first, so liaison does not cross that boundary
 * (박은별 → Bak Eunbyeol, not Bageunbyeol).
 */
final class Romanize
{
    /** @var list<string> */
    private const INITIAL = [
        'g', 'kk', 'n', 'd', 'tt', 'r', 'm', 'b', 'pp', 's', 'ss', '', 'j', 'jj', 'ch', 'k', 't', 'p', 'h',
    ];

    /** @var list<string> */
    private const MEDIAL = [
        'a', 'ae', 'ya', 'yae', 'eo', 'e', 'yeo', 'ye', 'o', 'wa', 'wae', 'oe', 'yo', 'u', 'wo', 'we', 'wi', 'yu', 'eu', 'ui', 'i',
    ];

    /** @var list<string> */
    private const FINAL = [
        '', 'k', 'k', 'k', 'n', 'n', 'n', 't',
        'l', 'k', 'm', 'l', 'l', 'l', 'p', 'l',
        'm', 'p', 'p', 't', 't', 'ng', 't', 't',
        'k', 't', 'p', 't',
    ];

    /**
     * Jongseong index => choseong index, used when the batchim moves onto the next syllable.
     * ㅇ (index 21) stays as ng and is omitted here.
     *
     * @var array<int, int>
     */
    private const JONG_TO_CHO = [
        1 => 0,
        2 => 1,
        4 => 2,
        7 => 3,
        8 => 5,
        16 => 6,
        17 => 7,
        19 => 9,
        20 => 10,
        22 => 12,
        23 => 14,
        24 => 15,
        25 => 16,
        26 => 17,
        27 => 18,
    ];

    /** @var list<string> */
    private const COMPOUND_SURNAMES = [
        '강전', '남궁', '독고', '동방', '망절', '사공', '사마', '서문', '선우', '소봉', '어금', '장곡', '제갈', '황보', '황목',
    ];

    /**
     * Spellings often printed on cards and in European inboxes.
     * Passport / Revised Romanization stays the default suggestion.
     *
     * @var array<string, string>
     */
    private const CONVENTIONAL_SURNAMES = [
        '김' => 'Kim',
        '이' => 'Lee',
        '박' => 'Park',
        '최' => 'Choi',
        '정' => 'Jung',
        '강' => 'Kang',
        '조' => 'Cho',
        '윤' => 'Yoon',
        '임' => 'Lim',
        '오' => 'Oh',
        '서' => 'Suh',
        '신' => 'Shin',
        '권' => 'Kwon',
        '안' => 'Ahn',
        '유' => 'Yoo',
        '전' => 'Jeon',
        '고' => 'Ko',
        '문' => 'Moon',
        '노' => 'Noh',
        '곽' => 'Kwak',
        '성' => 'Sung',
        '주' => 'Joo',
        '우' => 'Woo',
        '현' => 'Hyun',
        '변' => 'Byun',
        '선' => 'Sun',
        '명' => 'Myung',
        '기' => 'Ki',
        '공' => 'Kong',
        '육' => 'Yook',
        '국' => 'Kook',
        '구' => 'Koo',
        '남궁' => 'Namgung',
        '선우' => 'Seonwoo',
        '제갈' => 'Jegal',
        '황보' => 'Hwangbo',
        '독고' => 'Dokgo',
        '사공' => 'Sagong',
        '서문' => 'Seomun',
    ];

    public static function text(string $input): string
    {
        $input = trim($input);
        if ($input === '') {
            return '';
        }
        $out = preg_replace_callback('/[가-힣]+/u', static function (array $m): string {
            return self::romanizeSyllableRun($m[0]);
        }, $input);

        return trim(preg_replace('/[ \t]+/u', ' ', $out ?? $input) ?? $input);
    }

    public static function name(string $input): string
    {
        $compact = self::compactName($input);
        if ($compact === null) {
            $out = preg_replace_callback('/[가-힣]+/u', static function (array $m): string {
                return self::formatPersonalName($m[0]);
            }, trim($input));

            return trim(preg_replace('/\s+/u', ' ', $out ?? '') ?? '');
        }

        return self::formatPersonalName($compact);
    }

    public static function conventionalName(string $input): ?string
    {
        $compact = self::compactName($input);
        if ($compact === null) {
            return null;
        }
        [$surname, $given] = self::splitSurname($compact);
        if (!isset(self::CONVENTIONAL_SURNAMES[$surname])) {
            return null;
        }
        $givenRom = $given === '' ? '' : self::ucfirstRom(self::romanizeSyllableRun($given));
        $full = trim(self::CONVENTIONAL_SURNAMES[$surname] . ' ' . $givenRom);
        if (strcasecmp($full, self::formatPersonalName($compact)) === 0) {
            return null;
        }

        return $full;
    }

    public static function hyphenatedName(string $input): ?string
    {
        $compact = self::compactName($input);
        if ($compact === null) {
            return null;
        }
        [$surname, $given] = self::splitSurname($compact);
        $glen = mb_strlen($given, 'UTF-8');
        if ($glen < 2) {
            return null;
        }
        $parts = [];
        for ($i = 0; $i < $glen; $i++) {
            $parts[] = self::romanizeSyllableRun(mb_substr($given, $i, 1, 'UTF-8'));
        }
        $givenRom = self::ucfirstRom($parts[0]) . '-' . implode('-', array_slice($parts, 1));
        $full = self::ucfirstRom(self::romanizeSyllableRun($surname)) . ' ' . $givenRom;
        if (strcasecmp($full, self::formatPersonalName($compact)) === 0) {
            return null;
        }

        return $full;
    }

    private static function compactName(string $input): ?string
    {
        $trim = trim($input);
        if ($trim === '') {
            return null;
        }
        $compact = preg_replace('/\s+/u', '', $trim) ?? '';
        if (!preg_match('/^[가-힣]{1,8}$/u', $compact)) {
            return null;
        }

        return $compact;
    }

    private static function formatPersonalName(string $hangul): string
    {
        if ($hangul === '') {
            return '';
        }
        if (mb_strlen($hangul, 'UTF-8') === 1) {
            return self::ucfirstRom(self::romanizeSyllableRun($hangul));
        }
        [$surname, $given] = self::splitSurname($hangul);
        $parts = [self::ucfirstRom(self::romanizeSyllableRun($surname))];
        if ($given !== '') {
            $parts[] = self::ucfirstRom(self::romanizeSyllableRun($given));
        }

        return implode(' ', $parts);
    }

    /** @return array{0: string, 1: string} */
    private static function splitSurname(string $hangul): array
    {
        $len = mb_strlen($hangul, 'UTF-8');
        if ($len >= 3) {
            $two = mb_substr($hangul, 0, 2, 'UTF-8');
            if (in_array($two, self::COMPOUND_SURNAMES, true)) {
                return [$two, mb_substr($hangul, 2, null, 'UTF-8')];
            }
        }
        if ($len >= 2) {
            return [mb_substr($hangul, 0, 1, 'UTF-8'), mb_substr($hangul, 1, null, 'UTF-8')];
        }

        return [$hangul, ''];
    }

    private static function ucfirstRom(string $rom): string
    {
        if ($rom === '') {
            return '';
        }

        return strtoupper(substr($rom, 0, 1)) . substr($rom, 1);
    }

    private static function romanizeSyllableRun(string $hangul): string
    {
        $syllables = [];
        $len = mb_strlen($hangul, 'UTF-8');
        for ($i = 0; $i < $len; $i++) {
            $code = mb_ord(mb_substr($hangul, $i, 1, 'UTF-8'), 'UTF-8');
            if ($code < 0xAC00 || $code > 0xD7A3) {
                continue;
            }
            $idx = $code - 0xAC00;
            $syllables[] = [
                'cho' => intdiv($idx, 588),
                'jung' => intdiv($idx % 588, 28),
                'jong' => $idx % 28,
            ];
        }
        if ($syllables === []) {
            return '';
        }

        $n = count($syllables);
        for ($i = 0; $i < $n - 1; $i++) {
            $jong = $syllables[$i]['jong'];
            if ($jong === 0 || $jong === 21 || $syllables[$i + 1]['cho'] !== 11) {
                continue;
            }
            if (!isset(self::JONG_TO_CHO[$jong])) {
                continue;
            }
            $syllables[$i + 1]['cho'] = self::JONG_TO_CHO[$jong];
            $syllables[$i]['jong'] = 0;
        }

        $initials = [];
        $medials = [];
        $finals = [];
        foreach ($syllables as $s) {
            $initials[] = self::INITIAL[$s['cho']];
            $medials[] = self::MEDIAL[$s['jung']];
            $finals[] = self::FINAL[$s['jong']];
        }

        for ($i = 1; $i < $n; $i++) {
            if ($initials[$i] !== 'r') {
                continue;
            }
            if ($finals[$i - 1] === 'n' || $finals[$i - 1] === 'l') {
                $initials[$i] = 'l';
                if ($finals[$i - 1] === 'n') {
                    $finals[$i - 1] = 'l';
                }
            }
        }

        $out = '';
        for ($i = 0; $i < $n; $i++) {
            $out .= $initials[$i] . $medials[$i] . $finals[$i];
        }

        return $out;
    }
}
