<?php

declare(strict_types=1);

require_once __DIR__ . '/Romanize.php';

/**
 * Turns raw OCR text from a business card into suggested contact fields.
 * The caller reviews every value before it is saved.
 */
final class CardParser
{
    private const EMAIL_RE = '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/iu';

    private const URL_RE = '#(?:(?:https?://|www\.)[^\s<>"\']+|(?<!@)\b[a-z0-9][a-z0-9\-]*\.(?:co\.kr|co\.uk|com|net|org|io|eu|kr|de|fr|shop|me)(?![A-Za-z0-9])(?:/[^\s<>"\']*)?)#iu';

    /** @var list<string> */
    private const PHONE_RES = [
        '/(?<![\d])(?:\+?\s*82)[\s\-.]*0?1[016789][\s\-.]*\d{3,4}[\s\-.]*\d{4}(?![\d])/u',
        '/(?<![\d])\(?0(?:10|11|16|17|18|19|70|50|2|3[1-3]|4[1-4]|5[1-5]|6[1-4])\)?[\s\-.]*\d{3,4}[\s\-.]*\d{4}(?![\d])/u',
        '/(?<![\d])\+\d{1,3}(?:[\s\-.]?\d){7,14}(?![\d])/u',
    ];

    private const ROLE_RE = '/대표이사|대표|상무|전무|이사|부장|차장|과장|대리|주임|팀장|실장|본부장|원장|매니저|디렉터|프로듀서|큐레이터|도슨트|사회자|마케터|에디터|MD\b|CEO|CTO|CFO|COO|Founder|Co-founder|Director|Manager|President|Officer|\bHead\b|\bBuyer\b|Designer|Producer|Curator/iu';

    /** @var array<string, string> */
    private const SOCIAL_LABELS = [
        'instagram' => '/(?:instagram|인스타그램|인스타|\bIG\b)(?!\.)\s*[:：\-]?\s*@?([A-Za-z0-9._]{2,30})/iu',
        'kakaotalk' => '/(?:kakaotalk|kakao|카카오톡|카카오|카톡)(?!\.)\s*(?:id|아이디)?\s*[:：\-]?\s*@?([A-Za-z0-9._\-]{2,50})/iu',
        'linkedin' => '/(?:linkedin|링크드인)(?!\.)\s*[:：\-]?\s*@?([A-Za-z0-9._\-]{2,80})/iu',
        'wechat' => '/(?:wechat|weixin|위챗)(?!\.)\s*(?:id|아이디)?\s*[:：\-]?\s*@?([A-Za-z0-9._\-]{2,50})/iu',
        'line' => '/(?:\bline\b|라인)(?!\.)\s*(?:id|아이디)?\s*[:：\-]?\s*@?([A-Za-z0-9._\-]{2,50})/iu',
        'tiktok' => '/(?:tiktok|틱톡)(?!\.)\s*[:：\-]?\s*@?([A-Za-z0-9._]{2,30})/iu',
        'x' => '/(?:twitter)(?!\.)\s*[:：\-]?\s*@?([A-Za-z0-9_]{2,30})/iu',
        'youtube' => '/(?:youtube|유튜브)(?!\.)\s*[:：\-]?\s*@?([A-Za-z0-9._\-]{2,50})/iu',
        'facebook' => '/(?:facebook|페이스북)(?!\.)\s*[:：\-]?\s*@?([A-Za-z0-9._]{2,50})/iu',
    ];

    /** @var array<string, string> */
    private const CATEGORY_RULES = [
        'K-beauty' => '/k[\s\-]?beauty|화장품|코스메틱|스킨케어|skincare|cosmetic|뷰티/iu',
        'Fashion' => '/패션|fashion|의류|apparel/iu',
        'Food' => '/식품|식음료|\bfood\b|f&b/iu',
        'Clinic' => '/클리닉|피부과|clinic|dermat/iu',
        'Media' => '/미디어|매거진|방송|\bpress\b|\bmedia\b/iu',
    ];

