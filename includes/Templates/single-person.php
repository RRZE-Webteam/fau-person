<?php
/**
 * Display a single contact when the theme provides no single-person template.
 *
 * @package FAU_Person
 */

get_header();

while (have_posts()) :
    the_post();
    $person = FAU_Person\Data::fau_person_page(get_the_ID(), [], ['hstart' => 1], true);

    // FAU-Elemental and its child themes apply responsive margins to the post content.
    if (strcasecmp(get_template(), 'FAU-Elemental') === 0) :
        ?>
        <main id="main" class="site-main">
            <div class="wp-block-post-content">
                <?php echo $person; ?>
            </div>
        </main>
    <?php else : ?>
        <div id="content">
            <div class="container">
                <div class="row">
                    <div class="col-xs-12">
                        <?php echo $person; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif;
endwhile;

get_footer();
