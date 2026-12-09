<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
require_once PGC_SGB_PATH . '/blocks/simply_post.php';
require_once PGC_SGB_PATH . '/blocks/simply_widget.php';
require_once PGC_SGB_PATH . '/blocks/class-elementor.php';
require_once PGC_SGB_PATH . '/blocks/simply_dashboard_widget.php';
function pgc_sgb_amp_item(  $item  ) {
    if ( !isset( $item ) ) {
        return '';
    }
    $assetsFolder = PGC_SGB_URL . 'assets/';
    $itemElemant = null;
    $image = array();
    if ( $item['type'] === 'video' || $item['type'] === 'audio' ) {
        if ( isset( $item['image'] ) && isset( $item['image']['width'] ) && intval( $item['image']['width'] ) >= 150 ) {
            $image['src'] = $item['image']['src'];
            $image['width'] = ( isset( $item['image']['width'] ) ? $item['image']['width'] : '300' );
            $image['height'] = ( isset( $item['image']['height'] ) ? $item['image']['height'] : '300' );
        } else {
            if ( $item['type'] === 'audio' ) {
                $image['src'] = $assetsFolder . 'holder-mp3.png';
                $image['width'] = '300';
                $image['height'] = '300';
            }
        }
    } else {
        if ( $item['type'] === 'image' ) {
            $srcset = '"';
            if ( isset( $item['sizes'] ) && isset( $item['sizes']['medium'] ) ) {
                $srcset = $srcset . esc_url( $item['sizes']['medium']['url'] ) . ' ';
                $srcset = $srcset . (( isset( $item['sizes']['medium']['width'] ) ? $item['sizes']['medium']['width'] : '300' )) . 'w';
            }
            if ( isset( $item['sizes'] ) && isset( $item['sizes']['large'] ) ) {
                $srcset = $srcset . ',';
                $srcset = $srcset . esc_url( $item['sizes']['large']['url'] ) . ' ';
                $srcset = $srcset . (( isset( $item['sizes']['large']['width'] ) ? $item['sizes']['large']['width'] : '300' )) . 'w';
            }
            $srcset = $srcset . ',';
            $srcset = $srcset . esc_url( $item['url'] ) . ' ';
            $srcset = $srcset . (( isset( $item['width'] ) ? $item['width'] : '300' )) . 'w';
            $srcset = $srcset . '" sizes="250px"';
            if ( isset( $item['sizes'] ) && isset( $item['sizes']['medium'] ) ) {
                $image['src'] = $item['sizes']['medium']['url'];
                $image['width'] = ( isset( $item['sizes']['medium']['width'] ) ? $item['sizes']['medium']['width'] : '300' );
                $image['height'] = ( isset( $item['sizes']['medium']['height'] ) ? $item['sizes']['medium']['height'] : '300' );
            } else {
                $image['src'] = $item['url'];
                $image['width'] = ( isset( $item['width'] ) ? $item['width'] : '300' );
                $image['height'] = ( isset( $item['height'] ) ? $item['height'] : '300' );
            }
        }
    }
    if ( $item['type'] === 'image' || $item['type'] === 'audio' ) {
        $itemElemant = '<img alt="' . esc_attr( ( isset( $item['alt'] ) ? $item['alt'] : '' ) ) . '" width="' . esc_attr( $image['width'] ) . '" height="' . esc_attr( $image['height'] ) . '" loading="lazy" ' . 'src="' . esc_url( $image['src'] ) . '"' . (( isset( $srcset ) ? ' srcset=' . $srcset : '' )) . '/>';
        if ( $item['type'] === 'audio' ) {
            $audioEl = '<audio controls src="' . esc_url( $item['url'] ) . '"></audio>';
            $itemElemant = $itemElemant . $audioEl;
        } else {
            if ( isset( $item['postlink'] ) ) {
                $itemElemant = '<a href="' . esc_url( $item['postlink'] ) . '" target="_blank">' . $itemElemant . '</a>';
            } else {
                $itemElemant = '<a href="' . esc_url( $item['url'] ) . '">' . $itemElemant . '</a>';
            }
        }
    } else {
        if ( $item['type'] === 'video' ) {
            $poster = ( $image ? 'poster="' . esc_url( $image['src'] ) . '"' : '' );
            $itemElemant = '<video controls preload="none" ' . $poster . ' src="' . esc_url( $item['url'] ) . '"></video>';
        }
    }
    if ( isset( $itemElemant ) ) {
        if ( isset( $item['caption'] ) && $item['caption'] !== '' ) {
            $captionWrap = '<div class="sgb-item-caption"><em>' . wp_kses_post( $item['caption'] ) . '</em></div>';
            $itemElemant = $itemElemant . $captionWrap;
        }
        return $itemWrap = '<div class="sgb-item">' . $itemElemant . '</div>';
    }
    return '';
}

