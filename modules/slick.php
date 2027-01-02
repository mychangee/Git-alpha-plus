<?php
$slides = '';
for ($x = 1; $x <= 6; $x++) {
    $image = git_get_option('git_slick' . $x . 'img_b');
    if (!$image) {
        continue;
    }
    $url = git_get_option('git_slick' . $x . 'url_b');
    $title = git_get_option('git_slick' . $x . 'title_b');
    $slides .= '<div><a href="' . esc_url($url) . '"><img width="855px" height="300px" src="' . esc_url($image) . '" alt="' . esc_attr($title) . '"><span>' . esc_html($title) . '</span></a></div>';
}
if ($slides) {
    echo '<div class="slick">' . $slides . '</div>';
}
