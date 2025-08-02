

<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
    <?php
    if (get_the_post_thumbnail(get_the_ID(), 'large')) {
        echo '<div class="image">' . get_the_post_thumbnail(get_the_ID(), 'large') . '</div>';
    }
    ?>

    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>

    <div class="description">
        <?php the_excerpt(); ?>
    </div>

    <?php
    $locations = get_the_terms(get_the_ID(), 'location');
    if (!empty($locations)) {
        foreach ($locations as $location) {
            echo '<span class="location">' . esc_html__('Location: ', 'mybooking') . $location->name . '</span>';
            echo esc_html__('Room price:  ', 'mybooking'). get_post_meta(get_the_ID(),'mybooking_price', true);
            echo esc_html__('Room size:  ', 'mybooking'). get_post_meta(get_the_ID(),'mybooking_size', true);
        }
    }

    $types = get_the_terms(get_the_ID(), 'type');
    if (!empty($types)) {
        foreach ($types as $type) {
            echo '<span class="type">' . esc_html__('Type: ', 'mybooking') . $type->name . '</span>';
        }
    }
    ?>

</article>