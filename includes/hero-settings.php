<?php
// Dynamic Hero Settings - Urban Company Style
$hero_title = get_ui_setting('hero_title', 'Home services at your doorstep');
$hero_subtitle = get_ui_setting('hero_subtitle', 'Trusted professionals for cleaning, repairs, and more.');
$cta_text = get_ui_setting('cta_become_worker_text', 'Become a Worker');
$trust_workers = get_ui_setting('trust_workers', '10000');
$trust_jobs = get_ui_setting('trust_jobs', '50000');
$trust_rating = get_ui_setting('trust_rating', '4.8');
$hero_images = get_ui_setting('hero_images', []);
$enable_categories = get_ui_setting('enable_categories', '1') == '1';

if (empty($hero_images)) {
    $hero_images = ['assets/img/hero-placeholder1.jpg', 'assets/img/hero-placeholder2.jpg'];
}
?>
