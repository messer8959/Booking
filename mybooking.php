<?php

/**
 * Cyr-To-Lat
 *
 * @package           MyBooking
 * @author            WPCat
 * @license           GPL-2.0-or-later
 * @wordpress-plugin
 *
 * Plugin Name:       MyBooking
 * Plugin URI:        https://kagg.eu/mybooking/
 * Description:       Convert Non-Latin characters in post and term slugs to Latin characters. Useful for creating human-readable URLs. Based on the original plugin by Anton Skorobogatov.
 * Version:           1
 * Requires at least: 1
 * Requires PHP:      7.2.0
 * Author:            WPCat
 * Text Domain:       mybooking 
 * Domain Path:       /lang
 **/


define('MY_BOOKING_PLUGIN_DIR', plugin_dir_path(__FILE__));

//Load templates
if (!class_exists('Gamajo_Template_Loader')) {
    require MY_BOOKING_PLUGIN_DIR . 'includes/class-gamajo-template-loader.php';
}

require MY_BOOKING_PLUGIN_DIR . 'includes/class-mybooking-template-loader.php';


if (! defined('ABSPATH')) {
    exit;
}

//    function my_say_hello() {
//     echo 'Hello';
//    } 

//    add_action('admin_init', 'my_say_hello');

class MyBooking
{