    /**
     * @return array{
     *   name_ko: string,
     *   name_roman: string,
     *   company: string,
     *   role: string,
     *   category: string,
     *   emails: list<string>,
     *   phones: list<string>,
     *   website: string,
     *   socials: list<array{network: string, handle: string}>,
     *   romanization_rr: string,
     *   romanization_conventional: ?string,
     *   romanization_hyphen: ?string,
     *   alternates: list<string>,
     *   ocr_text: string
     * }
     */
    public static function suggest(string $text): array
    {
        $parsed = self::parse($text);
        $parsed['romanization_rr'] = '';
        $parsed['romanization_conventional'] = null;
        $parsed['romanization_hyphen'] = null;
        $parsed['alternates'] = [];
        if ($parsed['name_ko'] === '') {
            return $parsed;
        }
        $rr = Romanize::name($parsed['name_ko']);
        $conventional = Romanize::conventionalName($parsed['name_ko']);
        $hyphen = Romanize::hyphenatedName($parsed['name_ko']);
        $parsed['romanization_rr'] = $rr;
        $parsed['romanization_conventional'] = $conventional;
        $parsed['romanization_hyphen'] = $hyphen;
        if ($parsed['name_roman'] === '') {
            $parsed['name_roman'] = $rr;
        }
        $alts = [];
        foreach ([$rr, $conventional, $hyphen] as $alt) {
            if (is_string($alt) && $alt !== '' && strcasecmp($alt, $parsed['name_roman']) !== 0) {
                $alts[] = $alt;
            }
        }
        $parsed['alternates'] = array_values(array_unique($alts));

        return $parsed;
    }

    /**
     * @return array{
     *   name_ko: string,
     *   name_roman: string,
     *   company: string,
     *   role: string,
     *   category: string,
     *   emails: list<string>,
     *   phones: list<string>,
     *   website: string,
     *   socials: list<array{network: string, handle: string}>,
     *   ocr_text: string
     * }
     */
    public static function parse(string $text): array
    {
        $original = self::prepare($text);
        $bucket = [
            'emails' => [],
            'phones' => [],
            'socials' => [],
            'website' => '',
        ];
        $content = [];
        foreach (self::lines($original) as $line) {
            $left = self::harvestLine($line, $bucket);
            if ($left !== '') {
                $content[] = $left;
            }
        }

        [$nameKo, $nameRoman, $company, $role] = self::classify($content);

        return [
            'name_ko' => $nameKo,
            'name_roman' => $nameRoman,
            'company' => $company,
            'role' => $role,
            'category' => self::category($original),
            'emails' => self::uniqueStrings($bucket['emails']),
            'phones' => self::uniqueStrings($bucket['phones']),
            'website' => $bucket['website'],
            'socials' => self::uniqueSocials($bucket['socials']),
            'ocr_text' => $original,
        ];
    }

    private static function prepare(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        if (function_exists('normalizer_normalize')) {
            $norm = normalizer_normalize($text, Normalizer::FORM_C);
            if (is_string($norm)) {
                $text = $norm;
            }
        }
        $text = mb_convert_kana($text, 'as', 'UTF-8');
        $text = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $text) ?? $text;
        $text = preg_replace('/([A-Za-z0-9])\s*\.\s*(?=[A-Za-z0-9])/u', '$1.', $text) ?? $text;
        $text = preg_replace('/([A-Za-z0-9._%+\-])@\s+(?=[A-Za-z0-9])/u', '$1@', $text) ?? $text;
        $text = preg_replace_callback(
            '/([A-Za-z0-9._%+\-]+)\s+@\s*([A-Za-z0-9.\-]+)/u',
            static function (array $m): string {
                $label = '/^(?:instagram|insta|kakaotalk|kakao|linkedin|twitter|facebook|youtube|tiktok|wechat|email|e-mail|web|website)$/i';
                if (preg_match($label, $m[1]) && !str_contains($m[1], '.')) {
                    return $m[0];
                }

                return $m[1] . '@' . $m[2];
            },
            $text
        ) ?? $text;

