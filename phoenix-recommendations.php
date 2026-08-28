<?php
/**
 * Plugin Name: Phoenix rEcommEndATions
 * Description: Advanced E-E-A-T recommendation engine with native Media Library uploader, animated marquee layout, automated JSON-LD schema, and expandable text truncation.
 * Version: 2.3.0
 * Author: Nate Balcom
 * Author URI: https://natebal.com
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 1. Register Custom Post Type & Meta Boxes
 */
function phoenix_rec_register_cpt() {
    $labels = [
        'name'               => 'Phoenix rEcommEndATions',
        'singular_name'      => 'Recommendation',
        'menu_name'          => 'rEcommEndATions',
        'add_new'            => 'Add New',
        'add_new_item'       => 'Add New Recommendation',
        'edit_item'          => 'Edit Recommendation',
        'new_item'           => 'New Recommendation',
        'view_item'          => 'View Recommendation',
        'search_items'       => 'Search Recommendations',
        'not_found'          => 'No recommendations found',
        'not_found_in_trash' => 'No recommendations found in trash',
    ];

    $args = [
        'labels'              => $labels,
        'public'              => false,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'query_var'           => true,
        'rewrite'             => [ 'slug' => 'phoenix-recommendation' ],
        'capability_type'     => 'post',
        'has_archive'         => false,
        'hierarchical'        => false,
        'menu_position'       => 20,
        'menu_icon'           => 'dashicons-awards',
        'supports'            => [ 'title', 'editor', 'custom-fields' ],
    ];

    register_post_type( 'phoenix_rec', $args );
}
add_action( 'init', 'phoenix_rec_register_cpt' );

function phoenix_rec_add_meta_boxes() {
    add_meta_box(
        'phoenix_rec_details',
        'Recommender Details & Media Context',
        'phoenix_rec_meta_box_callback',
        'phoenix_rec',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'phoenix_rec_add_meta_boxes' );

function phoenix_rec_meta_box_callback( $post ) {
    wp_nonce_field( 'phoenix_save_rec_meta', 'phoenix_rec_nonce' );
    
    $title_company = get_post_meta( $post->ID, '_phoenix_rec_title_company', true );
    $linkedin_url  = get_post_meta( $post->ID, '_phoenix_rec_linkedin_url', true );
    $website_url   = get_post_meta( $post->ID, '_phoenix_rec_website_url', true );
    $image_id      = get_post_meta( $post->ID, '_phoenix_rec_image_id', true );
    $image_url     = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';

    wp_enqueue_media();
    ?>
    <p>
        <label for="phoenix_rec_title_company"><strong>Job Title & Company (e.g., CTO at Enterprise AI Solutions):</strong></label><br>
        <input type="text" id="phoenix_rec_title_company" name="phoenix_rec_title_company" value="<?php echo esc_attr( $title_company ); ?>" style="width:100%;" placeholder="e.g., Chief Technology Officer at TechCorp">
        <span class="description" style="color: #666; font-size: 12px;">Tip: Using "at" or "@" automatically builds a nested Organization schema entity.</span>
    </p>
    <p>
        <label for="phoenix_rec_linkedin_url"><strong>LinkedIn Profile URL:</strong></label><br>
        <input type="url" id="phoenix_rec_linkedin_url" name="phoenix_rec_linkedin_url" value="<?php echo esc_url( $linkedin_url ); ?>" style="width:100%;" placeholder="https://www.linkedin.com/in/username/">
    </p>
    <p>
        <label for="phoenix_rec_website_url"><strong>Personal / Company Website URL:</strong></label><br>
        <input type="url" id="phoenix_rec_website_url" name="phoenix_rec_website_url" value="<?php echo esc_url( $website_url ); ?>" style="width:100%;" placeholder="https://example.com">
    </p>
    <hr style="margin: 20px 0; border: none; border-top: 1px solid #ddd;">
    <p>
        <label><strong>Recommender Headshot / Avatar:</strong></label><br>
        <div style="margin: 10px 0;">
            <img id="phoenix-rec-img-preview" src="<?php echo esc_url( $image_url ); ?>" style="max-width: 80px; max-height: 80px; display: <?php echo $image_url ? 'block' : 'none'; ?>; border-radius: 50%; object-fit: cover; border: 2px solid #2563eb;" />
        </div>
        <input type="hidden" id="phoenix_rec_image_id" name="phoenix_rec_image_id" value="<?php echo esc_attr( $image_id ); ?>">
        <button type="button" class="button button-secondary" id="phoenix_rec_upload_btn">Select from Media Library</button>
        <button type="button" class="button button-link-delete" id="phoenix_rec_remove_btn" style="display: <?php echo $image_url ? 'inline-block' : 'none'; ?>; margin-left: 10px;">Remove Image</button>
    </p>

    <script>
    jQuery(document).ready(function($){
        var mediaUploader;
        $('#phoenix_rec_upload_btn').click(function(e) {
            e.preventDefault();
            if (mediaUploader) {
                mediaUploader.open();
                return;
            }
            mediaUploader = wp.media.frames.file_frame = wp.media({
                title: 'Choose Recommender Headshot',
                button: { text: 'Use this image' },
                multiple: false
            });
            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $('#phoenix_rec_image_id').val(attachment.id);
                $('#phoenix_rec_img-preview').attr('src', attachment.url).show();
                $('#phoenix_rec_remove_btn').show();
            });
            mediaUploader.open();
        });
        $('#phoenix_rec_remove_btn').click(function(e) {
            e.preventDefault();
            $('#phoenix_rec_image_id').val('');
            $('#phoenix_rec_img-preview').attr('src', '').hide();
            $(this).hide();
        });
    });
    </script>
    <?php
}

