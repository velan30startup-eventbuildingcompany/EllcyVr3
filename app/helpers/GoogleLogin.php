<?php
require_once __DIR__.'/SupabaseStore.php';
// Server-side authorization code flow. No Google tokens are stored.
final class GoogleLogin {
    private const COOKIE = '__Host-ellcy-google';
    private const SESSION = '__Host-ellcy-customer';

    // Do not replay the catalogue seed scripts when upgrading existing installations.
    private static function prepareStorage(): void {
        if (SupabaseStore::enabled()) return;
        $db = Database::getInstance();
        if (getenv('ELLCY_AUTO_BOOTSTRAP') === '1') {
            if (!$db->query("SHOW COLUMNS FROM users LIKE 'google_sub'")->fetch()) {
                $db->exec(file_get_contents(ROOT_PATH . '/sql/production_update_v13_google_login.sql'));
            }
            if (!$db->query("SHOW TABLES LIKE 'google_customer_sessions'")->fetch()) {
                $db->exec(file_get_contents(ROOT_PATH . '/sql/google_customer_sessions.sql'));
            }
        }
        $db->query('SELECT u.google_sub,s.token_hash FROM users u JOIN google_customer_sessions s ON u.id=s.user_id LIMIT 0');
    }

    // Vercel instances don't share local PHP session files. Store only a token digest.
    public static function signIn(array $user): void {
        if (!session_regenerate_id(true)) throw new RuntimeException();
        $token = bin2hex(random_bytes(32));
        if (SupabaseStore::enabled()) {
            SupabaseStore::start(hash('sha256', $token), (int)$user['id']);
        } else {
            Database::query('DELETE FROM google_customer_sessions WHERE expires_at <= UNIX_TIMESTAMP() LIMIT 100');
            Database::query('INSERT INTO google_customer_sessions (token_hash,user_id,expires_at) VALUES (?,?,?)',
                [hash('sha256', $token), $user['id'], time()+SESSION_LIFETIME]);
        }
        if (!setcookie(self::SESSION, $token, ['path'=>'/', 'secure'=>true, 'httponly'=>true,
            'samesite'=>'Lax', 'expires'=>time()+SESSION_LIFETIME])) throw new RuntimeException();
        self::applyCustomer($user);
    }

    private static function applyCustomer(array $user): void {
        $_SESSION['google_login'] = true;
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = $user['name'];
    }

    public static function restore(bool $logout): void {
        unset($_SESSION['google_login'], $_SESSION['user_id'], $_SESSION['user_name']);
        $token = $_COOKIE[self::SESSION] ?? '';
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) return;
        $digest = hash('sha256', $token);
        try {
            if ($logout) {
                setcookie(self::SESSION, '', ['path'=>'/', 'secure'=>true, 'httponly'=>true, 'samesite'=>'Lax', 'expires'=>1]);
                if (SupabaseStore::enabled()) SupabaseStore::end($digest);
                else Database::query('DELETE FROM google_customer_sessions WHERE token_hash=?', [$digest]);
            } elseif (empty($_SESSION['user_id']) && self::enabled()) {
                $user = SupabaseStore::enabled() ? SupabaseStore::restore($digest) : Database::fetchOne("SELECT u.id,u.name FROM google_customer_sessions s JOIN users u ON u.id=s.user_id
                    WHERE s.token_hash=? AND s.expires_at>UNIX_TIMESTAMP() AND u.role='user' AND u.status='active'
                    AND u.google_sub IS NOT NULL", [$digest]);
                if ($user) self::applyCustomer($user);
            }
        } catch (Throwable $e) {
            error_log('Google customer session storage unavailable');
        }
    }

    public static function enabled(): bool {
        return HTTPS_ACTIVE && APP_ORIGIN === rtrim((string)getenv('ELLCY_APP_ORIGIN'), '/')
            && APP_ORIGIN === 'https://' . ($_SERVER['HTTP_HOST'] ?? '')
            && getenv('GOOGLE_CLIENT_ID') && getenv('GOOGLE_CLIENT_SECRET')
            && function_exists('curl_init');
    }

    // Short-lived, browser-only identity for onboarding. Never a database user ID.
    private const PROFILE = '__Host-ellcy-profile';

    private static function profileKey(): string {
        if (!self::enabled()) throw new RuntimeException();
        return hash_hkdf('sha256', getenv('GOOGLE_CLIENT_SECRET'), 32, 'ellcy-profile-v1');
    }