function pgc_sgb_noscript(  $items  ) {
    if ( !$items ) {
        return '';
    }
    $noscript = '';
    foreach ( $items as $item ) {
        $noscript = $noscript . pgc_sgb_amp_item( $item );
    }
    return $noscript;
}

function pgc_sgb_render_callback(  $atr, $content  ) {
    wp_enqueue_style( PGC_SGB_SLUG . '-frontend' );
    wp_enqueue_script( PGC_SGB_SLUG . '-script' );
    /** galleryType-1.1.0  galleryData-1.7.0 */
    if ( isset( $atr['galleryType'] ) === false ) {
        return $content;
    }
    $galleryDataArr = $atr;
    unset($galleryDataArr['attachmentsIDsVerified']);
    unset($galleryDataArr['startPosIndex']);
    unset($galleryDataArr['selectedItems']);
    $galleryQueryData = null;
    $galleryId = ( !isset( $atr['galleryId'] ) || $atr['galleryId'] === '' ? wp_unique_id( 'pgc_sgb_' ) : $atr['galleryId'] );
    $galleryDataArr['galleryId'] = $galleryId;
    if ( isset( $atr['images'] ) && is_array( $atr['images'] ) ) {
        $galleryDataArr['images'] = array_map( 'pgc_sgb_prepare_item_for_js', $atr['images'] );
    } else {
        $atr['images'] = array();
        $galleryDataArr['images'] = array();
    }
    $galleryDataArr['itemsMetaDataCollection'] = ( isset( $atr['itemsMetaDataCollection'] ) && is_array( $atr['itemsMetaDataCollection'] ) ? $atr['itemsMetaDataCollection'] : array() );
    if ( isset( $galleryDataArr['galleryVMQuery'] ) && is_array( $galleryDataArr['galleryVMQuery'] ) ) {
        if ( isset( $galleryDataArr['galleryVMQuery']['access_token'] ) ) {
            $galleryDataArr['galleryVMQuery']['access_token'] = '***';
        }
    }
    $galleryData = serialize_block_attributes( $galleryDataArr );
    $skinType = substr( $atr['galleryType'], 8 );
    $align = '';
    if ( isset( $atr['align'] ) ) {
        $align = $align . 'align' . $atr['align'];
    }
    $className = PGC_SGB_BLOCK_PREF . sanitize_html_class( $skinType ) . ' ' . sanitize_html_class( $align );
    if ( isset( $atr['className'] ) ) {
        $className = $className . ' ' . sanitize_html_class( $atr['className'] );
    }
    if ( $skinType === 'slider' || $skinType === 'splitcarousel' || $skinType === 'horizon' || $skinType === 'accordion' || $skinType === 'showcase' ) {
        $minHeight = ( isset( $atr['sliderMaxHeight'] ) ? absint( $atr['sliderMaxHeight'] ) : 400 );
        $minHeight = ( $minHeight > 0 ? $minHeight : 400 );
        $style = ' style="min-height:' . $minHeight . 'px"';
    }
    $is_indexing = !array_key_exists( 'isIndexing', $atr ) || filter_var( $atr['isIndexing'], FILTER_VALIDATE_BOOLEAN );
    $is_noscript = !array_key_exists( 'isNoScript', $atr ) || filter_var( $atr['isNoScript'], FILTER_VALIDATE_BOOLEAN );
    $noscript = '';
    if ( $is_indexing ) {
        $html = pgc_sgb_noscript( $atr['images'] );
        if ( $is_noscript ) {
            $noscript = sprintf( '<div class="simply-gallery-amp pgc_sgb_slider %s"><noscript><div class="sgb-gallery">%s</div></noscript></div>', esc_attr( $align ), $html );
        } else {
            $noscript = sprintf( '<div class="simply-gallery-amp pgc_sgb_slider %s" style="display: none;"><div class="sgb-gallery">%s</div></div>', esc_attr( $align ), $html );
        }
    }
    $preloaderColor = ( isset( $galleryDataArr['galleryPreloaderColor'] ) ? $galleryDataArr['galleryPreloaderColor'] : '#d4d4d4' );
    $preloder = '<div class="sgb-preloader" id="pr_' . esc_attr( $galleryId ) . '">
	<div class="sgb-square" style="background:' . esc_attr( $preloaderColor ) . '"></div>
	<div class="sgb-square" style="background:' . esc_attr( $preloaderColor ) . '"></div>
	<div class="sgb-square" style="background:' . esc_attr( $preloaderColor ) . '"></div>
	<div class="sgb-square" style="background:' . esc_attr( $preloaderColor ) . '"></div></div>';
    $html = '<div class="pgc-sgb-cb ' . $className . '" data-gallery-id="' . esc_attr( $galleryId ) . '"' . (( isset( $style ) ? pgc_sgb_sanitize_custom_css( $style ) : '' )) . '>' . $preloder . $noscript . '<script type="application/json" class="sgb-data">' . $galleryData . '</script>' . '<script>(function(){if(window.PGC_SGB && window.PGC_SGB.searcher){window.PGC_SGB.searcher.initBlocks()}})()</script>' . '</div>';
    return $html;
}

