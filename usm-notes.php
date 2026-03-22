<?php
/*
Plugin Name: USM Notes
Plugin URI: http://localhost
Description: Un plugin WordPress simplu
Version: 1.0
Author: Andreea
Author URI: http://localhost
License: GPL2
*/

function usm_notes_register_post_type() {
    $labels = array(
        'name'                  => 'Notite',
        'singular_name'         => 'Notita',
        'menu_name'             => 'Notite',
        'name_admin_bar'        => 'Notita',
        'add_new'               => 'Adauga notita',
        'add_new_item'          => 'Adauga o notita noua',
        'new_item'              => 'Notita noua',
        'edit_item'             => 'Editeaza notita',
        'view_item'             => 'Vezi notita',
        'all_items'             => 'Toate notitele',
        'search_items'          => 'Cauta notite',
        'not_found'             => 'Nu au fost gasite notite',
        'not_found_in_trash'    => 'Nu au fost gasite notite in cos',
        'archives'              => 'Arhiva notitelor'
    );

    $args = array(
        'labels'        => $labels,
        'public'        => true,
        'has_archive'   => true,
        'menu_icon'     => 'dashicons-welcome-write-blog',
        'supports'      => array('title', 'editor', 'author', 'thumbnail'),
        'show_in_rest'  => true
    );

    register_post_type('usm_note', $args);
}
add_action('init', 'usm_notes_register_post_type');


function usm_notes_register_taxonomy() {
    $labels = array(
        'name'              => 'Prioritati',
        'singular_name'     => 'Prioritate',
        'search_items'      => 'Cauta prioritati',
        'all_items'         => 'Toate prioritatile',
        'parent_item'       => 'Prioritate parinte',
        'parent_item_colon' => 'Prioritate parinte:',
        'edit_item'         => 'Editeaza prioritatea',
        'update_item'       => 'Actualizeaza prioritatea',
        'add_new_item'      => 'Adauga prioritate noua',
        'new_item_name'     => 'Nume prioritate noua',
        'menu_name'         => 'Prioritate'
    );

    $args = array(
        'hierarchical'      => true,
        'labels'            => $labels,
        'public'            => true,
        'show_admin_column' => true,
        'show_in_rest'      => true
    );

    register_taxonomy('priority', array('usm_note'), $args);
}
add_action('init', 'usm_notes_register_taxonomy');


