<?php

declare(strict_types=1);

final class Contacts
{
    private const NETWORKS = ['instagram', 'kakaotalk', 'linkedin', 'facebook', 'x', 'youtube', 'tiktok', 'wechat', 'line', 'other'];

    /** @return array<string, mixed> */
    public static function blankOld(): array
    {
        return [
            'name_ko' => '',
            'name_roman' => '',
            'company' => '',
            'role_title' => '',
            'category' => '',
            'website' => '',
            'met_where' => '',
            'met_on' => '',
            'notes' => '',
            'follow_up_on' => '',
            'ocr_text' => '',
            'tags' => '',
            'emails' => ['', ''],
            'phones' => ['', ''],
            'socials' => [
                ['network' => 'instagram', 'handle' => ''],
                ['network' => 'kakaotalk', 'handle' => ''],
                ['network' => 'linkedin', 'handle' => ''],
            ],
        ];
    }

    /** @param array<string, mixed> $contact */
    public static function oldFromContact(array $contact): array
    {
        $old = self::blankOld();
        foreach (['name_ko', 'name_roman', 'company', 'role_title', 'category', 'website', 'met_where', 'notes', 'ocr_text'] as $key) {
            $old[$key] = (string) ($contact[$key] ?? '');
        }
        $old['met_on'] = (string) ($contact['met_on'] ?? '');
        $old['follow_up_on'] = (string) ($contact['follow_up_on'] ?? '');
        $old['tags'] = implode(', ', $contact['tags'] ?? []);
        $old['emails'] = self::padList($contact['emails'] ?? [], 2, '');
        $old['phones'] = self::padList($contact['phones'] ?? [], 2, '');
        $socials = $contact['socials'] ?? [];
        $old['socials'] = self::padList($socials, 3, ['network' => 'instagram', 'handle' => '']);

        return $old;
    }

