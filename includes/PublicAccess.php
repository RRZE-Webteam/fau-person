<?php

namespace FAU_Person;

defined('ABSPATH') || exit;

/**
 * Begrenzt die maschinenlesbaren Zugriffswege auf Kontakte.
 *
 * Personendaten sollen nur auf den Webseiten selbst erscheinen, nicht als
 * Feed und nicht per oEmbed. Die REST-API ist für den CPT ohnehin nicht
 * freigegeben (kein show_in_rest).
 *
 * Gesperrt werden:
 * - Feeds: Archiv-Feed (/person/feed/), Feed per Parameter
 *   (?post_type=person&feed=rss2), Kategorie-Feeds (persons_category),
 *   Kommentar-Feeds einzelner Kontakte. Aus Such-Feeds werden Kontakte
 *   herausgefiltert.
 * - oEmbed: JSON-Endpunkt (/wp-json/oembed/1.0/embed?url=…), die
 *   Discovery-Links im Seitenkopf und die Einbettungsseite (/person/…/embed/).
 */
class PublicAccess {
    const POST_TYPE = 'person';
    const TAXONOMY = 'persons_category';

    public function onLoaded() {
        add_action('pre_get_posts', [$this, 'excludeFromFeeds']);
        add_action('template_redirect', [$this, 'blockFeedsAndEmbeds'], 1);
        add_filter('oembed_request_post_id', [$this, 'blockOembedRequest'], 10, 1);
        add_filter('oembed_discovery_links', [$this, 'removeOembedDiscoveryLinks']);
    }

    /**
     * Entfernt Kontakte aus Feeds, die mehrere Beitragstypen umfassen (z. B. Such-Feeds).
     *
     * @param \WP_Query $query
     * @return void
     */
    public function excludeFromFeeds($query) {
        if (is_admin() || !$query->is_main_query() || !$query->is_feed()) {
            return;
        }

        $postType = $query->get('post_type');

        if ($query->is_search() && (empty($postType) || $postType === 'any')) {
            $types = get_post_types(['exclude_from_search' => false]);
            unset($types[self::POST_TYPE]);
            $query->set('post_type', array_values($types));
            return;
        }

        if (is_array($postType) && in_array(self::POST_TYPE, $postType, true)) {
            $query->set('post_type', array_values(array_diff($postType, [self::POST_TYPE])));
        }
    }

    /**
     * Beantwortet Feed- und Einbettungsaufrufe für Kontakte mit 404.
     *
     * @return void
     */
    public function blockFeedsAndEmbeds() {
        $isPersonRequest = is_singular(self::POST_TYPE)
            || is_post_type_archive(self::POST_TYPE)
            || is_tax(self::TAXONOMY)
            || get_query_var('post_type') === self::POST_TYPE;

        if (!$isPersonRequest || (!is_feed() && !is_embed())) {
            return;
        }

        wp_die(
            esc_html__('No feeds or embeds are provided for contacts.', 'fau-person'),
            esc_html__('Not found', 'fau-person'),
            ['response' => 404]
        );
    }

    /**
     * Lässt den oEmbed-Endpunkt für Kontakte ins Leere laufen (404).
     *
     * @param int $postId Vom Endpunkt ermittelte Beitrags-ID.
     * @return int
     */
    public function blockOembedRequest($postId) {
        if ($postId && get_post_type($postId) === self::POST_TYPE) {
            return 0;
        }
        return $postId;
    }

    /**
     * Entfernt die oEmbed-Discovery-Links aus dem Seitenkopf von Kontaktseiten.
     *
     * @param string $output HTML der Discovery-Links.
     * @return string
     */
    public function removeOembedDiscoveryLinks($output) {
        if (is_singular(self::POST_TYPE)) {
            return '';
        }
        return $output;
    }
}