    public static function saveProfile(?array $profile): void {
        $value = '';
        $expires = 1;
        if ($profile !== null) {
            $expires = time() + (isset($profile['phone']) ? SESSION_LIFETIME : 900);
            $profile['expires'] = $expires;
            $profile['csrf'] = bin2hex(random_bytes(24));
            $iv = random_bytes(12);
            $body = openssl_encrypt(json_encode($profile, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'aes-256-gcm', self::profileKey(), OPENSSL_RAW_DATA, $iv, $tag, APP_ORIGIN);
            if ($body === false) throw new RuntimeException();
            $value = base64_encode($iv . $tag . $body);
            if (strlen($value)>3500) throw new RuntimeException();
        }
        if (!setcookie(self::PROFILE, $value, ['path'=>'/', 'secure'=>true, 'httponly'=>true,
            'samesite'=>'Lax', 'expires'=>$expires])) throw new RuntimeException();
    }

    public static function profile(): ?array {
        $value = $_COOKIE[self::PROFILE] ?? '';
        if (!is_string($value) || !$value || !self::enabled()) return null;
        $raw = base64_decode($value, true);
        if (!$raw || strlen($raw)<29) return null;
        $body = openssl_decrypt(substr($raw,28), 'aes-256-gcm', self::profileKey(), OPENSSL_RAW_DATA,
            substr($raw,0,12), substr($raw,12,16), APP_ORIGIN);
        $profile = $body === false ? null : json_decode($body,true);
        return ($profile['expires'] ?? 0) > time() ? $profile : null;
    }

    public static function available(): bool {
        if (!self::enabled()) return false;
        try {
            self::prepareStorage();
            return true;
        } catch (Throwable $e) {
            error_log('ELLCY Google login storage unavailable: ' . get_class($e) . ' ' . $e->getCode());
            return false;
        }
    }

    private static function cookie(string $value, int $expires): void {
        if (!setcookie(self::COOKIE, $value, [
            'path'=>'/', 'secure'=>true, 'httponly'=>true, 'samesite'=>'Lax', 'expires'=>$expires
        ])) throw new RuntimeException();
    }

    public static function start(string $path): void {
        $verifier = bin2hex(random_bytes(32));
        $expires = time() + 600;
        if (strlen($path) > 500) $path = '/';
        self::cookie(json_encode([$verifier, $path, $expires], JSON_THROW_ON_ERROR), $expires);
        $query = http_build_query([
            'client_id'=>getenv('GOOGLE_CLIENT_ID'),
            'redirect_uri'=>APP_URL . '/login/google/callback',
            'response_type'=>'code', 'scope'=>'openid email profile',
            'state'=>hash_hmac('sha256', $path . '|' . $expires, $verifier),
            'code_challenge'=>rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method'=>'S256',
        ]);
        header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $query);
        exit;
    }

    public static function finish(): array {
        $data = json_decode($_COOKIE[self::COOKIE] ?? '', true);
        if (!is_array($data) || count($data) !== 3) throw new RuntimeException();
        [$verifier, $path, $expires] = $data;
        if (!is_int($expires) || $expires < time() || !is_string($path)
            || !is_string($verifier) || strlen($verifier) !== 64
            || !hash_equals(hash_hmac('sha256', $path . '|' . $expires, $verifier), $_GET['state'] ?? ''))
            throw new RuntimeException();
        self::cookie('', 1);
        $code = $_GET['code'] ?? '';
        if (!is_string($code) || !$code || !Security::checkRateLimit('user_login')) throw new RuntimeException();
        $tokens = self::request('https://oauth2.googleapis.com/token', [
            CURLOPT_POSTFIELDS=>http_build_query([
                'client_id'=>getenv('GOOGLE_CLIENT_ID'), 'client_secret'=>getenv('GOOGLE_CLIENT_SECRET'),
                'redirect_uri'=>APP_URL . '/login/google/callback', 'grant_type'=>'authorization_code',
                'code'=>$code, 'code_verifier'=>$verifier
            ])
        ]);
        if (empty($tokens['access_token'])) throw new RuntimeException();
        $profile = self::request('https://openidconnect.googleapis.com/v1/userinfo', [
            CURLOPT_HTTPHEADER=>['Authorization: Bearer ' . $tokens['access_token']]
        ]);
        return [self::customerProfile($profile), $path];
    }

    public static function customerProfile(array $profile): array {
        $email = $profile['email'] ?? '';
        if (($profile['email_verified'] ?? false) !== true || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 150 || !preg_match('/^[A-Za-z0-9._-]{1,255}$/D', $profile['sub'] ?? ''))
            throw new RuntimeException();
        return ['sub'=>$profile['sub'], 'email'=>$email,
            'name'=>Security::sanitizeString($profile['name'] ?? '', 100) ?: 'ELLCY Customer'];
    }

    private static function request(string $url, array $options): array {
        $ch = curl_init($url);
        curl_setopt_array($ch, $options + [CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>3, CURLOPT_TIMEOUT=>7]);
        $body = curl_exec($ch);
        if (!$body || curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) throw new RuntimeException();
        return json_decode($body, true, 16, JSON_THROW_ON_ERROR);
    }
}