    /**
     * @param array<string, mixed> $post
     * @return array{data: array<string, mixed>, errors: array<string, string>, old: array<string, mixed>}
     */
    public static function fromPost(array $post): array
    {
        $old = self::blankOld();
        $old['name_ko'] = trim((string) ($post['name_ko'] ?? ''));
        $old['name_roman'] = trim((string) ($post['name_roman'] ?? ''));
        $old['company'] = trim((string) ($post['company'] ?? ''));
        $old['role_title'] = trim((string) ($post['role_title'] ?? ''));
        $old['category'] = trim((string) ($post['category'] ?? ''));
        $old['website'] = trim((string) ($post['website'] ?? ''));
        $old['met_where'] = trim((string) ($post['met_where'] ?? ''));
        $old['met_on'] = trim((string) ($post['met_on'] ?? ''));
        $old['follow_up_on'] = trim((string) ($post['follow_up_on'] ?? ''));
        $old['notes'] = trim((string) ($post['notes'] ?? ''));
        $old['ocr_text'] = trim((string) ($post['ocr_text'] ?? ''));
        $old['tags'] = trim((string) ($post['tags'] ?? ''));

        $emails = [];
        foreach ((array) ($post['emails'] ?? []) as $email) {
            $emails[] = trim((string) $email);
        }
        $old['emails'] = self::padList($emails, 2, '');

        $phones = [];
        foreach ((array) ($post['phones'] ?? []) as $phone) {
            $phones[] = trim((string) $phone);
        }
        $old['phones'] = self::padList($phones, 2, '');

        $networks = (array) ($post['social_network'] ?? []);
        $handles = (array) ($post['social_handle'] ?? []);
        $socials = [];
        foreach ($handles as $i => $handle) {
            $network = (string) ($networks[$i] ?? 'other');
            if (!in_array($network, self::NETWORKS, true)) {
                $network = 'other';
            }
            $socials[] = ['network' => $network, 'handle' => trim((string) $handle)];
        }
        $old['socials'] = self::padList($socials, 3, ['network' => 'instagram', 'handle' => '']);

        $errors = [];
        $data = [
            'name_ko' => self::clip($old['name_ko'], 100),
            'name_roman' => self::clip($old['name_roman'], 150),
            'company' => self::clip($old['company'], 200),
            'role_title' => self::clip($old['role_title'], 150),
            'category' => self::clip($old['category'], 100),
            'met_where' => self::clip($old['met_where'], 200),
            'notes' => self::clip($old['notes'], 8000),
            'ocr_text' => self::clip($old['ocr_text'], 20000),
            'met_on' => self::dateOrNull($old['met_on'], 'met_on', $errors),
            'follow_up_on' => self::dateOrNull($old['follow_up_on'], 'follow_up_on', $errors),
            'website' => self::websiteOrEmpty($old['website'], $errors),
        ];

        $cleanEmails = [];
        foreach ($old['emails'] as $email) {
            if ($email === '') {
                continue;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 200) {
                $errors['emails'] = 'email_invalid';
                continue;
            }
            $cleanEmails[] = strtolower($email);
        }
        $data['emails'] = array_values(array_unique($cleanEmails));

        $cleanPhones = [];
        foreach ($old['phones'] as $phone) {
            if ($phone === '') {
                continue;
            }
            if (mb_strlen($phone) > 40) {
                $errors['phones'] = 'phone_invalid';
                continue;
            }
            $cleanPhones[] = $phone;
        }
        $data['phones'] = array_values(array_unique($cleanPhones));

        $cleanSocials = [];
        foreach ($old['socials'] as $social) {
            $handle = ltrim(trim((string) $social['handle']), '@');
            if ($handle === '') {
                continue;
            }
            $cleanSocials[] = [
                'network' => $social['network'],
                'handle' => self::clip($handle, 200),
            ];
        }
        $data['socials'] = $cleanSocials;

        $tags = [];
        foreach (preg_split('/[,，]+/u', $old['tags']) ?: [] as $tag) {
            $tag = trim($tag);
            if ($tag === '') {
                continue;
            }
            $tags[] = self::clip($tag, 64);
        }
        $data['tags'] = array_values(array_unique($tags));
        if (count($data['tags']) > 20) {
            $data['tags'] = array_slice($data['tags'], 0, 20);
        }

        if ($data['name_ko'] === '' && $data['name_roman'] === '' && $data['company'] === '' && $data['emails'] === [] && $data['phones'] === []) {
            $errors['form'] = 'form_need_one';
        }

        return ['data' => $data, 'errors' => $errors, 'old' => $old];
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data, int $userId): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $id = self::insertContact($pdo, $data, $userId);
            self::replaceChildren($pdo, $id, $data);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $id;
    }

    /** @param array<string, mixed> $data */
    public static function update(int $id, array $data): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $sql = 'UPDATE contacts SET name_ko=?, name_roman=?, company=?, role_title=?, category=?, website=?, met_where=?, met_on=?, notes=?, follow_up_on=?, ocr_text=?, search_text=? WHERE id=?';
            $stmt = $pdo->prepare($sql);
            $stmt->execute(self::contactValues($data, $id));
            self::replaceChildren($pdo, $id, $data);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function delete(int $id): void
    {
        Photos::deleteForContact($id);
        $stmt = Database::pdo()->prepare('DELETE FROM contacts WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function clearFollowUp(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE contacts SET follow_up_on = NULL WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM contacts WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['emails'] = self::columnList('contact_emails', 'email', $id);
        $row['phones'] = self::columnList('contact_phones', 'phone', $id);
        $socials = Database::pdo()->prepare('SELECT network, handle FROM contact_socials WHERE contact_id = ? ORDER BY position, id');
        $socials->execute([$id]);
        $row['socials'] = $socials->fetchAll();
        $tags = Database::pdo()->prepare('SELECT tag FROM contact_tags WHERE contact_id = ? ORDER BY tag');
        $tags->execute([$id]);
        $row['tags'] = $tags->fetchAll(PDO::FETCH_COLUMN);
        $photos = Database::pdo()->prepare('SELECT id, side, mime, original_name FROM contact_photos WHERE contact_id = ? ORDER BY side, id');
        $photos->execute([$id]);
        $row['photos'] = $photos->fetchAll();

        return $row;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{rows: list<array<string, mixed>>, total: int, page: int, pages: int}
     */
    public static function search(array $filters): array
    {
        [$whereSql, $params, $order] = self::where($filters);
        $pdo = Database::pdo();
        $count = $pdo->prepare("SELECT COUNT(*) FROM contacts c WHERE {$whereSql}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $per = 30;
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, (int) ($filters['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $per;
        $sql = "SELECT c.*,
            (SELECT email FROM contact_emails e WHERE e.contact_id = c.id ORDER BY position, id LIMIT 1) AS primary_email,
            (SELECT phone FROM contact_phones p WHERE p.contact_id = c.id ORDER BY position, id LIMIT 1) AS primary_phone,
            (SELECT id FROM contact_photos ph WHERE ph.contact_id = c.id ORDER BY FIELD(ph.side, 'front', 'back'), ph.id LIMIT 1) AS photo_id,
            (SELECT GROUP_CONCAT(tag ORDER BY tag SEPARATOR '" . "\x1e" . "') FROM contact_tags t WHERE t.contact_id = c.id) AS tags_packed
            FROM contacts c WHERE {$whereSql} ORDER BY {$order} LIMIT {$per} OFFSET {$offset}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $packed = (string) ($row['tags_packed'] ?? '');
            $row['tags'] = $packed === '' ? [] : explode("\x1e", $packed);
            $rows[] = $row;
        }

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /** @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public static function exportRows(array $filters): array
    {
        [$whereSql, $params, $order] = self::where($filters);
        $pdo = Database::pdo();
        $pdo->exec('SET SESSION group_concat_max_len = 16384');
        $sql = "SELECT c.*,
            (SELECT GROUP_CONCAT(email ORDER BY position SEPARATOR '; ') FROM contact_emails e WHERE e.contact_id = c.id) AS emails_joined,
            (SELECT GROUP_CONCAT(phone ORDER BY position SEPARATOR '; ') FROM contact_phones p WHERE p.contact_id = c.id) AS phones_joined,
            (SELECT GROUP_CONCAT(CONCAT(network, ':', handle) ORDER BY position SEPARATOR '; ') FROM contact_socials s WHERE s.contact_id = c.id) AS socials_joined,
            (SELECT GROUP_CONCAT(tag ORDER BY tag SEPARATOR '; ') FROM contact_tags t WHERE t.contact_id = c.id) AS tags_joined
            FROM contacts c WHERE {$whereSql} ORDER BY {$order} LIMIT 20000";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** @return list<string> */
    public static function tags(): array
    {
        return Database::pdo()->query('SELECT tag FROM contact_tags GROUP BY tag ORDER BY COUNT(*) DESC, tag LIMIT 80')->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return list<string> */
    public static function categories(): array
    {
        return Database::pdo()->query("SELECT DISTINCT category FROM contacts WHERE category <> '' ORDER BY category LIMIT 80")->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return list<string> */
    public static function companies(): array
    {
        return Database::pdo()->query("SELECT DISTINCT company FROM contacts WHERE company <> '' ORDER BY company LIMIT 80")->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function dueCount(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM contacts WHERE follow_up_on IS NOT NULL AND follow_up_on <= CURDATE()')->fetchColumn();
    }

    /**
     * @param list<string> $emails
     * @param list<string> $phones
     * @return list<array{id: int, name_ko: string, name_roman: string, company: string}>
     */
    public static function duplicates(int $exceptId, array $emails, array $phones): array
    {
        $ids = [];
        $pdo = Database::pdo();
        if ($emails !== []) {
            $marks = implode(',', array_fill(0, count($emails), '?'));
            $stmt = $pdo->prepare("SELECT DISTINCT contact_id FROM contact_emails WHERE contact_id <> ? AND email IN ({$marks})");
            $stmt->execute(array_merge([$exceptId], $emails));
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
                $ids[(int) $id] = true;
            }
        }
        if ($phones !== []) {
            $want = [];
            foreach ($phones as $phone) {
                $key = self::phoneKey($phone);
                if ($key !== '') {
                    $want[$key] = true;
                }
            }
            if ($want !== []) {
                $stmt = $pdo->prepare('SELECT contact_id, phone FROM contact_phones WHERE contact_id <> ?');
                $stmt->execute([$exceptId]);
                foreach ($stmt->fetchAll() as $row) {
                    $key = self::phoneKey((string) $row['phone']);
                    if ($key !== '' && isset($want[$key])) {
                        $ids[(int) $row['contact_id']] = true;
                    }
                }
            }
        }
        if ($ids === []) {
            return [];
        }
        $idList = array_keys($ids);
        $marks = implode(',', array_fill(0, count($idList), '?'));
        $stmt = $pdo->prepare("SELECT id, name_ko, name_roman, company FROM contacts WHERE id IN ({$marks}) ORDER BY updated_at DESC");
        $stmt->execute($idList);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'name_ko' => (string) $row['name_ko'],
                'name_roman' => (string) $row['name_roman'],
                'company' => (string) $row['company'],
            ];
        }

        return $out;
    }

    /** @param array<string, mixed> $filters
     * @return array{0: string, 1: array<string, string>, 2: string}
     */
    private static function where(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $tokens = preg_split('/\s+/u', mb_strtolower($q)) ?: [];
            $i = 0;
            foreach ($tokens as $token) {
                if ($token === '') {
                    continue;
                }
                $ph = 'q' . $i;
                $where[] = "c.search_text LIKE :{$ph} ESCAPE '\\\\'";
                $params[$ph] = '%' . self::likeEscape($token) . '%';
                $i++;
                if ($i >= 8) {
                    break;
                }
            }
        }
        $tag = trim((string) ($filters['tag'] ?? ''));
        if ($tag !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM contact_tags tg WHERE tg.contact_id = c.id AND tg.tag = :tag)';
            $params['tag'] = $tag;
        }
        $category = trim((string) ($filters['category'] ?? ''));
        if ($category !== '') {
            $where[] = 'c.category = :category';
            $params['category'] = $category;
        }
        $company = trim((string) ($filters['company'] ?? ''));
        if ($company !== '') {
            $where[] = "c.company LIKE :company ESCAPE '\\\\'";
            $params['company'] = '%' . self::likeEscape($company) . '%';
        }
        foreach (['met_from' => '>=', 'met_to' => '<='] as $key => $op) {
            $value = trim((string) ($filters[$key] ?? ''));
            $dt = DateTime::createFromFormat('Y-m-d', $value);
            if ($value !== '' && $dt && $dt->format('Y-m-d') === $value) {
                $where[] = "c.met_on {$op} :{$key}";
                $params[$key] = $value;
            }
        }
        $follow = (string) ($filters['followup'] ?? '');
        if ($follow === 'due') {
            $where[] = 'c.follow_up_on IS NOT NULL AND c.follow_up_on <= CURDATE()';
        } elseif ($follow === 'overdue') {
            $where[] = 'c.follow_up_on IS NOT NULL AND c.follow_up_on < CURDATE()';
        } elseif ($follow === 'upcoming') {
            $where[] = 'c.follow_up_on IS NOT NULL AND c.follow_up_on >= CURDATE()';
        }
        $order = $follow !== ''
            ? 'c.follow_up_on ASC, c.id DESC'
            : 'c.updated_at DESC, c.id DESC';

        return [implode(' AND ', $where), $params, $order];
    }

    /** @param array<string, mixed> $data */
    private static function insertContact(PDO $pdo, array $data, int $userId): int
    {
        $sql = 'INSERT INTO contacts (name_ko, name_roman, company, role_title, category, website, met_where, met_on, notes, follow_up_on, ocr_text, search_text, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        $values = self::contactValues($data, null);
        $values[] = $userId > 0 ? $userId : null;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);

        return (int) $pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     * @return list<mixed>
     */
    private static function contactValues(array $data, ?int $id): array
    {
        $values = [
            $data['name_ko'],
            $data['name_roman'],
            $data['company'],
            $data['role_title'],
            $data['category'],
            $data['website'],
            $data['met_where'],
            $data['met_on'],
            $data['notes'] !== '' ? $data['notes'] : null,
            $data['follow_up_on'],
            $data['ocr_text'] !== '' ? $data['ocr_text'] : null,
            self::searchText($data),
        ];
        if ($id !== null) {
            $values[] = $id;
        }

        return $values;
    }

    /** @param array<string, mixed> $data */
    private static function replaceChildren(PDO $pdo, int $id, array $data): void
    {
        foreach (['contact_emails', 'contact_phones', 'contact_socials', 'contact_tags'] as $table) {
            $pdo->prepare("DELETE FROM {$table} WHERE contact_id = ?")->execute([$id]);
        }
        $email = $pdo->prepare('INSERT INTO contact_emails (contact_id, email, position) VALUES (?, ?, ?)');
        foreach (array_values($data['emails']) as $i => $value) {
            $email->execute([$id, $value, $i]);
        }
        $phone = $pdo->prepare('INSERT INTO contact_phones (contact_id, phone, position) VALUES (?, ?, ?)');
        foreach (array_values($data['phones']) as $i => $value) {
            $phone->execute([$id, $value, $i]);
        }
        $social = $pdo->prepare('INSERT INTO contact_socials (contact_id, network, handle, position) VALUES (?, ?, ?, ?)');
        foreach (array_values($data['socials']) as $i => $value) {
            $social->execute([$id, $value['network'], $value['handle'], $i]);
        }
        $tag = $pdo->prepare('INSERT INTO contact_tags (contact_id, tag) VALUES (?, ?)');
        foreach ($data['tags'] as $value) {
            $tag->execute([$id, $value]);
        }
    }

    /** @param array<string, mixed> $data */
    private static function searchText(array $data): string
    {
        $chunks = [
            $data['name_ko'], $data['name_roman'], $data['company'], $data['role_title'],
            $data['category'], $data['website'], $data['met_where'], $data['notes'], $data['ocr_text'],
        ];
        foreach ($data['emails'] as $email) {
            $chunks[] = $email;
        }
        foreach ($data['phones'] as $phone) {
            $chunks[] = $phone;
        }
        foreach ($data['socials'] as $social) {
            $chunks[] = $social['network'] . ' ' . $social['handle'];
        }
        foreach ($data['tags'] as $tag) {
            $chunks[] = $tag;
        }
        $text = mb_strtolower(implode("\n", array_filter($chunks, static fn ($v): bool => is_string($v) && $v !== '')));

        return mb_substr($text, 0, 60000);
    }

    /** @return list<string> */
    private static function columnList(string $table, string $column, int $id): array
    {
        if (!in_array($table, ['contact_emails', 'contact_phones'], true) || !in_array($column, ['email', 'phone'], true)) {
            return [];
        }
        $stmt = Database::pdo()->prepare("SELECT {$column} FROM {$table} WHERE contact_id = ? ORDER BY position, id");
        $stmt->execute([$id]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    private static function clip(string $value, int $max): string
    {
        if (mb_strlen($value) <= $max) {
            return $value;
        }

        return mb_substr($value, 0, $max);
    }

    /** @param array<string, string> $errors */
    private static function dateOrNull(string $value, string $key, array &$errors): ?string
    {
        if ($value === '') {
            return null;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $value);
        if (!$dt || $dt->format('Y-m-d') !== $value) {
            $errors[$key] = 'date_invalid';

            return null;
        }

        return $value;
    }

    /** @param array<string, string> $errors */
    private static function websiteOrEmpty(string $value, array &$errors): string
    {
        if ($value === '') {
            return '';
        }
        if (!preg_match('#^https?://#i', $value)) {
            if (preg_match('/^[^\s]+\.[^\s]{2,}$/u', $value)) {
                $value = 'https://' . $value;
            } else {
                $errors['website'] = 'website_invalid';

                return '';
            }
        }
        if (mb_strlen($value) > 300) {
            $errors['website'] = 'website_invalid';

            return '';
        }

        return $value;
    }

    private static function likeEscape(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    private static function phoneKey(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '82') && strlen($digits) >= 10) {
            $digits = '0' . substr($digits, 2);
        }

        return strlen($digits) >= 8 ? $digits : '';
    }

    /**
     * @param list<mixed> $items
     * @return list<mixed>
     */
    private static function padList(array $items, int $min, mixed $blank): array
    {
        $items = array_values($items);
        while (count($items) < $min) {
            $items[] = $blank;
        }

        return $items;
    }
}