function pgc_sgb_sanitize_custom_css(  $css  ) {
    $css = preg_replace( '#/\\*.*?\\*/#s', '', $css );
    $css = preg_replace( '/on\\w+\\s*=\\s*[^\\s>]*/i', '', $css );
    $css = preg_replace( '/expression\\s*\\(.*?\\)/i', '', $css );
    $css = preg_replace( '/url\\s*\\(\\s*[\'"]?\\s*javascript\\s*:[^)]*\\)/i', '', $css );
    $css = preg_replace( '/javascript\\s*:[^;"}]*/i', '', $css );
    $css = preg_replace( '/on\\w+\\s*=\\s*"[^"]*"/i', '', $css );
    $css = preg_replace( '/@import[^;]+;/i', '', $css );
    return esc_attr( trim( $css ) );
}

function pgc_sgb_noscript_style() {
    echo '<noscript><style>.simply-gallery-amp{ display: block !important; }</style></noscript>';
    echo '<noscript><style>.sgb-preloader{ display: none !important; }</style></noscript>';
}

add_action( 'wp_head', 'pgc_sgb_noscript_style' );
function pgc_sgb_action_customize_preview_init() {
    wp_enqueue_style( PGC_SGB_SLUG . '-frontend' );
    wp_enqueue_script( PGC_SGB_SLUG . '-script' );
}

function pgc_sgb_ajaxQueryAttachmentsArgs(  $query  ) {
    if ( isset( $_REQUEST['query']['pgc_sgb'] ) && isset( $_REQUEST['query']['terms'] ) && isset( $_REQUEST['query']['taxonomy'] ) ) {
        $taxonomy = sanitize_text_field( wp_unslash( $_REQUEST['query']['taxonomy'] ) );
        $terms = sanitize_text_field( wp_unslash( $_REQUEST['query']['terms'] ) );
        if ( is_array( $terms ) ) {
            $terms = array_map( 'intval', $terms );
        } else {
            $terms = intval( $terms );
        }
        $tax_query = array(array(
            'taxonomy' => $taxonomy,
            'field'    => 'term_id',
            'terms'    => $terms,
        ));
        $query['tax_query'] = $tax_query;
        return $query;
    }
    return $query;
}

