<?php

// Disable comments, pingbacks and trackbacks everywhere.
add_action('init', function () {
    foreach (get_post_types() as $post_type) {
        remove_post_type_support($post_type, 'comments');
        remove_post_type_support($post_type, 'trackbacks');
    }
}, 100);

add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);
add_filter('comments_array', '__return_empty_array', 20);

// No comments REST endpoints or comment feeds.
add_filter('rest_endpoints', function (array $endpoints) {
    foreach (array_keys($endpoints) as $route) {
        if (str_starts_with($route, '/wp/v2/comments')) {
            unset($endpoints[$route]);
        }
    }

    return $endpoints;
});

add_action('template_redirect', function () {
    if (is_comment_feed()) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
}, 1);

// No incoming pingbacks over XML-RPC, no X-Pingback header.
add_filter('xmlrpc_methods', function (array $methods) {
    unset($methods['pingback.ping'], $methods['pingback.extensions.getPingbacks']);

    return $methods;
});

add_filter('wp_headers', function (array $headers) {
    unset($headers['X-Pingback']);

    return $headers;
});

// No outgoing pings: neither to linked sites nor to update services.
add_filter('pre_option_default_pingback_flag', '__return_zero');
add_filter('pre_option_ping_sites', '__return_empty_string');
remove_action('do_pings', 'do_all_pings');

// No comments in the admin.
add_action('admin_init', function () {
    global $pagenow;

    if (in_array($pagenow, ['edit-comments.php', 'comment.php', 'options-discussion.php'], true)) {
        wp_safe_redirect(admin_url());
        exit;
    }
});

add_action('admin_menu', function () {
    remove_submenu_page('options-general.php', 'options-discussion.php');
});
