<?php
 
get_header(); 
$screenreadertitle = __('Contact list','fau-person');
?>
    <div id="content">
        <div class="container">
	    <div class="row">
		<main class="col-xs-12" id="droppoint">
		    <h1 class="screen-reader-text"><?php echo $screenreadertitle; ?></h1>   

                    <?php while ( have_posts() ) {
			the_post();
			$id = $post->ID;
			if ($id) {			

			     echo FAU_Person\Shortcodes\Kontakt::shortcode_kontakt(array("id"=> $post->ID, 'format' => 'kompakt', 'showlink' => 0, 'showlist' => 1 ));
			} else { ?>
			    <p class="hinweis">
				<strong><?php _e('We are sorry.','fau-person'); ?></strong><br>
				<?php _e('We cannot get any information about this contact.','fau-person'); ?>
			    </p>
			<?php } 
		    } ?>                                  
		    <nav class="navigation">
			<div class="nav-previous"><?php previous_posts_link(__('<span class="meta-nav">&laquo;</span> Back', 'fau-person')); ?></div>
			<div class="nav-next"><?php next_posts_link(__('Next <span class="meta-nav">&raquo;</span>', 'fau-person'), '' ); ?></div>
		    </nav>
		</main>
	    </div>    
	</div>
    </div>
<?php 
get_template_part('template-parts/footer', 'social'); 
get_footer(); 

