<?php
/**
 * ELLCY — HomeController
 */
class HomeController {
    private const SAMPLE_VIDEO = 'PP8IDd0eO6M';

    public function index(): void {
        // The homepage must never wait for the remote database. Contact
        // details have safe template defaults and can be refreshed on the
        // database-backed pages when required.
        $settings = [];
        $extra_js = ['script.js'];
        $introPath = '/uploads/branding/ellcy-intro.mp4';
        $introSource = trim((string) getenv('ELLCY_HOME_INTRO_URL'));
        $introVideo = '';
        if ($introSource === $introPath || ($introSource === '' && is_file(PUBLIC_PATH . $introPath))) {
            $introVideo = PUBLIC_URL . $introPath;
        } elseif (filter_var($introSource, FILTER_VALIDATE_URL)
            && preg_match('#^https://res\.cloudinary\.com/[a-z0-9_-]+/video/upload/[^?#]+\.mp4$#i', $introSource)) {
            $introVideo = $introSource;
        }
        $introYouTubeId = $introVideo === '' ? (self::youTubeId($introSource) ?? self::SAMPLE_VIDEO) : null;
        $isSampleVideo = $introYouTubeId === self::SAMPLE_VIDEO;
        require VIEWS_PATH . '/pages/home.php';
    }

    private static function youTubeId(string $source): ?string
    {
        if (preg_match('/\A[A-Za-z0-9_-]{11}\z/', $source)) return $source;
        $url = parse_url($source);
        if (!$url || ($url['scheme'] ?? '') !== 'https'
            || isset($url['user']) || isset($url['pass']) || isset($url['port'])) return null;
        $host = strtolower($url['host'] ?? '');
        $path = $url['path'] ?? '';
        $id = null;
        if ($host === 'youtu.be') {
            $id = trim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com'], true)) {
            if ($path === '/watch') {
                parse_str($url['query'] ?? '', $query);
                $id = $query['v'] ?? null;
            } elseif (preg_match('#^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})/?$#D', $path, $matches)) {
                $id = $matches[1];
            }
        }
        return is_string($id) && preg_match('/\A[A-Za-z0-9_-]{11}\z/', $id) ? $id : null;
    }
}
