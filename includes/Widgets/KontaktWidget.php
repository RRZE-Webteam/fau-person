<?php

namespace FAU_Person\Widgets;

defined('ABSPATH') || exit;

use FAU_Person\Main;
use FAU_Person\Data;

class KontaktWidget extends \WP_Widget {
    public function __construct() {
        parent::__construct(
            'KontaktWidget',
            __('Contact card', 'fau-person'),
            array('description' => __('Show contact information', 'fau-person'), 'class' => 'KontaktWidget')
        );
    }

    /**
     * Formular in der Widget-Verwaltung.
     *
     * @param array $instance Gespeicherte Einstellungen.
     * @return void
     */
    public function form($instance) {
        $instance = wp_parse_args((array) $instance, ['title' => '', 'id' => 0]);
        $selectedId = absint($instance['id']);

        // Nur veröffentlichte Kontakte, wie bei der Ausgabe (C6).
        $persons = get_posts([
            'post_type' => 'person',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);

        echo '<p>';
        echo '<label for="' . esc_attr($this->get_field_id('title')) . '">' . esc_html__('Title', 'fau-person') . ':</label> ';
        echo '<input class="widefat" type="text" id="' . esc_attr($this->get_field_id('title')) . '" name="' . esc_attr($this->get_field_name('title')) . '" value="' . esc_attr($instance['title']) . '" />';
        echo '</p>';

        echo '<p>';
        echo '<label for="' . esc_attr($this->get_field_id('id')) . '">' . esc_html__('Contact', 'fau-person') . ':</label> ';
        echo '<select class="widefat" id="' . esc_attr($this->get_field_id('id')) . '" name="' . esc_attr($this->get_field_name('id')) . '">';
        foreach ($persons as $item) {
            echo '<option value="' . esc_attr($item->ID) . '"' . selected($selectedId, (int) $item->ID, false) . '>' . esc_html($item->post_title) . '</option>';
        }
        echo '</select>';
        echo '</p>';
    }

    /**
     * Speichert die Einstellungen des Widgets.
     *
     * @param array $new_instance Neue Werte aus dem Formular.
     * @param array $old_instance Bisherige Werte.
     * @return array
     */
    public function update($new_instance, $old_instance) {
        $instance = (array) $old_instance;
        $instance['id'] = isset($new_instance['id']) ? absint($new_instance['id']) : 0;
        $instance['title'] = isset($new_instance['title']) ? sanitize_text_field(wp_unslash($new_instance['title'])) : '';
        return $instance;
    }

    /**
     * Gibt das Widget aus.
     *
     * @param array $args     Vom Theme gelieferte Umgebung (before_widget usw.).
     * @param array $instance Gespeicherte Einstellungen.
     * @return void
     */
    public function widget($args, $instance) {
        $id = isset($instance['id']) ? absint($instance['id']) : 0;

        // Nur veröffentlichte Kontakte ausgeben (C6).
        if ($id === 0 || !Data::is_published_contact($id)) {
            return;
        }

        Main::enqueueForeignThemes();

        $beforeWidget = $args['before_widget'] ?? '';
        $afterWidget = $args['after_widget'] ?? '';
        $beforeTitle = $args['before_title'] ?? '';
        $afterTitle = $args['after_title'] ?? '';

        $title = isset($instance['title']) ? (string) $instance['title'] : '';
        $title = apply_filters('widget_title', $title, $instance, $this->id_base);

        // before_widget, after_widget, before_title und after_title liefert das Theme
        // bei der Registrierung der Sidebar; sie werden wie im WordPress-Core unverändert ausgegeben.
        echo $beforeWidget;
        if ($title !== '') {
            echo $beforeTitle . esc_html($title) . $afterTitle . "\n";
        }

        $displayfield = Data::get_display_field('sidebar');
        $args['hstart'] = 2;
        if (preg_match('/<h(\d+)/', $beforeTitle, $matches)) {
            $args['hstart'] = intval($matches[1]) + 1;
        }

        echo Data::fau_person_sidebar($id, $displayfield, $args);
        echo $afterWidget;
    }
}