function pgc_sgb_add_single_media_srcset(  $html, $image, $attributes  ) {
    if ( !$html->next_tag( 'IMG' ) || $html->get_attribute( 'srcset' ) !== null ) {
        return;
    }
    $src = $html->get_attribute( 'src' );
    $width = (int) $html->get_attribute( 'width' );
    $height = (int) $html->get_attribute( 'height' );
    $original_url = $image['url'] ?? '';
    $selected_url = $image['imageSizes'][$image['sizeSlug'] ?? '']['url'] ?? $original_url;
    if ( !is_string( $src ) || !preg_match( '#^https?://#i', $src ) || $src !== $selected_url || $width <= 0 || $height <= 0 ) {
        return;
    }
    $urls = array(
        $width => $src,
    );
    foreach ( $image['imageSizes'] as $size ) {
        $size_width = (int) ($size['width'] ?? 0);
        $size_height = (int) ($size['height'] ?? 0);
        if ( $size_width <= 0 || $size_width >= $width || isset( $urls[$size_width] ) || $size_height <= 0 || $size_height > $height || !wp_image_matches_ratio(
            $width,
            $height,
            $size_width,
            $size_height
        ) || !is_string( $size['url'] ?? null ) ) {
            continue;
        }
        $size_url = esc_url_raw( $size['url'], array('http', 'https') );
        if ( $size_url && $size_url !== $original_url && preg_match( '#^https?://#i', $size_url ) && !in_array( $size_url, $urls, true ) ) {
            $urls[$size_width] = $size_url;
        }
    }
    if ( count( $urls ) < 2 ) {
        return;
    }
    ksort( $urls, SORT_NUMERIC );
    $srcset = array();
    foreach ( $urls as $size_width => $size_url ) {
        $srcset[] = str_replace( array(' ', ','), array('%20', '%2C'), $size_url ) . ' ' . $size_width . 'w';
    }
    $display_width = $attributes['displayWidth'] ?? '';
    if ( is_string( $display_width ) && preg_match( '/^([0-9]+(?:\\.[0-9]+)?)px$/D', $display_width, $match ) && (float) $match[1] > 0 ) {
        $slot_width = $match[1];
    } elseif ( $display_width || !empty( $attributes['displayHeight'] ) || !empty( $attributes['aspectRatio'] ) ) {
        $slot_width = null;
    } else {
        $slot_width = $width;
    }
    $html->set_attribute( 'srcset', implode( ', ', $srcset ) );
    if ( $html->get_attribute( 'sizes' ) === null ) {
        $html->set_attribute( 'sizes', ( $slot_width ? '(max-width: ' . $slot_width . 'px) 100vw, ' . $slot_width . 'px' : '100vw' ) );
    }
}

function pgc_sgb_render_single_media(  $attributes, $content  ) {
    $media = $attributes['media'] ?? array();
    $type = $media['type'] ?? '';
    $provider = $media['embedProvider'] ?? '';
    $embed_provider = '';
    $embed_ids = array(
        'youtube'    => '/^[A-Za-z0-9_-]{11}$/D',
        'vimeo'      => '/^[0-9]+$/D',
        'videopress' => '/^[A-Za-z0-9_-]{6,12}$/D',
        'tiktok'     => '/^[0-9]{15,24}$/D',
    );
    if ( $type === 'image' && is_string( $provider ) && isset( $embed_ids[$provider] ) ) {
        $id = $media[$provider . 'Id'] ?? null;
        if ( is_string( $id ) && preg_match( $embed_ids[$provider], $id ) ) {
            $embed_provider = $provider;
        }
    }
    if ( empty( $media['url'] ) && $embed_provider === '' || !in_array( $type, array('image', 'video', 'audio'), true ) ) {
        return $content;
    }
    $html = new WP_HTML_Tag_Processor($content);
    if ( !$html->next_tag( array(
        'class_name' => 'wp-block-pgcsimplygalleryblock-media',
    ) ) ) {
        return $content;
    }
    wp_enqueue_script( PGC_SGB_SLUG . '-media-skin' );
    wp_enqueue_style( PGC_SGB_SLUG . '-media-skin' );
    $html->set_attribute( 'data-pgc-sgb-media-viewport', '' );
    if ( $embed_provider !== '' ) {
        $playback = $attributes[$embed_provider . 'Playback'] ?? array();
        $prefix = 'data-pgc-sgb-' . $embed_provider . '-';
        if ( !empty( $playback['loop'] ) ) {
            $html->set_attribute( $prefix . 'loop', '1' );
        }
        if ( ($playback['controls'] ?? true) === false ) {
            $html->set_attribute( $prefix . 'controls', '0' );
        }
        if ( $embed_provider !== 'tiktok' && !empty( $playback['hoverPreview'] ) ) {
            $html->set_attribute( $prefix . 'hover', '1' );
        }
    }
    $lightbox = $attributes['lightbox'] ?? array();
    if ( !empty( $lightbox['enabled'] ) && !empty( $media['cardLayout'] ) && ($embed_provider !== '' || empty( $media['embedProvider'] ) && in_array( $type, array('image', 'video'), true )) ) {
        $image_is_linked = false;
        if ( $embed_provider === '' && $type === 'image' && ($media['linkDisplay'] ?? '') === 'image' && $html->set_bookmark( 'media_viewport' ) ) {
            $image_is_linked = $html->next_tag( array(
                'tag_name'   => 'A',
                'class_name' => 'pgc-sgb-media-card__image-link',
            ) );
            $html->seek( 'media_viewport' );
        }
        if ( !$image_is_linked ) {
            $html->set_attribute( 'data-pgc-sgb-lightbox-open', __( 'Enlarge media card', 'simply-gallery-block' ) );
            $html->set_attribute( 'data-pgc-sgb-lightbox-close', __( 'Close enlarged media card', 'simply-gallery-block' ) );
            foreach ( array(
                'backdrop'      => 'backdrop',
                'controlsColor' => 'controls-color',
            ) as $key => $suffix ) {
                if ( isset( $lightbox[$key] ) && is_string( $lightbox[$key] ) ) {
                    $html->set_attribute( 'data-pgc-sgb-lightbox-' . $suffix, $lightbox[$key] );
                }
            }
        }
    }
    $image = array();
    if ( $type === 'image' ) {
        $image = $media;
    } elseif ( $type === 'audio' ) {
        $image = $media['poster'] ?? array();
    }
    if ( !empty( $image['imageSizes'] ) && is_array( $image['imageSizes'] ) && $html->set_bookmark( 'media_viewport' ) ) {
        pgc_sgb_add_single_media_srcset( $html, $image, $attributes );
        $html->seek( 'media_viewport' );
    }
    if ( $type !== 'image' && wp_script_is( PGC_SGB_SLUG . '-media-skin', 'registered' ) && $html->next_tag( array(
        'tag_name' => strtoupper( $type ),
    ) ) ) {
        if ( $type === 'video' && !empty( $attributes['videoPlayback']['hoverPreview'] ) ) {
            $html->set_attribute( 'data-pgc-sgb-hover-preview', '1' );
            $html->set_attribute( 'preload', 'none' );
        }
        if ( !empty( $attributes[$type . 'Playback']['controls'] ) ) {
            $html->set_attribute( 'data-pgc-sgb-show-controls', '1' );
        }
        $html->set_attribute( 'data-pgc-sgb-play-label', ( $type === 'audio' ? __( 'Play audio', 'simply-gallery-block' ) : __( 'Play video', 'simply-gallery-block' ) ) );
        $html->set_attribute( 'data-pgc-sgb-pause-label', ( $type === 'audio' ? __( 'Pause audio', 'simply-gallery-block' ) : __( 'Pause video', 'simply-gallery-block' ) ) );
    }
    return $html->get_updated_html();
}