    public function register()
    {
        //register post type
        add_action('init', [$this, 'custom_post_type']);

        // enqueue admin
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin']);
        // enqueue front
        add_action('wp_enqueue_scripts', [$this, 'enqueue_front']);

        //load template
        add_filter('template_include', [$this, 'room_template']);

        //add menu admin
        add_action('admin_menu', [$this, 'add_admin_menu']);

        //add links to plugin page
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), [$this, 'add_plugin_setting_link']);

        //register post type
        add_action('admin_init', [$this, 'settings_init']);

        //register meta boxes
        add_action('admin_menu', [$this, 'add_meta_box_for_room']);

        //register meta boxes save
        add_action('save_post', [$this, 'save_metadata'], 10, 2);
    }

    //Meta boxes for room
    public function add_meta_box_for_room()
    {
        add_meta_box(
            'mybooking_rooms',
            'Room settings',
            [$this, 'meta_box_html'],
            'room',
            'normal',
            'default',

        );
    }

    public function meta_box_html($post)
    {

        $price = get_post_meta($post->ID, 'mybooking_price', true);
        $size = get_post_meta($post->ID, 'mybooking_size', true);

        wp_nonce_field('mybookingnoncefields', '_mybooking');

        echo '<table>
            <tbody>
            <tr>
                <th><label for="">' . esc_html__('Room Price  ', 'mybooking') . '</label></th>
                <td><input type ="text" id="mybooking_price" name ="mybooking_price" value="' . esc_attr($price) . '"/></td>
            </tr> 
            <tr>
                <th><label for="">' . esc_html__('Room Size  ', 'mybooking') . '</label></th>
                <td><input type ="text" id="mybooking_size" name ="mybooking_size" value="' . esc_attr($size) . '"/></td>
            </tr>
            </tbody>
        </table>
        ';
    }

    //Saving data from metaboxes
    public function save_metadata($post_id, $post)
    {

        //nonce field check
        if (!isset($_POST['_mybooking']) || !wp_verify_nonce($_POST['_mybooking'], 'mybookingnoncefields')) {
            return $post_id;
        }

        //if is not AUTOSAVE
        if (define('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return $post_id;
        }

        //checl post type
        if ($post->post_type != 'room') {
            return $post_id;
        }
        //check if usrer has premission
        $post_type = get_post_type_object($post->post_type);
        if (!current_user_can($post_type->cap->edit_post, $post_id)) {
            return $post_id;
        }

        if (is_null($_POST['mybooking_price'])) {
            delete_meta_post($post_id, 'mybooking_price');
        } else {
            update_post_meta($post_id, 'mybooking_price', sanitize_text_field($_POST['mybooking_price']));
        }

        if (is_null($_POST['mybooking_size'])) {
            delete_meta_post($post_id, 'mybooking_size');
        } else {
            update_post_meta($post_id, 'mybooking_size', sanitize_text_field($_POST['mybooking_size']));
        }

        return $post_id;
    }

    //add link function
    public function add_plugin_setting_link($link)
    {
        $custom_link = '<a href ="admin.php?page=mybooking_settings">' . esc_html__('Settings', 'mybooking') . '</a>';
        array_push($link, $custom_link);
        return $link;
    }

    static function activation()
    {
        //update rewrite rules
        flush_rewrite_rules();
    }
    //add menu item to admin menu
    public function add_admin_menu()
    {
        add_menu_page(
            esc_html__('MyBooking Settings', 'mybooking'),
            esc_html__('MyBooking', 'mybooking'),
            'manage_options',
            'mybooking_settings',
            [$this, 'mybooking_page'],
            'dashicons-admin-multisite',
            100
        );
    }

    //MyBooking Admin HTML
    public function mybooking_page()
    {
        require_once plugin_dir_path(__FILE__) . '/admin/admin.php';
    }

    static function deactivation()
    {
        //update rewrite rules
        flush_rewrite_rules();
    }

    public function get_terms_hierarchical($tax_name)
    {

        $taxonomy_terms = get_terms($tax_name, ['hide_empty' => true, 'parent' => 0]);
        if (!empty($taxonomy_terms)) {
            foreach ($taxonomy_terms as $term) {
                echo '<option value ="' . $term->term_id . '">' . $term->name . '</option>';

                $child_terms = get_terms($tax_name, ['hide_empty' => true, 'parent' => 0]);

                if (!empty($child_terms)) {
                    foreach ($child_terms as $child) {
                        echo '<option value ="' . $child->term_id . '">' . $child->name . '</option>';
                    }
                }
            }
        }
    }

    public function settings_init()
    {
        register_setting('booking_settings', 'booking_settings_options');

        add_settings_section('booking_settings_section', esc_html__('Settings', 'mybooking'), [$this, 'settings_section_html'], 'mybooking_settings');

        add_settings_field('posts_per_page', esc_html__('Posts per page', 'mybooking'), [$this, 'posts_per_page_html'], 'mybooking_settings', 'booking_settings_section');
        add_settings_field('title_for_rooms', esc_html__('Archive Page Title', 'mybooking'), [$this, 'title_for_rooms_html'], 'mybooking_settings', 'booking_settings_section');
    }
    // Settings section HTML
    public function settings_section_html()
    {
        echo esc_html__('Hello World', 'mubooking');
    }

    public function posts_per_page_html()
    {
        $options = get_option('booking_settings_options');
?>

        <input type="text" name="booking_settings_section[posts_per_page]" value="<?php echo isset($options['posts_per_page']) ? $options['posts_per_page'] : ""; ?>">
    <?php

    }

    public function title_for_rooms_html()
    {
        $options = get_option('booking_settings_options');
    ?>

        <input type="text" name="booking_settings_section[title_for_rooms]" value="<?php echo isset($options['title_for_rooms']) ? $options['title_for_rooms'] : "MyBookong Rooms"; ?>">
<?php

    }

    //Custom template for post type 'room'
    public function room_template($template)
    {
        if (is_post_type_archive('room')) {
            $theme_files = ['archive-room.php', 'mybooking/archive-room.php'];
            $exist = locate_template($theme_files, false);
            if ($exist != '') {
                return $exist;
            } else {
                return plugin_dir_path(__FILE__) . '/templates/archive-room.php';
            }
        }
        return $template;
    }

    static function uninstall()
    {
        //do something 

    }

    public function enqueue_admin()
    {
        wp_enqueue_style('myBookingStyle', plugins_url('/assets/admin/style.css', __FILE__));
        wp_enqueue_script('myBookingScript', plugins_url('/assets/admin/main.js', __FILE__));
    }

    public function enqueue_front()
    {
        wp_enqueue_style('myBookingStyle', plugins_url('/assets/front/style.css', __FILE__));
        wp_enqueue_script('myBookingScript', plugins_url('/assets/front/main.js', __FILE__));
    }
    //register post type 'room'
    public function custom_post_type()
    {
        register_post_type('room', [
            'label'  => esc_html__('Room', 'mybooking'),
            'labels' => [
                'name'               => 'Room', // основное название для типа записи
                'singular_name'      => 'Room', // название для одной записи этого типа
                'add_new'            => 'Add Room', // для добавления новой записи
                'add_new_item'       => 'Дdd Room', // заголовка у вновь создаваемой записи в админ-панели.
                'edit_item'          => 'Edit Room', // для редактирования типа записи
                'new_item'           => 'New Room', // текст новой записи
                'view_item'          => 'Watch Room', // для просмотра записи этого типа.
                'search_items'       => 'Find Room', // для поиска по этим типам записи
                'not_found'          => 'Nothing', // если в результате поиска ничего не было найдено
                'not_found_in_trash' => 'Nothing in trash', // если не было найдено в корзине
                'parent_item_colon'  => '', // для родителей (у древовидных типов)
                'menu_name'          => 'Rooms', // название меню
            ],
            'description'            => '',
            'public'                 => true,
            // 'publicly_queryable'  => null, // зависит от public
            // 'exclude_from_search' => null, // зависит от public
            // 'show_ui'             => null, // зависит от public
            // 'show_in_nav_menus'   => null, // зависит от public
            'show_in_menu'           => null, // показывать ли в меню админки
            // 'show_in_admin_bar'   => null, // зависит от show_in_menu
            'show_in_rest'        => null, // добавить в REST API. C WP 4.7
            'rest_base'           => null, // $post_type. C WP 4.7
            'menu_position'       => null,
            'menu_icon'           => null,
            //'capability_type'   => 'post',
            //'capabilities'      => 'post', // массив дополнительных прав для этого типа записи
            //'map_meta_cap'      => null, // Ставим true чтобы включить дефолтный обработчик специальных прав
            'hierarchical'        => false,
            'supports'            => ['title', 'editor', 'thumbnail', 'custom-fields', 'post-formats'], // 'title','editor','author','thumbnail','excerpt','trackbacks','custom-fields','comments','revisions','page-attributes','post-formats'
            'taxonomies'          => [],
            'has_archive'         => true,
            'rewrite'             => ['slug' => 'rooms'],
            'query_var'           => true,
        ]);
        register_taxonomy('location', ['room'], [
            'label'                 => esc_html__('Locations', 'mybooking'), // определяется параметром $labels->name
            'labels'                => [
                'name'              => _x('Locations', 'Taxonomy General Name', 'mybooking'),
                'singular_name'     => _x('Location', 'Taxonomy singular name', 'mybooking'),
                'search_items'      => __('Search Locations', 'mybooking'),
                'all_items'         => __('All Locations', 'mybooking'),
                'view_item '        => __('View Location', 'mybooking'),
                'parent_item'       => __('Parent Location', 'mybooking'),
                'parent_item_colon' => __('Parent :', 'mybooking'),
                'edit_item'         => __('Edit Location', 'mybooking'),
                'update_item'       => __('Update Location', 'mybooking'),
                'add_new_item'      => __('Add New ', 'mybooking'),
                'new_item_name'     => __('New Name', 'mybooking'),
                'menu_name'         => __('Locations', 'mybooking'),
                'back_to_items'     => __('← Back to ', 'mybooking'),
            ],
            'description'           => '', // описание таксономии
            'public'                => true,
            // 'publicly_queryable'    => null, // равен аргументу public
            // 'show_in_nav_menus'     => true, // равен аргументу public
            // 'show_ui'               => true, // равен аргументу public
            // 'show_in_menu'          => true, // равен аргументу show_ui
            // 'show_tagcloud'         => true, // равен аргументу show_ui
            // 'show_in_quick_edit'    => null, // равен аргументу show_ui
            'hierarchical'          => true,

            'rewrite'               => ['slug', 'rooms/location'],
            //'query_var'             => $taxonomy, // название параметра запроса
            'capabilities'          => array(),
            'meta_box_cb'           => null, // html метабокса. callback: `post_categories_meta_box` или `post_tags_meta_box`. false — метабокс отключен.
            'show_admin_column'     => false, // авто-создание колонки таксы в таблице ассоциированного типа записи. (с версии 3.5)
            'show_in_rest'          => null, // добавить в REST API
            'rest_base'             => null, // $taxonomy
            // '_builtin'              => false,
            //'update_count_callback' => '_update_post_term_count',
        ]);

        register_taxonomy('type', ['room'], [
            'label'                 => esc_html__('Type', 'mybooking'), // определяется параметром $labels->name
            'labels'                => [
                'name'              => _x('Types', 'Taxonomy General Name', 'mybooking'),
                'singular_name'     => _x('Type', 'Taxonomy singular name', 'mybooking'),
                'search_items'      => __('Search Types', 'mybooking'),
                'all_items'         => __('All Types', 'mybooking'),
                'view_item '        => __('View Type', 'mybooking'),
                'parent_item'       => __('Parent Type', 'mybooking'),
                'parent_item_colon' => __('Parent :', 'mybooking'),
                'edit_item'         => __('Edit Type', 'mybooking'),
                'update_item'       => __('Update Type', 'mybooking'),
                'add_new_item'      => __('Add New ', 'mybooking'),
                'new_item_name'     => __('New Name', 'mybooking'),
                'menu_name'         => __('Types', 'mybooking'),
                'back_to_items'     => __('← Back to ', 'mybooking'),
            ],
            'description'           => '', // описание таксономии
            'public'                => true,
            // 'publicly_queryable'    => null, // равен аргументу public
            // 'show_in_nav_menus'     => true, // равен аргументу public
            // 'show_ui'               => true, // равен аргументу public
            // 'show_in_menu'          => true, // равен аргументу show_ui
            // 'show_tagcloud'         => true, // равен аргументу show_ui
            // 'show_in_quick_edit'    => null, // равен аргументу show_ui
            'hierarchical'          => false,

            'rewrite'               => ['slug', 'rooms/location'],
            //'query_var'             => $taxonomy, // название параметра запроса
            'capabilities'          => array(),
            'meta_box_cb'           => null, // html метабокса. callback: `post_categories_meta_box` или `post_tags_meta_box`. false — метабокс отключен.
            'show_admin_column'     => false, // авто-создание колонки таксы в таблице ассоциированного типа записи. (с версии 3.5)
            'show_in_rest'          => null, // добавить в REST API
            'rest_base'             => null, // $taxonomy
            // '_builtin'              => false,
            //'update_count_callback' => '_update_post_term_count',
        ]);
    }
}


if (class_exists('MyBooking')) {
    $myBooking = new MyBooking();
    $myBooking->register();
}

register_activation_hook(__FILE__, [$myBooking, 'activation']);
register_deactivation_hook(__FILE__, [$myBooking, 'deactivation']);
// register_uninstall_hook(__FILE__, [$myBooking, 'uninstall']);

function myplugin_activate()
{
    global $myvar;
    echo $myvar;   // значение не равно 'Hello'
}