function usm_notes_add_reminder_metabox() {
    add_meta_box(
        'usm_notes_reminder_date',
        'Data de reamintire',
        'usm_notes_reminder_metabox_callback',
        'usm_note',
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'usm_notes_add_reminder_metabox');


function usm_notes_reminder_metabox_callback($post) {
    wp_nonce_field('usm_notes_save_reminder_date', 'usm_notes_reminder_nonce');

    $value = get_post_meta($post->ID, '_usm_notes_reminder_date', true);

    echo '<label for="usm_notes_reminder_date_field">Selecteaza data de reamintire:</label><br><br>';
    echo '<input type="date" id="usm_notes_reminder_date_field" name="usm_notes_reminder_date_field" value="' . esc_attr($value) . '" required style="width:100%;">';
    echo '<p style="margin-top:8px; font-size:12px; color:#555;">Data nu poate fi in trecut.</p>';
}


function usm_notes_save_reminder_date($post_id) {
    if (!isset($_POST['usm_notes_reminder_nonce'])) {
        return;
    }

    if (!wp_verify_nonce($_POST['usm_notes_reminder_nonce'], 'usm_notes_save_reminder_date')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!isset($_POST['post_type']) || $_POST['post_type'] !== 'usm_note') {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (!isset($_POST['usm_notes_reminder_date_field'])) {
        return;
    }

    $reminder_date = sanitize_text_field($_POST['usm_notes_reminder_date_field']);
    $today = current_time('Y-m-d');

    if (empty($reminder_date)) {
        add_filter('redirect_post_location', function($location) {
            return add_query_arg('usm_notes_error', 'empty_date', $location);
        });
        return;
    }

    $date_obj = DateTime::createFromFormat('Y-m-d', $reminder_date);
    $is_valid_format = $date_obj && $date_obj->format('Y-m-d') === $reminder_date;

    if (!$is_valid_format) {
        add_filter('redirect_post_location', function($location) {
            return add_query_arg('usm_notes_error', 'invalid_date', $location);
        });
        return;
    }

    if ($reminder_date < $today) {
        add_filter('redirect_post_location', function($location) {
            return add_query_arg('usm_notes_error', 'past_date', $location);
        });
        return;
    }

    update_post_meta($post_id, '_usm_notes_reminder_date', $reminder_date);
}
add_action('save_post', 'usm_notes_save_reminder_date');


function usm_notes_admin_error_message() {
    if (!isset($_GET['usm_notes_error'])) {
        return;
    }

    $error = sanitize_text_field($_GET['usm_notes_error']);
    $message = '';

    if ($error === 'empty_date') {
        $message = 'Data de reamintire este obligatorie.';
    } elseif ($error === 'invalid_date') {
        $message = 'Data introdusa nu este valida.';
    } elseif ($error === 'past_date') {
        $message = 'Data de reamintire nu poate fi in trecut.';
    }

    if (!empty($message)) {
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($message) . '</p></div>';
    }
}
add_action('admin_notices', 'usm_notes_admin_error_message');


function usm_notes_add_reminder_column($columns) {
    $new_columns = array();

    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;

        if ($key === 'title') {
            $new_columns['reminder_date'] = 'Data reamintire';
        }
    }

    return $new_columns;
}
add_filter('manage_usm_note_posts_columns', 'usm_notes_add_reminder_column');


function usm_notes_show_reminder_column($column, $post_id) {
    if ($column === 'reminder_date') {
        $date = get_post_meta($post_id, '_usm_notes_reminder_date', true);

        if (!empty($date)) {
            echo esc_html($date);
        } else {
            echo '—';
        }
    }
}
add_action('manage_usm_note_posts_custom_column', 'usm_notes_show_reminder_column', 10, 2);

function usm_notes_shortcode($atts) {
    $atts = shortcode_atts(array(
        'priority'    => '',
        'before_date' => ''
    ), $atts, 'usm_notes');

    $tax_query = array();
    $meta_query = array();

    if (!empty($atts['priority'])) {
        $tax_query[] = array(
            'taxonomy' => 'priority',
            'field'    => 'name',
            'terms'    => sanitize_text_field($atts['priority'])
        );
    }

    if (!empty($atts['before_date'])) {
        $before_date = sanitize_text_field($atts['before_date']);

        $date_obj = DateTime::createFromFormat('Y-m-d', $before_date);
        $is_valid_date = $date_obj && $date_obj->format('Y-m-d') === $before_date;

        if ($is_valid_date) {
            $meta_query[] = array(
                'key'     => '_usm_notes_reminder_date',
                'value'   => $before_date,
                'compare' => '<=',
                'type'    => 'DATE'
            );
        }
    }

    $args = array(
        'post_type'      => 'usm_note',
        'post_status'    => 'publish',
        'posts_per_page' => -1
    );

    if (!empty($tax_query)) {
        $args['tax_query'] = $tax_query;
    }

    if (!empty($meta_query)) {
        $args['meta_query'] = $meta_query;
    }

    $query = new WP_Query($args);

    ob_start();

    echo '<div class="usm-notes-list">';

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();

            $post_id = get_the_ID();
            $reminder_date = get_post_meta($post_id, '_usm_notes_reminder_date', true);
            $terms = get_the_terms($post_id, 'priority');

            echo '<div class="usm-note-item">';
            echo '<h3 class="usm-note-title">' . esc_html(get_the_title()) . '</h3>';
            echo '<div class="usm-note-content">' . wp_kses_post(get_the_content()) . '</div>';

            if (!empty($reminder_date)) {
                echo '<p class="usm-note-date"><strong>Data reamintire:</strong> ' . esc_html($reminder_date) . '</p>';
            }

            if ($terms && !is_wp_error($terms)) {
                $priority_names = wp_list_pluck($terms, 'name');
                echo '<p class="usm-note-priority"><strong>Prioritate:</strong> ' . esc_html(implode(', ', $priority_names)) . '</p>';
            }

            echo '</div>';
        }
    } else {
        echo '<p class="usm-no-notes">Nu exista notite cu parametrii specificati</p>';
    }

    echo '</div>';

    wp_reset_postdata();

    return ob_get_clean();
}
add_shortcode('usm_notes', 'usm_notes_shortcode');


function usm_notes_enqueue_shortcode_styles() {
    $custom_css = '
        .usm-notes-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin: 20px 0;
        }

        .usm-note-item {
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 10px;
            background: #f9f9f9;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        }

        .usm-note-title {
            margin-bottom: 10px;
            color: #222;
            font-size: 22px;
        }

        .usm-note-content {
            margin-bottom: 12px;
            color: #444;
            line-height: 1.6;
        }

        .usm-note-date,
        .usm-note-priority {
            margin: 6px 0;
            color: #333;
        }

        .usm-no-notes {
            padding: 15px;
            background: #fff3f3;
            border: 1px solid #f0caca;
            border-radius: 8px;
            color: #a33;
        }
    ';

    wp_register_style('usm-notes-shortcode-style', false);
    wp_enqueue_style('usm-notes-shortcode-style');
    wp_add_inline_style('usm-notes-shortcode-style', $custom_css);
}
add_action('wp_enqueue_scripts', 'usm_notes_enqueue_shortcode_styles');