function pgc_sgb_block_assets() {
    global $pgc_sgb_skins_list, $pgc_sgb_skins_presets;
    /** Searcher */
    wp_register_script(
        PGC_SGB_SLUG . '-script',
        PGC_SGB_URL . 'blocks/pgc_sgb.min.js',
        array(),
        PGC_SGB_VERSION,
        true
    );
    if ( is_admin() ) {
        register_post_meta( 'attachment', 'pgc_sgb_link', array(
            'show_in_rest'      => true,
            'type'              => 'string',
            'single'            => true,
            'sanitize_callback' => 'pgc_sgb_sanitize_attachment_link_meta',
            'auth_callback'     => function () {
                return current_user_can( 'edit_posts' );
            },
        ) );
        register_post_meta( 'attachment', 'pgc_sgb_tag', array(
            'show_in_rest'      => true,
            'type'              => 'string',
            'single'            => false,
            'sanitize_callback' => 'sanitize_text_field',
            'auth_callback'     => function () {
                return current_user_can( 'edit_posts' );
            },
        ) );
    }
    /** Blocks Styles */
    wp_register_style(
        PGC_SGB_SLUG . '-editor',
        PGC_SGB_URL . 'dist/blocks.build.style.css',
        array('code-editor'),
        PGC_SGB_VERSION
    );
    $media_skin = PGC_SGB_SLUG . '-media-skin';
    $has_media_skin = is_readable( PGC_SGB_PATH . '/blocks/skins/pgc_sgb_media.js' ) && is_readable( PGC_SGB_PATH . '/blocks/skins/pgc_sgb_media.style.css' );
    if ( $has_media_skin ) {
        wp_register_script(
            $media_skin,
            PGC_SGB_URL . 'blocks/skins/pgc_sgb_media.js',
            array(),
            PGC_SGB_VERSION,
            true
        );
        wp_register_style(
            $media_skin,
            PGC_SGB_URL . 'blocks/skins/pgc_sgb_media.style.css',
            array(),
            PGC_SGB_VERSION
        );
    }
    /** Main Blocks Script */
    $editor_dependencies = array(
        'wp-blocks',
        'wp-i18n',
        'wp-element',
        'wp-block-editor',
        'wp-api-fetch',
        'wplink',
        'wp-data',
        'media',
        'media-grid',
        'backbone',
        'code-editor',
        'csslint',
        PGC_SGB_SLUG . '-script'
    );
    if ( $has_media_skin ) {
        $editor_dependencies[] = $media_skin;
    }
    wp_register_script(
        PGC_SGB_SLUG . '-js',
        PGC_SGB_URL . 'dist/blocks.build.js',
        $editor_dependencies,
        PGC_SGB_VERSION,
        false
    );
    if ( is_admin() ) {
        wp_localize_script( PGC_SGB_SLUG . '-script', 'PGC_SGB_MEDIA_FOLDERS', array(
            'restBase'        => '/pgc-sgb/v1/media-folders',
            'nonce'           => wp_create_nonce( 'wp_rest' ),
            'currentFolderId' => -1,
            'folderSearch'    => (string) get_user_meta( get_current_user_id(), 'pgc_sgb_media_assistant_folder_search', true ),
            'isCollapsed'     => false,
            'showMediaModal'  => false,
            'mode'            => 'select',
            'uploadUrl'       => admin_url( 'upload.php' ),
            'mediaUploadUrl'  => esc_url_raw( rest_url( 'wp/v2/media' ) ),
            'assistantUrl'    => admin_url( 'upload.php?page=pgc-sgb-media-assistant' ),
            'assistant'       => array(
                'perPage'                => ( function_exists( 'pgc_sgb_media_folders_get_assistant_per_page' ) ? pgc_sgb_media_folders_get_assistant_per_page() : 20 ),
                'sortBy'                 => ( function_exists( 'pgc_sgb_media_folders_get_assistant_sort_by' ) ? pgc_sgb_media_folders_get_assistant_sort_by() : 'date' ),
                'order'                  => ( function_exists( 'pgc_sgb_media_folders_get_assistant_order' ) ? pgc_sgb_media_folders_get_assistant_order() : 'DESC' ),
                'folderSortBy'           => ( function_exists( 'pgc_sgb_media_folders_get_folder_sort_by' ) ? pgc_sgb_media_folders_get_folder_sort_by() : 'date' ),
                'folderOrder'            => ( function_exists( 'pgc_sgb_media_folders_get_folder_order' ) ? pgc_sgb_media_folders_get_folder_order() : 'ASC' ),
                'rememberSelectedFolder' => false,
                'pickerMode'             => ( function_exists( 'pgc_sgb_media_folders_get_assistant_picker_mode' ) ? pgc_sgb_media_folders_get_assistant_picker_mode() : 'select' ),
            ),
        ) );
    }
    wp_enqueue_script( PGC_SGB_SLUG . '-editor' );
    /** Main Blocks Translatrion */
    if ( function_exists( 'wp_set_script_translations' ) ) {
        wp_set_script_translations( PGC_SGB_SLUG . '-js', 'simply-gallery-block', PGC_SGB_URL . 'languages' );
    }
    /** Main Blocks */
    /** Masonry */
    wp_register_style(
        PGC_SGB_SLUG . '-masonry',
        PGC_SGB_URL . 'blocks/skins/pgc_sgb_masonry.style.css',
        array(PGC_SGB_SLUG . '-editor'),
        PGC_SGB_VERSION
    );
    register_block_type( 'pgcsimplygalleryblock/masonry', array(
        'api_version'     => 3,
        'title'           => 'SimpLy Masonry',
        'style'           => PGC_SGB_SLUG . '-frontend',
        'editor_script'   => PGC_SGB_SLUG . '-js',
        'editor_style'    => PGC_SGB_SLUG . '-masonry',
        'render_callback' => 'pgc_sgb_render_callback',
    ) );
    /** Justified */
    wp_register_style(
        PGC_SGB_SLUG . '-justified',
        PGC_SGB_URL . 'blocks/skins/pgc_sgb_justified.style.css',
        array(PGC_SGB_SLUG . '-editor'),
        PGC_SGB_VERSION
    );
    register_block_type( 'pgcsimplygalleryblock/justified', array(
        'api_version'     => 3,
        'title'           => 'SimpLy Justified',
        'style'           => PGC_SGB_SLUG . '-frontend',
        'editor_script'   => PGC_SGB_SLUG . '-js',
        'editor_style'    => PGC_SGB_SLUG . '-justified',
        'render_callback' => 'pgc_sgb_render_callback',
    ) );
    /** Grid */
    wp_register_style(
        PGC_SGB_SLUG . '-grid',
        PGC_SGB_URL . 'blocks/skins/pgc_sgb_grid.style.css',
        array(PGC_SGB_SLUG . '-editor'),
        PGC_SGB_VERSION
    );
    register_block_type( 'pgcsimplygalleryblock/grid', array(
        'api_version'     => 3,
        'title'           => 'SimpLy Grid',
        'style'           => PGC_SGB_SLUG . '-frontend',
        'editor_script'   => PGC_SGB_SLUG . '-js',
        'editor_style'    => PGC_SGB_SLUG . '-grid',
        'render_callback' => 'pgc_sgb_render_callback',
    ) );
    /** Slider */
    wp_register_style(
        PGC_SGB_SLUG . '-slider',
        PGC_SGB_URL . 'blocks/skins/pgc_sgb_slider.style.css',
        array(PGC_SGB_SLUG . '-editor'),
        PGC_SGB_VERSION
    );
    register_block_type( 'pgcsimplygalleryblock/slider', array(
        'api_version'     => 3,
        'title'           => 'SimpLy Slider',
        'style'           => PGC_SGB_SLUG . '-frontend',
        'editor_script'   => PGC_SGB_SLUG . '-js',
        'editor_style'    => PGC_SGB_SLUG . '-slider',
        'render_callback' => 'pgc_sgb_render_callback',
    ) );
    /** Viewer */
    wp_register_style(
        PGC_SGB_SLUG . '-viewer',
        PGC_SGB_URL . 'blocks/skins/pgc_sgb_viewer.style.css',
        array(PGC_SGB_SLUG . '-editor'),
        PGC_SGB_VERSION
    );
    register_block_type( 'pgcsimplygalleryblock/viewer', array(
        'api_version'     => 3,
        'title'           => 'SimpLy Viewer',
        'style'           => PGC_SGB_SLUG . '-frontend',
        'editor_script'   => PGC_SGB_SLUG . '-js',
        'editor_style'    => PGC_SGB_SLUG . '-viewer',
        'render_callback' => 'pgc_sgb_render_callback',
    ) );
    $media_style_selector = implode( ', ', array('.wp-block-pgcsimplygalleryblock-media .pgc-sgb-media-card', 'figure.wp-block-pgcsimplygalleryblock-media > img', '.wp-block-pgcsimplygalleryblock-media .pgc-sgb-media-legacy-preview img') );
    register_block_type( 'pgcsimplygalleryblock/media', array(
        'api_version'     => 3,
        'title'           => __( 'SimpLy Media', 'simply-gallery-block' ),
        'attributes'      => array(
            'media'              => array(
                'type' => 'object',
            ),
            'videoPlayback'      => array(
                'type' => 'object',
            ),
            'audioPlayback'      => array(
                'type' => 'object',
            ),
            'youtubePlayback'    => array(
                'type' => 'object',
            ),
            'vimeoPlayback'      => array(
                'type' => 'object',
            ),
            'videopressPlayback' => array(
                'type' => 'object',
            ),
            'tiktokPlayback'     => array(
                'type' => 'object',
            ),
            'lightbox'           => array(
                'type' => 'object',
            ),
        ),
        'supports'        => array(
            '__experimentalBorder' => array(
                'color'                           => true,
                'radius'                          => true,
                'width'                           => true,
                '__experimentalSkipSerialization' => true,
            ),
            'shadow'               => array(
                '__experimentalSkipSerialization' => true,
            ),
        ),
        'selectors'       => array(
            'border' => $media_style_selector,
            'shadow' => $media_style_selector,
        ),
        'editor_script'   => PGC_SGB_SLUG . '-js',
        'editor_style'    => ( $has_media_skin ? $media_skin : null ),
        'render_callback' => 'pgc_sgb_render_single_media',
    ) );
}

