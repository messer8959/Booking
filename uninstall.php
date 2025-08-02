<?php


if (!defined('WP_UNINSTALL_PLUGIN')) {
    die;
}


//Delete post type from DB

//VAR #1
// global $wpdb;

// $wpdb -> query("DELETE FROM {$wpdb->posts} WHERE post_type IN ('room'); ");

//remove meta

//remove taxonomyes

//remove comments

//VAR #2 - better

$rooms = get_posts([
    'post_type' => 'Rooms',
    'numberposts' => -1
]);

foreach ($rooms as $room) {
    print_r($room->ID);
    wp_delete_post($room->ID, true);
}
