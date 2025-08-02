<?php get_header();?>

<h1 class="mybooking__title"><?php esc_html__('Booking Settings', 'mybooking') ?></h1>
<?php settings_errors(); ?>
<div class="mybooking_content">
    <form action="options.php" method="post">
    <?php 
        settings_fields('booking_settings');
        do_settings_sections('mybooking_settings');
        submit_button();
    ?>
    </form>
</div>


<?php get_footer();?>