function pgc_sgb_get_playlist_render_skin_item(  $skin_slug, $skin_url  ) {
    if ( !is_string( $skin_slug ) || strpos( $skin_slug, 'pgc_sgb_' ) !== 0 ) {
        return null;
    }
    $skin_key = substr( $skin_slug, 8 );
    if ( $skin_key === '' ) {
        return null;
    }
    $block_name = 'pgcsimplygalleryblock/' . $skin_key;
    $block_registry = WP_Block_Type_Registry::get_instance();
    $block_type = $block_registry->get_registered( $block_name );
    if ( !$block_type ) {
        return null;
    }
    if ( !isset( $block_type->render_callback ) || $block_type->render_callback !== 'pgc_sgb_render_callback' ) {
        return null;
    }
    return array(
        'skinSlug'  => $skin_slug,
        'skinKey'   => $skin_key,
        'blockName' => $block_name,
        'title'     => ( isset( $block_type->title ) ? (string) $block_type->title : $skin_key ),
        'skinUrl'   => esc_url_raw( (string) $skin_url ),
        'tier'      => ( strpos( (string) $skin_url, '/premium-skins/' ) !== false ? 'premium' : 'free' ),
    );
}

function pgc_sgb_get_playlist_render_skins() {
    global $pgc_sgb_skins_list;
    if ( !is_array( $pgc_sgb_skins_list ) || empty( $pgc_sgb_skins_list ) ) {
        return array();
    }
    $skins = array();
    $excluded_skin_slugs = ( defined( 'PGC_SGB_YT_FEED_RENDER_SKIN_EXCLUDE' ) && is_array( PGC_SGB_YT_FEED_RENDER_SKIN_EXCLUDE ) ? PGC_SGB_YT_FEED_RENDER_SKIN_EXCLUDE : array() );
    foreach ( $pgc_sgb_skins_list as $skin_slug => $skin_url ) {
        if ( in_array( (string) $skin_slug, $excluded_skin_slugs, true ) ) {
            continue;
        }
        $skin_item = pgc_sgb_get_playlist_render_skin_item( (string) $skin_slug, $skin_url );
        if ( $skin_item ) {
            $skins[] = $skin_item;
        }
    }
    return $skins;
}

