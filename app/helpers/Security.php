<?php
/**
 * ELLCY — Security Helper
 * Handles CSRF, XSS escaping, input sanitization, rate limiting.
 */
class Security {
    public const BOOKING_LEAD_DAYS = 7;

    // ── Output escaping ─────────────────────────────────────────────
    public static function e(mixed $val): string {
        return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    // ── CSRF token ──────────────────────────────────────────────────
    public static function csrfToken(): string {
        // Vercel PHP functions do not share session files between instances.
        // Use a short-lived signed token there so a form rendered by one
        // instance can be safely submitted to another instance.
        if (self::isServerless()) {
            $expires = time() + 7200;
            $nonce = self::base64UrlEncode(random_bytes(24));
            $payload = 'csrf.v1.' . $expires . '.' . $nonce;
            return $payload . '.' . self::sign($payload);
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string {
        return '<input type="hidden" name="csrf_token" value="' . self::csrfToken() . '">';
    }

    public static function verifyCsrf(): bool {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($token) || $token === '') return false;
        if (self::isServerless()) {
            $parts = explode('.', $token);
            if (count($parts) !== 5 || $parts[0] !== 'csrf' || $parts[1] !== 'v1') return false;
            $expires = filter_var($parts[2], FILTER_VALIDATE_INT);
            if ($expires === false || $expires < time() || $expires > time() + 7500) return false;
            $payload = implode('.', array_slice($parts, 0, 4));
            return hash_equals(self::sign($payload), $parts[4]);
        }
        if (empty($_SESSION['csrf_token'])) return false;
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function requireCsrf(): void {
        if (!self::verifyCsrf()) {
            http_response_code(403);
            die(json_encode(['success' => false, 'message' => 'Invalid request token.']));
        }
    }

    // ── Stateless admin authentication for serverless hosting ──────
    public static function issueAdminCookie(array $user): void {
        if (!self::isServerless() || headers_sent()) return;
        $payload = self::base64UrlEncode(json_encode([
            'id'   => (int)$user['id'],
            'name' => (string)$user['name'],
            'role' => (string)$user['role'],
            'exp'  => time() + SESSION_LIFETIME,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $value = 'v1.' . $payload . '.' . self::sign('admin.v1.' . $payload);
        setcookie('ELLCYADMIN', $value, [
            'expires'  => time() + SESSION_LIFETIME,
            'path'     => APP_BASE !== '' ? APP_BASE . '/' : '/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function restoreAdminCookie(): bool {
        if (!self::isServerless()) return !empty($_SESSION['admin_id']);
        $token = $_COOKIE['ELLCYADMIN'] ?? '';
        if (!is_string($token) || $token === '') return false;
        $parts = explode('.', $token);
        if (count($parts) !== 3 || $parts[0] !== 'v1') return false;
        if (!hash_equals(self::sign('admin.v1.' . $parts[1]), $parts[2])) return false;
        $decoded = self::base64UrlDecode($parts[1]);
        if ($decoded === false) return false;
        $claims = json_decode($decoded, true);
        if (!is_array($claims)
            || empty($claims['id'])
            || !in_array($claims['role'] ?? '', ['admin', 'superadmin'], true)
            || (int)($claims['exp'] ?? 0) < time()) {
            return false;
        }
        $_SESSION['admin_id'] = (int)$claims['id'];
        $_SESSION['admin_name'] = (string)($claims['name'] ?? 'Admin');
        $_SESSION['admin_role'] = (string)$claims['role'];
        return true;
    }

    public static function clearAdminCookie(): void {
        if (headers_sent()) return;
        setcookie('ELLCYADMIN', '', [
            'expires'  => time() - 3600,
            'path'     => APP_BASE !== '' ? APP_BASE . '/' : '/',
            'secure'   => HTTPS_ACTIVE,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function isServerless(): bool {
        if (getenv('VERCEL') !== '1' && getenv('ELLCY_STATELESS_SESSIONS') !== '1') return false;
        // Never sign authentication or form tokens from public settings alone.
        return strlen(trim((string)getenv('ELLCY_SESSION_SECRET'))) >= 32
            || trim((string)getenv('ELLCY_ADMIN_PASSWORD_HASH')) !== ''
            || (string)DB_PASS !== '';
    }

    private static function signingKey(): string {
        $explicit = trim((string)getenv('ELLCY_SESSION_SECRET'));
        if (strlen($explicit) >= 32) return $explicit;
        // Existing production secrets provide a stable, non-public fallback.
        $material = (string)getenv('ELLCY_ADMIN_PASSWORD_HASH')
            . '|' . DB_PASS
            . '|' . (string)getenv('ELLCY_APP_ORIGIN');
        return hash('sha256', 'ellcy-serverless-session-v1|' . $material, true);
    }

    private static function sign(string $payload): string {
        return self::base64UrlEncode(hash_hmac('sha256', $payload, self::signingKey(), true));
    }

    private static function base64UrlEncode(string $value): string {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): string|false {
        $padding = strlen($value) % 4;
        if ($padding) $value .= str_repeat('=', 4 - $padding);
        return base64_decode(strtr($value, '-_', '+/'), true);
    }

    // ── Input sanitization ──────────────────────────────────────────
    public static function sanitizeString(string $input, int $maxLen = 500): string {
        $clean = strip_tags(trim($input));
        $clean = preg_replace('/[<>\'"\/\\\\]/', '', $clean);
        return mb_substr($clean, 0, $maxLen);
    }

    public static function sanitizePhone(string $phone): string {
        return preg_replace('/[^0-9+\-\s]/', '', trim($phone));
    }

    public static function sanitizeEmail(string $email): string|false {
        $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
    }

    public static function sanitizeInt(mixed $val, int $min = 0, int $max = PHP_INT_MAX): int {
        $int = filter_var($val, FILTER_VALIDATE_INT);
        if ($int === false) return $min;
        return max($min, min($max, (int)$int));
    }

    // ── Normalize an Indian mobile number to its bare 10-digit form.
    //    Returns '' if the input doesn't resolve to a valid number.
    //    Shared by validatePhone() and phone-OTP login lookups so a
    //    user typing "+91 98765 43210", "919876543210" or
    //    "9876543210" always resolves to the same stored value. ──
    public static function normalizePhone(string $phone): string {
        // Keep only a leading '+' and digits.
        $digits = preg_replace('/[^\d+]/', '', trim($phone));
        $hasPlus = str_starts_with($digits, '+');
        $digitsOnly = ltrim($digits, '+');

        // A bare 10-digit number is used as-is — do NOT strip a
        // country-code prefix here, since a real number can validly
        // start with "91" (e.g. 9123456789). Only strip +91/91/0
        // when extra digits beyond the 10-digit number are present.
        if (!$hasPlus && strlen($digitsOnly) === 10) {
            $clean = $digitsOnly;
        } elseif ($hasPlus && str_starts_with($digitsOnly, '91') && strlen($digitsOnly) === 12) {
            $clean = substr($digitsOnly, 2);
        } elseif (!$hasPlus && str_starts_with($digitsOnly, '91') && strlen($digitsOnly) === 12) {
            $clean = substr($digitsOnly, 2);
        } elseif (!$hasPlus && str_starts_with($digitsOnly, '0') && strlen($digitsOnly) === 11) {
            $clean = substr($digitsOnly, 1);
        } else {
            $clean = $digitsOnly;
        }

        return preg_match('/^[6-9]\d{9}$/', $clean) ? $clean : '';
    }

    // ── Validate Indian mobile number ──────────────────────────────
    public static function validatePhone(string $phone): bool {
        return self::normalizePhone($phone) !== '';
    }

    // ── Booking date policy ─────────────────────────────────────────
    // ELLCY operates in Chennai. Keeping the policy here ensures every
    // booking and enquiry endpoint enforces the same local-calendar rule.
    public static function minimumBookingDate(int $leadDays = self::BOOKING_LEAD_DAYS): string {
        $zone = new DateTimeZone('Asia/Kolkata');
        return (new DateTimeImmutable('today', $zone))
            ->modify('+' . max(0, $leadDays) . ' days')
            ->format('Y-m-d');
    }

    public static function isBookableEventDate(string $value, int $leadDays = self::BOOKING_LEAD_DAYS): bool {
        $value = trim($value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return false;
        $zone = new DateTimeZone('Asia/Kolkata');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) return false;
        return $date->format('Y-m-d') === $value && $value >= self::minimumBookingDate($leadDays);
    }

    // ── Rate limiting ───────────────────────────────────────────────
    public static function checkRateLimit(string $action, string $ip = ''): bool {
        if (!$ip) $ip = self::getIp();
        try {
            require_once ROOT_PATH . '/config/database.php';
            $db = Database::getInstance();

            // Clean expired
            $db->prepare('DELETE FROM rate_limits WHERE window_end < NOW()')->execute();

            $row = Database::fetchOne(
                'SELECT attempts, window_end FROM rate_limits WHERE ip_address=? AND action=? AND window_end > NOW()',
                [$ip, $action]
            );

            if (!$row) {
                $windowEnd = date('Y-m-d H:i:s', time() + RATE_LIMIT_WINDOW);
                Database::query(
                    'INSERT INTO rate_limits (ip_address, action, attempts, window_end) VALUES (?,?,1,?)',
                    [$ip, $action, $windowEnd]
                );
                return true;
            }

            if ((int)$row['attempts'] >= RATE_LIMIT_REQUESTS) {
                return false;  // Too many requests
            }

            Database::query(
                'UPDATE rate_limits SET attempts=attempts+1 WHERE ip_address=? AND action=?',
                [$ip, $action]
            );
            return true;
        } catch (Exception $e) {
            // Keep abuse protection active during a temporary DB outage.
            $key = hash('sha256', $action . '|' . $ip);
            $now = time();
            $bucket = $_SESSION['_rate_fallback'][$key] ?? ['start' => $now, 'attempts' => 0];
            if (($now - (int)$bucket['start']) >= RATE_LIMIT_WINDOW) $bucket = ['start' => $now, 'attempts' => 0];
            $bucket['attempts']++;
            $_SESSION['_rate_fallback'][$key] = $bucket;
            return $bucket['attempts'] <= RATE_LIMIT_REQUESTS;
        }
    }

    // ── Security headers ────────────────────────────────────────────
    public static function setHeaders(): void {
        if (headers_sent()) return;
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-Permitted-Cross-Domain-Policies: none');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-site');
        $path = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        if (APP_BASE !== '' && str_starts_with($path, APP_BASE . '/')) {
            $path = substr($path, strlen(APP_BASE));
        }
        if (preg_match('#^/(?:admin|account|cart|booking|login|logout|register|forgot-password|reset-password|request-for-call|enquiry|api/(?:auth|csrf|uploads))(?:/|$)#', $path)) {
            header('Cache-Control: private, no-store');
            header('X-Robots-Tag: noindex, nofollow');
        }
        $panel = preg_match('#^/(?:babylogin|planner|admin)/?$#',$path) && !ClerkAuth::isEnabled();
        header("Content-Security-Policy: default-src 'self'; "
            . ($panel ? "script-src 'self'; " : "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://*.clerk.accounts.dev https://*.clerk.com; ")
            . "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; "
            . "img-src 'self' data: blob: https:; "
            . "font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com data:; "
            . "connect-src 'self' https://*.clerk.accounts.dev https://*.clerk.com; "
            . "media-src 'self' blob: https://res.cloudinary.com https://dwzwfyoalsxiyeifmfmj.supabase.co; "
            . "frame-src https://www.youtube-nocookie.com https://www.youtube.com https://player.vimeo.com https://*.clerk.accounts.dev https://*.clerk.com; "
            . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'"
            . (HTTPS_ACTIVE ? '; upgrade-insecure-requests' : ''));
        if (HTTPS_ACTIVE) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    // ── Session management ──────────────────────────────────────────
    public static function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_trans_sid', '0');
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Lax');
            ini_set('session.cookie_secure', HTTPS_ACTIVE ? '1' : '0');
            ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
            session_name('ELLCYSESSID');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => APP_BASE !== '' ? APP_BASE . '/' : '/',
                'secure' => HTTPS_ACTIVE,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
        // Regenerate session ID periodically
        if (empty($_SESSION['last_regen']) || (time() - $_SESSION['last_regen']) > 300) {
            session_regenerate_id(true);
            $_SESSION['last_regen'] = time();
        }
    }

    // ── IP address ──────────────────────────────────────────────────
    public static function getIp(): string {
        $trustedProxy = getenv('ELLCY_TRUST_PROXY') === '1' || getenv('VERCEL') === '1';
        $keys = $trustedProxy ? ['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] : ['REMOTE_ADDR'];
        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
            }
        }
        return '0.0.0.0';
    }

    // ── Password ────────────────────────────────────────────────────
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    // ── File upload validation ──────────────────────────────────────
    public static function inspectImageUpload(
        array $file,
        int $maxSize = UPLOAD_MAX_SIZE,
        array $allowedMimes = UPLOAD_ALLOWED_TYPES
    ): array {
        $result = ['errors' => [], 'mime' => null, 'extension' => null];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $result['errors'][] = 'The upload did not complete successfully.';
            return $result;
        }
        if (!isset($file['tmp_name'], $file['size']) || !is_uploaded_file($file['tmp_name'])) {
            $result['errors'][] = 'Invalid upload source.';
            return $result;
        }
        if ((int)$file['size'] <= 0 || (int)$file['size'] > $maxSize) {
            $result['errors'][] = 'File is too large.';
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
        if ($finfo) finfo_close($finfo);
        $mime = is_string($mime) ? strtolower($mime) : '';
        $map = [
            'image/jpeg' => ['extension' => 'jpg', 'client' => ['jpg', 'jpeg']],
            'image/png'  => ['extension' => 'png', 'client' => ['png']],
            'image/webp' => ['extension' => 'webp', 'client' => ['webp']],
            'image/gif'  => ['extension' => 'gif', 'client' => ['gif']],
        ];
        $clientExt = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!isset($map[$mime]) || !in_array($mime, $allowedMimes, true)) {
            $allowedLabels = in_array('image/gif', $allowedMimes, true) ? 'JPG, JPEG, PNG, WebP and GIF' : 'JPG, JPEG, PNG and WebP';
            $result['errors'][] = 'Invalid file type. Only ' . $allowedLabels . ' images are allowed.';
        } elseif (!in_array($clientExt, $map[$mime]['client'], true)) {
            $result['errors'][] = 'The filename extension does not match the image type.';
        } elseif (@getimagesize($file['tmp_name']) === false) {
            $result['errors'][] = 'The uploaded file is not a valid image.';
        } else {
            $result['mime'] = $mime;
            $result['extension'] = $map[$mime]['extension'];
        }
        return $result;
    }

    public static function validateUpload(array $file): array {
        return self::inspectImageUpload($file)['errors'];
    }
}
