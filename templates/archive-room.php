<?php
get_header();

$options = get_option('booking_settings_options');
$instance = new MyBooking;
$templates = new My_Booking_Template_Loader;
?>
<h1>Rooms</h1>

<div class="wrapper">



    <div class="booking__rooms">

        <div class="filter">
            <form method="post" action="<?php get_post_type_archive_link('room'); ?>">

                <select name="location_option" id="">
                    <option value=""><?php esc_html_e('Select Location', 'mybooking') ?></option>
                    <?php
                    $instance->get_terms_hierarchical('location');
                    ?>
                </select>

                <select name="type_option" id="">
                    <option value=""><?php esc_html_e('Select Type', 'mybooking') ?></option>
                    <?php
                    $instance->get_terms_hierarchical('type');
                    ?>
                </select>

                <input type="text" name="price_down" value="<?php if(isset($_POST['price_down'])){echo esc_attr($_POST['price_down']);}?>" />
                <input type="text" name="price_up" value="<?php if(isset($_POST['price_up'])){echo esc_attr($_POST['price_up']);}?>" />

                

                <input type="submit" name="submit" value="<?php esc_html_e('Filter', 'mybooking') ?>">

            </form>
        </div>

        <?php

        $args = [
            'post_type' => 'room',
            'posts_per_page' => -1,
            'tax_query' => array('relation' => 'AND'),
            'meta_query' => array('relation' => 'AND')
        ];

        if (isset($_POST['location_option']) && $_POST['location_option'] != '') {
            array_push($args['tax_query'], array(
                'taxonomy' => 'location',
                'terms' => $_POST['location_option'],
            ));
        }

        if (isset($_POST['type_option']) && $_POST['type_option'] != '') {
            array_push($args['tax_query'], array(
                'taxonomy' => 'type',
                'terms' => $_POST['type_option'],
            ));
        }

         if (isset($_POST['price_down']) && isset($_POST['price_up']) ) {
            array_push($args['meta_query'], array(
                'key' => 'mybooking_price',
                'value' => [($_POST['price_down']), ($_POST['price_up'])],
                'type' => 'numeric',
                'compare' => 'BETWEEN'
            ));
        }


        if (!empty($_POST['submit'])) {

            $search_listing = new WP_Query($args);

            if ($search_listing->have_posts()) {

                while ($search_listing->have_posts()) { $search_listing->the_post();

                    $templates->get_template_part('content', 'room');

                }
            } else {
                echo esc_html__('No posts', 'mybooking');
            }
        } else {

            $paged = 1;
            if (get_query_var('paged')) {
                $paged = get_query_var('paged');
            }


            $default_listing = [
                'post_type' => 'room',
                'posts_per_page' => esc_attr($posts_per_page),
                'paged' => $paged
            ];

            $rooms_listing = new WP_Query($default_listing);

            if ($rooms_listing->have_posts()) {

                while ($rooms_listing->have_posts()) {
                    $rooms_listing->the_post();

                    $templates->get_template_part('content', 'room');
                }

                $big = 999999999; // need an unlikely integer

                echo paginate_links(array(
                    'base' => str_replace($big, '%#%', esc_url(get_pagenum_link($big))),
                    'format' => '?paged=%#%',
                    'current' => max(1, get_query_var('paged')),
                    'total' => $rooms_listing->max_num_pages
                ));
            } else {
                echo esc_html__('No posts', 'mybooking');
            }
        }




        ?>
    </div>
</div>

<?php get_footer();
