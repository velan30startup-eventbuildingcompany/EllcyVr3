<?php
final class BlogController
{
    public static function guides(): array
    {
        return require VIEWS_PATH . '/blog/guides.php';
    }

    public function guide(string $slug): void
    {
        $guides = self::guides();
        $guide = $guides[$slug];
        $page_title = $meta_title = $guide['title'].' | ELLCY';
        $meta_description = $guide['summary'];
        $canonical_url = rtrim(APP_URL,'/').'/blog/'.$slug;
        $og_type = 'article';
        $extra_css = ['seo-content.css?v=20261204.2'];
        $skip_data_js = true;
        require VIEWS_PATH . '/blog/guide.php';
    }

    public function index(): void
    {
        $guides = self::guides();
        $page_title = 'Wedding & Event Planning Blog Chennai | ELLCY';
        $meta_title = $page_title;
        $meta_description = 'Practical wedding and event planning guides for Chennai: vendor selection, budgeting, Tamil marriage services and online booking support.';
        $extra_css = ['seo-content.css?v=20261204.2'];
        $skip_data_js = true;
        require VIEWS_PATH . '/blog/index.php';
    }

    public function article(): void
    {
        $page_title = 'Complete Wedding & Event Planning Guide Chennai | ELLCY';
        $meta_title = $page_title;
        $meta_description = 'Plan a Tamil wedding or special occasion in Chennai with ELLCY’s guide to vendors, decoration, catering, photography, music and online booking.';
        $extra_css = ['seo-content.css?v=20261204.2'];
        $skip_data_js = true;
        require VIEWS_PATH . '/blog/complete-wedding-event-planning-chennai.php';
    }
}