function phoenix_save_recommendation_meta( $post_id ) {
    if ( ! isset( $_POST['phoenix_rec_nonce'] ) || ! wp_verify_nonce( $_POST['phoenix_rec_nonce'], 'phoenix_save_rec_meta' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    if ( isset( $_POST['phoenix_rec_title_company'] ) ) {
        update_post_meta( $post_id, '_phoenix_rec_title_company', sanitize_text_field( $_POST['phoenix_rec_title_company'] ) );
    }
    if ( isset( $_POST['phoenix_rec_linkedin_url'] ) ) {
        update_post_meta( $post_id, '_phoenix_rec_linkedin_url', esc_url_raw( $_POST['phoenix_rec_linkedin_url'] ) );
    }
    if ( isset( $_POST['phoenix_rec_website_url'] ) ) {
        update_post_meta( $post_id, '_phoenix_rec_website_url', esc_url_raw( $_POST['phoenix_rec_website_url'] ) );
    }
    if ( isset( $_POST['phoenix_rec_image_id'] ) ) {
        update_post_meta( $post_id, '_phoenix_rec_image_id', intval( $_POST['phoenix_rec_image_id'] ) );
    }
}
add_action( 'save_post_phoenix_rec', 'phoenix_save_recommendation_meta' );

/**
 * 2. Render Shortcode Carousel & Advanced JSON-LD Schema
 */
function phoenix_recommendations_shortcode( $atts ) {
    $atts = shortcode_atts( [
        'limit' => -1,
    ], $atts, 'phoenix_recommendations' );

    $query = new WP_Query( [
        'post_type'      => 'phoenix_rec',
        'posts_per_page' => intval( $atts['limit'] ),
        'orderby'        => 'date',
        'order'          => 'DESC',
    ] );

    if ( ! $query->have_posts() ) {
        return '<p>No recommendations found.</p>';
    }

    $schema_reviews = [];
    
    // Collect post data cleanly so we can duplicate it for the seamless marquee loop
    $cards_html = '';

    while ( $query->have_posts() ) {
        $query->the_post();
        $post_id       = get_the_ID();
        $title_company = get_post_meta( $post_id, '_phoenix_rec_title_company', true );
        $linkedin_url  = get_post_meta( $post_id, '_phoenix_rec_linkedin_url', true );
        $website_url   = get_post_meta( $post_id, '_phoenix_rec_website_url', true );
        $image_id      = get_post_meta( $post_id, '_phoenix_rec_image_id', true );
        $avatar_url    = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
        
        $author_name   = get_the_title();
        $raw_content   = get_post_field( 'post_content', $post_id );
        $clean_content = wp_strip_all_tags( $raw_content );
        $publish_date  = get_the_date( 'c' );

        // Truncate quote to 20 words for initial display
        $words       = explode( ' ', $clean_content );
        $word_limit  = 20;
        if ( count( $words ) > $word_limit ) {
            $short_words = array_slice( $words, 0, $word_limit );
            $truncated_text = implode( ' ', $short_words );
            $has_more = true;
        } else {
            $truncated_text = $clean_content;
            $has_more = false;
        }

        // Extract domain cleanly for website display name
        $website_display = '';
        if ( $website_url ) {
            $parsed_url = parse_url( $website_url );
            $website_display = isset( $parsed_url['host'] ) ? str_replace( 'www.', '', $parsed_url['host'] ) : $website_url;
        }

        // Smart parsing for Schema Organization matching
        $job_title = $title_company;
        $org_name  = '';
        if ( stripos( $title_company, ' at ' ) !== false ) {
            $parts = explode( ' at ', $title_company, 2 );
            $job_title = trim( $parts[0] );
            $org_name  = trim( $parts[1] );
        } elseif ( stripos( $title_company, ' @ ' ) !== false ) {
            $parts = explode( ' @ ', $title_company, 2 );
            $job_title = trim( $parts[0] );
            $org_name  = trim( $parts[1] );
        }

        // Build Author Schema Array
        $author_schema = [
            '@type'    => 'Person',
            'name'     => $author_name,
            'jobTitle' => $job_title ?: 'Industry Professional',
            'sameAs'   => array_values( array_filter( [ $linkedin_url, $website_url ] ) )
        ];

        if ( ! empty( $org_name ) ) {
            $author_schema['worksFor'] = [
                '@type' => 'Organization',
                'name'  => $org_name,
                'url'   => $website_url ? $website_url : ''
            ];
        }

        $schema_reviews[] = [
            '@type'         => 'Review',
            'datePublished' => $publish_date,
            'reviewRating'  => [
                '@type'      => 'Rating',
                'ratingValue'=> '5',
                'bestRating' => '5'
            ],
            'author'        => $author_schema,
            'reviewBody'    => $clean_content,
            'itemReviewed'  => [
                '@type'    => 'Person',
                'name'     => 'Nate Balcom',
                'jobTitle' => 'Technical User Experience Architect',
                'url'      => 'https://natebal.com'
            ]
        ];

        // Build individual card markup matching your marquee structure
        ob_start();
        ?>
        <div class="nb-plugin-card phoenix-rec-card-item">
            <div class="nb-plugin-card-body" style="display:flex; flex-direction:column; justify-content:space-between; height:100%;">
                <div>
                    <div class="phoenix-rec-author-row" style="display: flex; align-items: center; gap: 15px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); padding-bottom: 15px; margin-bottom: 15px;">
                        <?php if ( $avatar_url ) : ?>
                            <div class="phoenix-rec-avatar">
                                <img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $author_name ); ?>" style="width: 75px; height: 75px; border-radius: 50%; object-fit: cover; border: 1px solid rgba(56, 189, 248, 0.3);">
                            </div>
                        <?php endif; ?>
                        <div class="phoenix-rec-meta" style="display: flex; flex-direction: column; gap: 2px;">
                            <h4 class="phoenix-rec-name" style="color: #ffffff; font-size: 1rem; font-weight: 700; margin: 0; line-height: 1.2;"><?php echo esc_html( $author_name ); ?></h4>
                            <?php if ( $title_company ) : ?>
                                <div class="phoenix-rec-title" style="color: #94a3b8; font-size: 0.8rem; margin: 0; line-height: 1.2;"><?php echo esc_html( $title_company ); ?></div>
                            <?php endif; ?>
                            <?php if ( $website_url ) : ?>
                                <div class="phoenix-rec-web-link">
                                    <a href="<?php echo esc_url( $website_url ); ?>" target="_blank" rel="noopener" style="color: #42b7ea; font-size: 0.78rem; text-decoration: none;">
                                        <?php echo esc_html( $website_display ); ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="nb-plugin-card-tag">RECOMMENDATION</div>
                    
                    <div class="nb-plugin-card-p phoenix-rec-content" style="color: #94a3b8; font-size: 0.84rem; line-height: 1.5; margin: 0 0 16px 0;">
                        <span class="phoenix-rec-short-text"><?php echo esc_html( $truncated_text ); ?><?php if ( $has_more ) : ?>...<?php endif; ?></span>
                        <?php if ( $has_more ) : ?>
                            <span class="phoenix-rec-full-text" style="display:none;"><?php echo wp_kses_post( wpautop( $raw_content ) ); ?></span>
                            <a href="#" class="phoenix-rec-toggle-more" style="color: #38bdf8; text-decoration: none; margin-left: 4px; font-weight: 700;">more →</a>
                        <?php else: ?>
                            <?php echo wp_kses_post( wpautop( $raw_content ) ); ?>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ( $linkedin_url ) : ?>
                    <div>
                        <a href="<?php echo esc_url( $linkedin_url ); ?>" target="_blank" rel="noopener" class="nb-plugin-card-link">LinkedIn Profile →</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $cards_html .= ob_get_clean();
    }
    wp_reset_postdata();

    ob_start();
    ?>
    <div class="nb-homepage-marquee-section nb-plugins-marquee-section">
        <div class="nb-plugins-header-bar">
            <div>
                <h3 class="nb-plugins-header-title">RECOMMENDATIONS</h3>
                <p class="nb-plugins-header-sub">Professional endorsements and architecture reviews from engineering leaders.</p>
            </div>
        </div>
        <div class="nb-marquee-viewport">
            <div class="nb-marquee-track">
                <!-- Original Loop -->
                <?php echo $cards_html; ?>
                <!-- Duplicate Loop for Seamless Infinite Scroll Animation -->
                <?php echo $cards_html; ?>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('click', function(e) {
        if (e.target && e.target.classList.contains('phoenix-rec-toggle-more')) {
            e.preventDefault();
            var contentDiv = e.target.closest('.phoenix-rec-content');
            var shortSpan = contentDiv.querySelector('.phoenix-rec-short-text');
            var fullSpan = contentDiv.querySelector('.phoenix-rec-full-text');
            
            if (shortSpan) shortSpan.style.display = 'none';
            if (fullSpan) fullSpan.style.display = 'block';
            e.target.style.display = 'none';
        }
    });
    </script>
    <?php 

    if ( ! empty( $schema_reviews ) ) {
        $schema_data = [
            '@context' => 'https://schema.org',
            '@graph'   => $schema_reviews
        ];
        echo '<script type="application/ld+json">' . wp_json_encode( $schema_data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . '</script>';
    }
    
    return ob_get_clean();
}
add_shortcode( 'phoenix_recommendations', 'phoenix_recommendations_shortcode' );

/**
 * 3. Enqueue Marquee Carousel Stylesheet
 */
function phoenix_rec_styles() {
    ?>
    <style>
        /* Container & Alignment Engine */
        .nb-homepage-marquee-section,
        .nb-plugins-marquee-section { 
            margin: 10px 0 20px 0 !important; 
            width: 100% !important; 
            box-sizing: border-box !important; 
        }
        .nb-plugins-header-bar { 
            display: flex !important; 
            justify-content: space-between !important; 
            align-items: flex-end !important; 
            margin-bottom: 24px !important; 
            border-bottom: 1px solid rgba(255,255,255,0.1) !important; 
            padding-bottom: 16px !important; 
        }
        .nb-plugins-header-title { 
            color: #ffffff !important; 
            font-size: 1.5rem !important; 
            margin: 0 0 6px 0 !important; 
            font-weight: 700 !important; 
            text-transform: uppercase !important; 
            letter-spacing: 1.2px !important; 
        }
        .nb-plugins-header-sub { 
            color: #94a3b8 !important; 
            font-size: 0.92rem !important; 
            margin: 0 !important; 
            line-height: 1.6 !important;
        }

        /* Marquee Viewport Reset */
        .nb-marquee-viewport { 
            overflow: hidden !important; 
            position: relative !important; 
            width: 100% !important; 
            max-width: 100% !important;
            mask-image: linear-gradient(to right, transparent, black 4%, black 96%, transparent) !important; 
            -webkit-mask-image: linear-gradient(to right, transparent, black 4%, black 96%, transparent) !important; 
            padding: 8px 0 !important; 
        }

        /* Track Reset: Forced Single-Line No-Wrap Layout */
        .nb-marquee-track { 
            display: flex !important; 
            flex-wrap: nowrap !important; 
            width: max-content !important; 
            max-width: none !important; 
            gap: 24px !important; 
            -webkit-animation: nbMarqueeScroll 40s linear infinite !important;
            animation: nbMarqueeScroll 40s linear infinite !important; 
            will-change: transform; 
        }

        /* Desktop Hover Pause Guard */
        @media (hover: hover) and (pointer: fine) {
            .nb-marquee-viewport:hover .nb-marquee-track { 
                -webkit-animation-play-state: paused !important;
                animation-play-state: paused !important; 
            }
        }

        @-webkit-keyframes nbMarqueeScroll { 
            0% { -webkit-transform: translateX(0); transform: translateX(0); } 
            100% { -webkit-transform: translateX(-50%); transform: translateX(-50%); } 
        }
        @keyframes nbMarqueeScroll { 
            0% { -webkit-transform: translateX(0); transform: translateX(0); } 
            100% { -webkit-transform: translateX(-50%); transform: translateX(-50%); } 
        }

        /* Strict Card Sizing Guard */
        .nb-plugin-card { 
            flex: 0 0 350px !important; 
            width: 350px !important;
            max-width: 350px !important;
            min-width: 350px !important;
            flex-shrink: 0 !important; 
            background: rgba(15, 23, 42, 0.85) !important; 
            border: 1px solid rgba(255, 255, 255, 0.12) !important; 
            border-radius: 12px !important; 
            overflow: hidden !important; 
            text-decoration: none !important; 
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important; 
            display: flex !important; 
            flex-direction: column !important; 
            padding: 0 !important; 
            margin: 0 !important; 
        }
        .nb-plugin-card:hover { 
            transform: translateY(-4px) !important; 
            border-color: #2862eb !important; 
            box-shadow: 0 8px 25px rgba(40, 98, 235, 0.35) !important; 
            background: rgba(30, 41, 59, 0.95) !important; 
        }
        .nb-plugin-card-body { 
            padding: 20px !important; 
            display: flex !important; 
            flex-direction: column !important; 
            flex-grow: 1 !important; 
        }
        .nb-plugin-card-tag { 
            font-size: 0.68rem !important; 
            font-weight: 700 !important; 
            color: #38bdf8 !important; 
            text-transform: uppercase !important; 
            letter-spacing: 1px !important; 
            margin-bottom: 8px !important; 
        }
        .nb-plugin-card-link { 
            color: #38bdf8 !important; 
            font-size: 0.78rem !important; 
            font-weight: 700 !important; 
            text-transform: uppercase !important; 
            letter-spacing: 0.5px !important; 
            display: inline-flex !important; 
            align-items: center !important; 
            gap: 4px !important; 
            text-decoration: none !important;
        }

        @media (max-width: 768px) {
            .nb-plugin-card { 
                flex: 0 0 280px !important; 
                width: 280px !important;
                max-width: 280px !important;
                min-width: 280px !important;
            }
            .nb-plugins-header-bar { 
                flex-direction: column !important; 
                align-items: flex-start !important; 
                gap: 12px !important; 
            }
        }
    </style>
    <?php
}
add_action( 'wp_head', 'phoenix_rec_styles' );
