<?php
require_once __DIR__.'/../helpers/ClerkAuth.php';

// Separate from customer sessions and the legacy MySQL editor.
final class BookingPanel {
    private const COOKIE = '__Host-ellcy-panel';

    public static function enabled(): bool {
        return SupabaseStore::enabled() && !ClerkAuth::isEnabled()
            && getenv('ELLCY_PANEL_USER') && getenv('ELLCY_PANEL_PASSWORD_HASH')
            && strlen((string)getenv('SUPABASE_SECRET_KEY')) >= 32;
    }

    private static function headers(): void {
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex, nofollow');
    }

    private static function signature(string $payload): string {
        $context = 'panel.v1|'.getenv('ELLCY_PANEL_USER').'|'.getenv('ELLCY_PANEL_PASSWORD_HASH');
        return hash_hmac('sha256', $context.'|'.$payload, getenv('SUPABASE_SECRET_KEY'));
    }

    private static function cookie(string $value, int $expires): void {
        setcookie(self::COOKIE, $value, [
            'expires'=>$expires,'secure'=>true,'httponly'=>true,'samesite'=>'Strict','path'=>'/'
        ]);
    }

    private static function authenticated(): bool {
        $token = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($token) || !preg_match('/^(\d{10}:[a-f0-9]{32})\.([a-f0-9]{64})$/D',$token,$match)) return false;
        return (int)$match[1] > time() && hash_equals(self::signature($match[1]),$match[2]);
    }

    // Per-instance IP throttle, independent of the unavailable MySQL database.
    private static function allowed(): bool {
        $bucket = hash('sha256',Security::getIp());
        $file = fopen(sys_get_temp_dir().'/ellcy-login-'.$bucket,'c+');
        if (!$file) return false;
        try {
            if (!flock($file,LOCK_EX)) return false;
            $attempts = json_decode(stream_get_contents($file),true) ?: [];
            $attempts = array_filter($attempts,fn($t)=>$t > time()-300);
            if (count($attempts)>=6) return false;
            $attempts[] = time();
            rewind($file);
            ftruncate($file,0);
            return fwrite($file,json_encode(array_values($attempts))) !== false;
        } finally {
            fclose($file);
        }
    }

    public static function login(): void {
        self::headers();
        if (self::authenticated()) Router::redirect('admin');
        $clerkEnabled = false;
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            Security::requireCsrf();
            $password = $_POST['password'] ?? null;
            $identity = $_POST['identity'] ?? null;
            if (!self::allowed()) {
                http_response_code(429);
                $error = 'Too many sign-in attempts. Please try again in five minutes.';
            } elseif (is_string($password) && strlen($password)<=72 && is_string($identity)
                && password_verify($password,getenv('ELLCY_PANEL_PASSWORD_HASH'))
                && hash_equals(getenv('ELLCY_PANEL_USER'),trim($identity))) {
                $expires = time()+3600;
                $payload = $expires.':'.bin2hex(random_bytes(16));
                self::cookie($payload.'.'.self::signature($payload),$expires);
                Router::redirect('admin',303);
            } else {
                http_response_code(401);
                $error = 'Invalid username or password.';
            }
        }
        require VIEWS_PATH.'/admin/login.php';
    }

    public static function dashboard(): void {
        self::headers();
        if (!self::authenticated()) Router::redirect('babylogin');
        try {
            $rows = SupabaseStore::recentBookings();
        } catch (Throwable $e) {
            http_response_code(503);
            $rows = null;
        }
        require VIEWS_PATH.'/admin/recent.php';
    }

    public static function logout(): void {
        self::headers();
        Security::requireCsrf();
        self::cookie('',1);
        Router::redirect('babylogin',303);
    }
}