        return trim($text);
    }

    /** @return list<string> */
    private static function lines(string $text): array
    {
        $raw = preg_split('/\n+/u', $text) ?: [];
        $lines = [];
        foreach ($raw as $line) {
            $line = trim(preg_replace('/[ \t]+/u', ' ', $line) ?? '');
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /** @param array{emails: list<string>, phones: list<string>, socials: list<array{network: string, handle: string}>, website: string} $bucket */
    private static function harvestLine(string $line, array &$bucket): string
    {
        $line = preg_replace('/(?<![\d])\d{3}-\d{2}-\d{5}(?![\d])/', ' ', $line) ?? $line;
        $line = preg_replace('/(?<![\d])\d{6}-\d{7}(?![\d])/', ' ', $line) ?? $line;

        if (preg_match_all(self::EMAIL_RE, $line, $m)) {
            foreach ($m[0] as $email) {
                $bucket['emails'][] = strtolower($email);
            }
            $line = preg_replace(self::EMAIL_RE, ' ', $line) ?? $line;
        }

        foreach (self::SOCIAL_LABELS as $network => $re) {
            if (!preg_match_all($re, $line, $m, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($m as $hit) {
                $handle = self::cleanHandle($hit[1]);
                if ($handle === '' || self::isJunkHandle($handle)) {
                    continue;
                }
                $bucket['socials'][] = ['network' => $network, 'handle' => $handle];
            }
            $line = preg_replace($re, ' ', $line) ?? $line;
        }

        if (preg_match_all(self::URL_RE, $line, $m)) {
            foreach ($m[0] as $url) {
                self::classifyUrl($url, $bucket);
            }
            $line = preg_replace(self::URL_RE, ' ', $line) ?? $line;
        }

        $trim = trim($line);
        if (preg_match('/^@([A-Za-z0-9._]{2,30})$/', $trim, $m)) {
            $bucket['socials'][] = ['network' => 'instagram', 'handle' => $m[1]];

            return '';
        }

        foreach (self::PHONE_RES as $re) {
            if (!preg_match_all($re, $line, $m)) {
                continue;
            }
            foreach ($m[0] as $raw) {
                $phone = self::normalizePhone($raw);
                if ($phone !== null) {
                    $bucket['phones'][] = $phone;
                }
            }
            $line = preg_replace($re, ' ', $line) ?? $line;
        }

        return self::cleanLeftover($line);
    }

    /** @param array{emails: list<string>, phones: list<string>, socials: list<array{network: string, handle: string}>, website: string} $bucket */
    private static function classifyUrl(string $url, array &$bucket): void
    {
        $trim = rtrim(trim($url), '.,);');
        if ($trim === '') {
            return;
        }
        $absolute = preg_match('#^https?://#i', $trim) ? $trim : 'https://' . $trim;
        $host = strtolower((string) parse_url($absolute, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $path = (string) parse_url($absolute, PHP_URL_PATH);

        $map = [
            'instagram.com' => 'instagram',
            'instagr.am' => 'instagram',
            'linkedin.com' => 'linkedin',
            'facebook.com' => 'facebook',
            'fb.com' => 'facebook',
            'twitter.com' => 'x',
            'x.com' => 'x',
            'youtube.com' => 'youtube',
            'youtu.be' => 'youtube',
            'tiktok.com' => 'tiktok',
        ];
        foreach ($map as $domain => $network) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                $handle = self::handleFromPath($network, $path);
                if ($handle !== '') {
                    $bucket['socials'][] = ['network' => $network, 'handle' => $handle];
                }

                return;
            }
        }
        if ($bucket['website'] === '') {
            $bucket['website'] = preg_match('#^https?://#i', $trim) ? $trim : 'https://' . $trim;
        }
    }

    private static function handleFromPath(string $network, string $path): string
    {
        $segs = array_values(array_filter(explode('/', trim($path, '/')), static fn (string $s): bool => $s !== ''));
        if ($segs === []) {
            return '';
        }
        if ($network === 'linkedin') {
            $i = array_search('in', $segs, true);
            if ($i === false) {
                $i = array_search('company', $segs, true);
            }
            if ($i === false) {
                return '';
            }

            return self::cleanHandle(rawurldecode((string) ($segs[$i + 1] ?? '')));
        }
        $skip = ['p', 'reel', 'reels', 'stories', 'explore', 'share', 'intent'];
        if (in_array(strtolower($segs[0]), $skip, true)) {
            return self::cleanHandle(rawurldecode((string) ($segs[1] ?? '')));
        }

        return self::cleanHandle(rawurldecode($segs[0]));
    }

    private static function cleanHandle(string $handle): string
    {
        $handle = trim($handle);
        $handle = ltrim($handle, '@');

        return rtrim($handle, '.,);:·');
    }

    private static function isJunkHandle(string $handle): bool
    {
        return (bool) preg_match('/^(?:id|아이디|corp|inc|ltd|llc|co|company|gmbh)$/iu', $handle);
    }

    private static function normalizePhone(string $raw): ?string
    {
        $raw = trim($raw);
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        $len = strlen($digits);
        if ($len < 9 || $len > 15) {
            return null;
        }
        if (str_starts_with($digits, '82')) {
            $rest = substr($digits, 2);
            if ($rest !== '' && $rest[0] !== '0') {
                $rest = '0' . $rest;
            }
            $local = self::formatKoreanLocal($rest);
            if ($local !== null) {
                $intl = preg_replace('/^0/', '', $local) ?? $local;

                return '+82 ' . $intl;
            }
        }
        if (str_starts_with($digits, '0')) {
            return self::formatKoreanLocal($digits);
        }
        if (str_starts_with($raw, '+')) {
            $pretty = str_replace(['.', '(', ')'], ' ', $raw);
            $pretty = preg_replace('/\s+/', ' ', $pretty) ?? $pretty;

            return trim($pretty);
        }

        return null;
    }

    private static function formatKoreanLocal(string $digits): ?string
    {
        if (preg_match('/^(01[016789])(\d{3,4})(\d{4})$/', $digits, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }
        if (preg_match('/^(070|050)(\d{4})(\d{4})$/', $digits, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }
        if (preg_match('/^(02)(\d{3,4})(\d{4})$/', $digits, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }
        if (preg_match('/^(0\d{2})(\d{3,4})(\d{4})$/', $digits, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }

        return null;
    }

    private static function cleanLeftover(string $line): string
    {
        $line = trim(preg_replace('/\s+/u', ' ', $line) ?? '');
        $line = preg_replace('/^(?:mobile|mob|phone|tel|fax|email|e-mail|web|website|homepage)\s*[:：.\-]?\s*/iu', '', $line) ?? $line;
        $line = trim($line, " \t·|/\\-:");
        if ($line === '' || preg_match('/^[A-Za-z]$/', $line)) {
            return '';
        }
        if (preg_match('/^(?:mobile|mob|phone|tel|fax|email|e-mail|web|website|homepage|instagram|kakaotalk|kakao|linkedin|카카오톡|카카오|인스타그램|인스타|전화|휴대폰|휴대전화|이메일|메일)$/iu', $line)) {
            return '';
        }
        if (mb_strlen($line) < 2) {
            return '';
        }

        return $line;
    }

    /**
     * @param list<string> $lines
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    private static function classify(array $lines): array
    {
        $company = '';
        $companyScore = 0;
        $companyIdx = -1;
        $role = '';
        $roleScore = 0;
        $roleIdx = -1;
        $ko = [];
        $latin = [];

        foreach ($lines as $i => $line) {
            $cScore = self::companyScore($line);
            $preferHangul = $cScore === $companyScore && $cScore > 0
                && preg_match('/[가-힣]/u', $line)
                && !preg_match('/[가-힣]/u', $company);
            if ($cScore > $companyScore || $preferHangul) {
                $company = $line;
                $companyScore = $cScore;
                $companyIdx = $i;
            }
            if (preg_match(self::ROLE_RE, $line)) {
                $rScore = 10 + (preg_match('/[가-힣]/u', $line) ? 5 : 0) + (mb_strlen($line) <= 40 ? 2 : 0);
                if ($rScore > $roleScore) {
                    $role = $line;
                    $roleScore = $rScore;
                    $roleIdx = $i;
                }
            }
            $hangul = self::hangulPersonalName($line);
            if ($hangul !== null) {
                $ko[] = ['name' => $hangul, 'index' => $i];
            }
            $en = self::latinPersonalName($line);
            if ($en !== null) {
                $latin[] = ['name' => $en, 'index' => $i];
            }
        }

        $ko = array_values(array_filter($ko, static fn (array $c): bool => $c['index'] !== $roleIdx && $c['index'] !== $companyIdx));
        $latin = array_values(array_filter($latin, static fn (array $c): bool => $c['index'] !== $roleIdx && $c['index'] !== $companyIdx));

        if ($roleIdx !== -1 && $roleIdx === $companyIdx) {
            if (preg_match('/주식회사|유한회사|㈜|\(주\)|\b(?:Inc|Ltd|LLC|GmbH|Corp|Company|Co\.)\b/iu', $company)) {
                $role = '';
                $roleIdx = -1;
            } else {
                $company = '';
                $companyScore = 0;
                $companyIdx = -1;
            }
        }

        $nameKo = '';
        $nameKoIdx = null;
        $best = -1000;
        foreach ($ko as $cand) {
            $len = mb_strlen($cand['name']);
            $score = 20 - abs(3 - $len) * 4;
            if ($latin !== []) {
                $score -= abs($cand['index'] - $latin[0]['index']);
            }
            if ($score > $best) {
                $best = $score;
                $nameKo = $cand['name'];
                $nameKoIdx = $cand['index'];
            }
        }

        $nameRoman = '';
        $best = -1000;
        foreach ($latin as $cand) {
            $score = 10;
            if ($nameKoIdx !== null) {
                $score -= abs($cand['index'] - $nameKoIdx);
            }
            if ($score > $best) {
                $best = $score;
                $nameRoman = $cand['name'];
            }
        }

        return [$nameKo, $nameRoman, $companyScore > 0 ? $company : '', $role];
    }

    private static function companyScore(string $line): int
    {
        $score = 0;
        if (preg_match('/주식회사|유한회사|㈜|\(주\)/u', $line)) {
            $score += 8;
        } elseif (preg_match('/회사/u', $line)) {
            $score += 4;
        }
        if (preg_match('/\b(?:Inc\.?|Ltd\.?|LLC|GmbH|Corp\.?|Company|Co\.,?\s*Ltd\.?)\b/iu', $line)) {
            $score += 8;
        }
        if ($score === 0 && preg_match('/^[A-Z0-9 &.,\-]{4,}$/', $line) && str_word_count($line) >= 2 && !preg_match(self::ROLE_RE, $line)) {
            $score += 3;
        }
        if ($score > 0 && preg_match('/[가-힣]/u', $line)) {
            $score += 1;
        }

        return $score;
    }

    private static function hangulPersonalName(string $line): ?string
    {
        if (preg_match(self::ROLE_RE, $line)) {
            return null;
        }
        if (preg_match('/주식회사|유한회사|㈜|\(주\)|회사|\b(?:Inc|Ltd|Corp|GmbH)\b/iu', $line)) {
            return null;
        }
        $compact = preg_replace('/\s+/u', '', $line) ?? '';
        if (preg_match('/^[가-힣]{2,4}$/u', $compact)) {
            return $compact;
        }

        return null;
    }

    private static function latinPersonalName(string $line): ?string
    {
        if (preg_match(self::ROLE_RE, $line)) {
            return null;
        }
        if (preg_match('/\b(?:Inc|Ltd|LLC|GmbH|Corp|Company|Co\.)\b/iu', $line)) {
            return null;
        }
        $line = trim($line);
        if (preg_match("/^[A-Z][a-z]+(?:['-][A-Z][a-z]+)?(?:\s+[A-Z][a-z]+(?:['-][A-Z][a-z]+)?){1,3}$/", $line)) {
            return $line;
        }

        return null;
    }

    private static function category(string $text): string
    {
        foreach (self::CATEGORY_RULES as $label => $re) {
            if (preg_match($re, $text)) {
                return $label;
            }
        }

        return '';
    }

    /** @param list<string> $items
     * @return list<string>
     */
    private static function uniqueStrings(array $items): array
    {
        $out = [];
        $seen = [];
        foreach ($items as $item) {
            $key = mb_strtolower($item);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $item;
        }

        return $out;
    }

    /**
     * @param list<array{network: string, handle: string}> $items
     * @return list<array{network: string, handle: string}>
     */
    private static function uniqueSocials(array $items): array
    {
        $out = [];
        $seen = [];
        foreach ($items as $item) {
            $key = $item['network'] . '|' . mb_strtolower($item['handle']);
            if ($item['handle'] === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $item;
        }

        return $out;
    }
}
