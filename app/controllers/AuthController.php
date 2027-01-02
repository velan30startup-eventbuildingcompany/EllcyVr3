<?php
/**
 * ELLCY — AuthController
 * Public customer authentication (separate from /admin auth).
 * Guests can browse the entire site freely; only Book Now is gated.
 */
class AuthController {

    public function loginPage(): void {
        $return_to = $this->returnTo();
        $reset = isset($_GET['reset']) && SupabaseStore::emailEnabled();
        $forgot = isset($_GET['forgot']) && SupabaseStore::emailEnabled();
        if (!$reset && !$forgot && !empty($_SESSION['user_id'])) Router::redirect($return_to);
        $profile = GoogleLogin::profile();
        if ($profile && !$reset && !$forgot) Router::redirect(isset($profile['phone']) ? '/account' : '/login/profile');
        $profile = null;
        $error = isset($_GET['google_error']) ? 'Sign-in was cancelled or could not be completed. Please try again.' : '';
        $signup = ($_GET['create'] ?? '') === '1';
        $email = '';
        if ($_SERVER['REQUEST_METHOD']==='POST' && SupabaseStore::emailEnabled()) {
            $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if (!Security::verifyCsrf() || ($_SERVER['HTTP_ORIGIN'] ?? '') !== APP_ORIGIN) {
                http_response_code(403);
                $error = 'Please refresh the page and try again.';
            } elseif ($forgot || $reset) {
                try {
                    if (!Security::checkRateLimit('email_recovery')) throw new RuntimeException();
                    if ($reset) {
                        SupabaseStore::resetPassword($_POST['recovery'] ?? '', $password);
                        GoogleLogin::saveProfile(null);
                        GoogleLogin::restore(true);
                        Router::redirect('/login?changed=1');
                    }
                    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150) throw new RuntimeException();
                    SupabaseStore::requestReset($email);
                    $notice = 'If this email is registered, check your inbox for a reset link.';
                } catch (Throwable $e) {
                    $error = 'Could not complete your request. Check your details or request a fresh link later.';
                }
            } elseif (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150
                || !$password || strlen($password)>72 || ($signup && strlen($password)<8)) {
                $error = 'Enter a valid email and password. New passwords must be 8–72 bytes.';
            } elseif (!Security::checkRateLimit('customer_email')) {
                http_response_code(429);
                $error = 'Too many attempts. Please try again later.';
            } else {
                try {
                    $identity = SupabaseStore::authenticateEmail($email,$password,$signup);
                    if ($signup) Router::redirect('/login?verify=1&return_to='.rawurlencode($return_to));
                    $this->completeLogin($identity,$return_to);
                } catch (Throwable $e) {
                    $error = $e->getCode()===429 ? 'Too many attempts. Please try again later.'
                        : ($signup ? 'Could not create your account. Try again later or use Google.'
                            : 'Could not log in. Check your email and password, and confirm your email first.');
                }
            }
        }
        require VIEWS_PATH . '/pages/login.php';
    }

    public function googleLogin(bool $callback): void {
        if (!GoogleLogin::enabled()) Router::redirect('/login');
        if (!empty($_SESSION['user_id'])) Router::redirect('/');
        header('Referrer-Policy: no-referrer');
        $return_to = '/';
        try {
            if (!$callback) GoogleLogin::start($this->returnTo());
            [$profile, $return_to] = GoogleLogin::finish();
            $this->completeLogin($profile,$return_to);
        } catch (Throwable $e) {
            error_log('Google sign-in failed: ' . get_class($e));
            Router::redirect('/login?google_error=1&return_to=' . rawurlencode($return_to));
        }
    }

    private function completeLogin(array $profile, string $returnTo): void {
        if (GoogleLogin::available()) {
            $user = User::findGoogleCustomer($profile);
            if ($user && !empty($user['phone'])) {
                GoogleLogin::signIn($user);
                GoogleLogin::saveProfile(null);
                Router::redirect($returnTo);
            }
        }
        $profile['return_to'] = $returnTo;
        GoogleLogin::saveProfile($profile);
        Router::redirect('/login/profile');
    }

    public function profilePage(): void {
        $profile = GoogleLogin::profile();
        if (!$profile) Router::redirect('/login');
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $csrf = $_POST['csrf'] ?? '';
            if (!is_string($csrf) || !hash_equals($profile['csrf'], $csrf)) {
                http_response_code(403);
                $error = 'Refresh this page and try again.';
            } else {
                $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
                $phone = is_string($_POST['phone'] ?? null) ? trim($_POST['phone']) : '';
                if (!preg_match("/^[\\p{L}][\\p{L}\\p{M} .’'-]{0,99}$/uD", $name)
                    || !preg_match('/^(?:\\+91[ -]?)?[6-9][0-9]{9}$/D', $phone)) {
                    $error = 'Enter your name and a valid 10-digit Indian mobile number.';
                } else {
                    $profile['name'] = $name;
                    $profile['phone'] = '+91' . substr($phone,-10);
                    if (!GoogleLogin::available()) {
                        GoogleLogin::saveProfile($profile);
                        Router::redirect('/account');
                    }
                    try {
                        $user = User::googleCustomer($profile);
                        if (!$user) throw new RuntimeException();
                        GoogleLogin::signIn($user);
                        GoogleLogin::saveProfile(null);
                        Router::redirect($profile['return_to']);
                    } catch (Throwable $e) {
                        $error = 'Could not save your profile. Check your details or contact ELLCY for help with an existing account.';
                    }
                }
            }
        }
        require VIEWS_PATH . '/pages/login.php';
    }

    public function logout(): void {
        GoogleLogin::saveProfile(null);
        GoogleLogin::restore(true);
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
        }
        session_destroy();
        Router::redirect('/');
    }

    public function accountPage(): void {
        if (empty($_SESSION['user_id'])) {
            $profile = GoogleLogin::profile();
            if (!$profile) Router::redirect('/login?return_to=/account');
            if (empty($profile['phone'])) Router::redirect('/login/profile');
            $error = 'Your details are only saved in this browser session. Bookings and order history are temporarily unavailable. Retry saving to reconnect.';
            require VIEWS_PATH . '/pages/login.php';
            return;
        }
        $id = (int)$_SESSION['user_id'];
        $cloud = SupabaseStore::enabled();
        $user = $cloud ? SupabaseStore::customer($id) : User::findById($id);
        $error = '';
        $saved = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::requireCsrf();
            try {
                $name = Security::sanitizeString($_POST['name'] ?? '',100);
                $phone = Security::normalizePhone($_POST['phone'] ?? '');
                if (!$name || !$phone) throw new RuntimeException();
                if ($cloud) SupabaseStore::customer($id, ['name'=>$name,'phone'=>'+91'.$phone]);
                else User::updateProfile($id, $name, '+91'.$phone, $user['address'] ?? '');
                $_SESSION['user_name'] = $user['name'] = $name;
                $user['phone'] = '+91'.$phone;
                $saved = true;
            } catch (Throwable $e) {
                $error = 'Could not save your name or mobile number.';
            }
        }
        $orders = $cloud ? SupabaseStore::history($id, 50) : Order::getByUserId($id);
        require VIEWS_PATH . '/pages/account.php';
    }

    public function me(): void {
        header('Content-Type: application/json');
        $profile = GoogleLogin::profile();
        $name = $_SESSION['user_name'] ?? (isset($profile['phone']) ? $profile['name'] : null);
        echo json_encode($name ? ['logged_in'=>true, 'name'=>$name] : ['logged_in'=>false]);
    }

    // ── Shared helper: where auth should send the user afterwards ──
    private function returnTo(): string {
        $rt = $_POST['return_to'] ?? $_GET['return_to'] ?? '';
        // Only allow internal relative paths — never an open redirect.
        if (!is_string($rt) || $rt === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $rt)) {
            return '/';
        }

        $parts = parse_url($rt);
        if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
            return '/';
        }
        $path = $parts['path'] ?? '/';
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return '/';
        }
        $decodedPath = rawurldecode($path);
        if (str_contains($decodedPath, '..') || str_contains($decodedPath, '\\')) {
            return '/';
        }

        // The incoming value is the browser's raw absolute path
        // (window.location.pathname from auth.js, or $_SERVER['REQUEST_URI']
        // from BookingController's login gate) — when the app is installed
        // in a subfolder (e.g. APP_BASE === '/ellcy'), that path ALREADY
        // includes the subfolder. Router::url()/APP_URL will add APP_BASE
        // again when we redirect, so strip one copy here — otherwise the
        // user lands on a doubled "/ellcy/ellcy/index.html" 404 after
        // registering or logging in.
        if (APP_BASE !== '' && ($path === APP_BASE || str_starts_with($path, APP_BASE . '/'))) {
            $path = substr($path, strlen(APP_BASE));
        }

        $path = $path !== '' ? $path : '/';
        if (in_array(rtrim($path, '/'), ['/login', '/register', '/logout'], true)) {
            return '/';
        }
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
        return $path . $query;
    }
}
