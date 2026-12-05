<?php
/**
 * ELLCY — HomeController
 */
class HomeController {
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
        require VIEWS_PATH . '/pages/home.php';
    }
}