function pgc_sgb_admin_localize_assets() {
    if ( !is_admin() ) {
        return;
    }
    global $pgc_sgb_skins_list, $pgc_sgb_skins_presets;
    $globalJS = array(
        'ajaxurl'            => admin_url( 'admin-ajax.php' ),
        'adminurl'           => get_admin_url(),
        'canManageOptions'   => ( current_user_can( 'manage_options' ) ? '1' : '0' ),
        'canUploadFiles'     => ( current_user_can( 'upload_files' ) ? '1' : '0' ),
        'nonce'              => wp_create_nonce( 'pgc-sgb-nonce' ),
        'assets'             => PGC_SGB_URL . 'assets/',
        'postType'           => PGC_SGB_POST_TYPE,
        'taxonomy'           => PGC_SGB_TAXONOMY,
        'skinsFolder'        => PGC_SGB_URL . 'blocks/skins/',
        'searcher'           => PGC_SGB_URL . 'blocks/pgc_sgb.min.js' . '?ver=' . PGC_SGB_VERSION,
        'skinsList'          => $pgc_sgb_skins_list,
        'wpApiRoot'          => esc_url_raw( rest_url() ),
        'skinsSettings'      => $pgc_sgb_skins_presets,
        'assistantUrl'       => admin_url( 'upload.php?page=pgc-sgb-media-assistant' ),
        'hasMediaContentTab' => ( version_compare( get_bloginfo( 'version' ), '7.0', '>=' ) ? '1' : '0' ),
        'mediaPickerMode'    => ( function_exists( 'pgc_sgb_media_folders_get_assistant_picker_mode' ) ? pgc_sgb_media_folders_get_assistant_picker_mode() : 'select' ),
        'admin'              => true,
    );
    wp_localize_script( PGC_SGB_SLUG . '-script', 'PGC_SGB_ADMIN', $globalJS );
    wp_localize_script( PGC_SGB_SLUG . '-script', 'PGC_SGB', $globalJS );
}

add_action( 'init', 'pgc_sgb_block_assets' );
add_action(
    'customize_preview_init',
    'pgc_sgb_action_customize_preview_init',
    10,
    1
);
add_action( 'admin_enqueue_scripts', 'pgc_sgb_admin_localize_assets', 3000 );