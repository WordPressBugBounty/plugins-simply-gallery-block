<?php

/**
 * Plugin Name: SimpLy Gallery Block & Lightbox
 * Plugin URI: https://simplygallery.co/
 * Description: Simply Gallery is a mixed media gallery plugin that lets you combine images, video, and audio in a single gallery. Supports HTML5 video, YouTube, Vimeo, and VideoPress, and adds a customizable lightbox to native WordPress galleries.
 * Author: GalleryCreator
 * Author URI: https://blockslib.com/
 * Version: 3.5.4
 * Text Domain: simply-gallery-block
 * Domain Path: /languages
 * License: GPL2+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.txt
 *
 * @package SimpLy Gallery Block
 */
/**
 * Exit if accessed directly.
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( function_exists( 'pgc_sgb_fs' ) ) {
    pgc_sgb_fs()->set_basename( false, __FILE__ );
} else {
    define( 'PGC_SGB_VERSION', '3.5.4' );
    define( 'PGC_SGB_SLUG', 'simply-gallery-block' );
    define( 'PGC_SGB_BLOCK_PREF', 'wp-block-pgcsimplygalleryblock-' );
    define( 'PGC_SGB_PLUGIN_SLUG', 'pgc-simply-gallery-plugin' );
    define( 'PGC_SGB_POST_TYPE', 'pgc_simply_gallery' );
    define( 'PGC_SGB_TAXONOMY', 'pgc_simply_category' );
    define( 'PGC_SGB_TAGS', 'pgc_simply_tags' );
    define( 'PGC_SGB_PRESET', 'pgc_simply_preset' );
    define( 'PGC_SGB_FILE', __FILE__ );
    define( 'PGC_SGB_PATH', __DIR__ );
    define( 'PGC_SGB_DIRNAME', basename( PGC_SGB_PATH ) );
    $pgc_sgb_skins_list = array();
    $pgc_sgb_skins_presets = array();
    $pgc_sgb_global_lightbox_use = false;
    $pgc_sgb_wc_to_sgb = null;
    if ( !function_exists( 'pgc_sgb_fs' ) ) {
        // Create a helper function for easy SDK access.
        function pgc_sgb_fs() {
            global $pgc_sgb_fs;
            if ( !isset( $pgc_sgb_fs ) ) {
                // Include Freemius SDK.
                require_once dirname( __FILE__ ) . '/freemius/start.php';
                $pgc_sgb_fs = fs_dynamic_init( array(
                    'id'               => '7208',
                    'slug'             => 'simply-gallery-block',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_0e7076e3ce718684690406736d9be',
                    'is_premium'       => false,
                    'premium_suffix'   => 'Pro',
                    'has_addons'       => false,
                    'has_paid_plans'   => true,
                    'trial'            => array(
                        'days'               => 7,
                        'is_require_payment' => true,
                    ),
                    'menu'             => array(
                        'slug'       => 'edit.php?post_type=pgc_simply_gallery',
                        'first-path' => 'edit.php?post_type=pgc_simply_gallery&page=pgc-simply-welcome',
                    ),
                    'is_live'          => true,
                    'is_org_compliant' => true,
                ) );
            }
            return $pgc_sgb_fs;
        }

        // Init Freemius.
        pgc_sgb_fs();
        // Signal that SDK was initiated.
        do_action( 'pgc_sgb_fs_loaded' );
    }
    function pgc_sgb_fs_uninstall_cleanup() {
        $result = pgc_sgb_archives_uninstall();
        if ( is_wp_error( $result ) ) {
            wp_die( esc_html__( 'The plugin could not finish removing its ZIP archives. Activate it again and use ZIP Downloads → Delete all archives in the plugin settings. Wait for active downloads to finish and resolve any storage errors, then deactivate and delete the plugin again. Original media files have not been deleted.', 'simply-gallery-block' ), '', array(
                'response'  => 409,
                'back_link' => true,
            ) );
        }
        delete_option( "pgc_sgb_global_lightbox_use" );
        delete_site_option( 'pgc_sgb_global_lightbox_use' );
    }

    pgc_sgb_fs()->add_action( 'after_uninstall', 'pgc_sgb_fs_uninstall_cleanup' );
    function pgc_sgb_load_textdomain() {
        define( 'PGC_SGB_URL', plugin_dir_url( __FILE__ ) );
        load_plugin_textdomain( 'simply-gallery-block', false, basename( PGC_SGB_URL ) . '/languages' );
    }

    add_action( 'plugins_loaded', 'pgc_sgb_load_textdomain' );
    function pgc_sgb_create_preset(  $preset_slug, $preset_data = ''  ) {
        $preset_title = str_replace( 'pgc_sgb_', '', $preset_slug );
        $post_id = wp_insert_post( array(
            'post_type'   => PGC_SGB_PRESET,
            'post_status' => 'publish',
            'post_title'  => ucfirst( $preset_title ) . ' Preset',
        ) );
        if ( $post_id && !is_wp_error( $post_id ) ) {
            update_post_meta( $post_id, '_pgc_preset_slug', $preset_slug );
            update_post_meta( $post_id, '_pgc_preset_data', $preset_data );
        }
        return $post_id;
    }

    function pgc_sgb_migrate_presets() {
        $skins_folders = glob( realpath( dirname( __FILE__ ) ) . '/blocks/skins/*.js' );
        $presets_to_migrate = array(
            'lightbox' => 'pgc_sgb_lightbox',
        );
        foreach ( $skins_folders as $file ) {
            $fileName = substr( $file, strrpos( $file, "/" ) + 1 );
            $skinSlug = substr( $fileName, 0, -3 );
            $preset_title = str_replace( 'pgc_sgb_', '', $skinSlug );
            $presets_to_migrate[$preset_title] = $skinSlug;
        }
        foreach ( $presets_to_migrate as $preset_slug => $option_key ) {
            $preset_data = get_option( $option_key );
            if ( !$preset_data ) {
                continue;
            }
            pgc_sgb_create_preset( $option_key, $preset_data );
        }
    }

    function pgc_sgb_get_preset_by_slug(  $slug, $get_preset_id = false  ) {
        $posts = get_posts( [
            'post_type'   => PGC_SGB_PRESET,
            'meta_key'    => '_pgc_preset_slug',
            'meta_value'  => $slug,
            'numberposts' => 1,
            'fields'      => 'ids',
        ] );
        if ( empty( $posts ) ) {
            return null;
        }
        $preset_id = $posts[0];
        if ( $get_preset_id ) {
            return $preset_id;
        }
        $data = get_post_meta( $preset_id, '_pgc_preset_data', true );
        return $data;
    }

    function pgc_sgb_update_preset(  $slug, $preset_data  ) {
        $preset_id = pgc_sgb_get_preset_by_slug( $slug, true );
        if ( !$preset_id ) {
            $preset_id = pgc_sgb_create_preset( $slug, $preset_data );
            if ( $preset_id && !is_wp_error( $preset_id ) ) {
                return true;
            }
            return false;
        }
        return update_post_meta( $preset_id, '_pgc_preset_data', $preset_data );
    }

    function pgc_sgb_getGlobalPresets() {
        global $pgc_sgb_skins_list, $pgc_sgb_skins_presets;
        $skins_folders = glob( realpath( dirname( __FILE__ ) ) . '/blocks/skins/*.js' );
        foreach ( $skins_folders as $file ) {
            $fileName = substr( $file, strrpos( $file, "/" ) + 1 );
            $skinSlug = substr( $fileName, 0, -3 );
            $pgc_sgb_skins_list[$skinSlug] = PGC_SGB_URL . 'blocks/skins/' . $fileName . '?ver=' . PGC_SGB_VERSION;
            $pgc_sgb_skins_presets[$skinSlug] = pgc_sgb_get_preset_by_slug( $skinSlug );
        }
    }

    add_action( 'init', 'pgc_sgb_getGlobalPresets', 1 );
    function pgc_sgb_prepare_attachment_post_for_sgb(  $attachment  ) {
        if ( !$attachment ) {
            return;
        }
        if ( 'attachment' !== $attachment->post_type ) {
            return;
        }
        $meta = wp_get_attachment_metadata( $attachment->ID );
        if ( false !== strpos( $attachment->post_mime_type, '/' ) ) {
            list( $type, $subtype ) = explode( '/', $attachment->post_mime_type );
        } else {
            list( $type, $subtype ) = array($attachment->post_mime_type, '');
        }
        $attachment_url = wp_get_attachment_url( $attachment->ID );
        $base_url = str_replace( wp_basename( $attachment_url ), '', $attachment_url );
        $response = array(
            'id'          => $attachment->ID,
            'title'       => $attachment->post_title,
            'filename'    => wp_basename( get_attached_file( $attachment->ID ) ),
            'url'         => $attachment_url,
            'link'        => get_attachment_link( $attachment->ID ),
            'alt'         => get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true ),
            'description' => $attachment->post_content,
            'caption'     => $attachment->post_excerpt,
            'date'        => strtotime( $attachment->post_date_gmt ) * 1000,
            'mime'        => $attachment->post_mime_type,
            'type'        => $type,
            'subtype'     => $subtype,
            'meta'        => false,
        );
        if ( $meta && ('image' === $type || !empty( $meta['image_meta'] )) ) {
            $response['imageMeta'] = $meta['image_meta'];
        }
        if ( $meta && ('image' === $type || !empty( $meta['sizes'] )) ) {
            $sizes = array();
            $possible_sizes = apply_filters( 'image_size_names_choose', array(
                'thumbnail' => __( 'Thumbnail', 'simply-gallery-block' ),
                'medium'    => __( 'Medium', 'simply-gallery-block' ),
                'large'     => __( 'Large', 'simply-gallery-block' ),
                'full'      => __( 'Full Size', 'simply-gallery-block' ),
            ) );
            unset($possible_sizes['full']);
            foreach ( $possible_sizes as $size => $label ) {
                $downsize = apply_filters(
                    'image_downsize',
                    false,
                    $attachment->ID,
                    $size
                );
                if ( $downsize ) {
                    if ( empty( $downsize[3] ) ) {
                        continue;
                    }
                    $sizes[$size] = array(
                        'height'      => $downsize[2],
                        'width'       => $downsize[1],
                        'url'         => $downsize[0],
                        'orientation' => ( $downsize[2] > $downsize[1] ? 'portrait' : 'landscape' ),
                    );
                } elseif ( isset( $meta['sizes'][$size] ) ) {
                    $size_meta = $meta['sizes'][$size];
                    $height = ( isset( $size_meta['height'] ) ? $size_meta['height'] : 300 );
                    $width = ( isset( $size_meta['width'] ) ? $size_meta['width'] : 300 );
                    $sizes[$size] = array(
                        'height'      => $height,
                        'width'       => $width,
                        'url'         => $base_url . $size_meta['file'],
                        'orientation' => ( $height > $width ? 'portrait' : 'landscape' ),
                    );
                }
            }
            if ( 'image' === $type ) {
                if ( !empty( $meta['original_image'] ) ) {
                    $response['originalImageURL'] = wp_get_original_image_url( $attachment->ID );
                    $response['originalImageName'] = wp_basename( wp_get_original_image_path( $attachment->ID ) );
                }
                $sizes['full'] = array(
                    'url' => $attachment_url,
                );
                if ( isset( $meta['height'], $meta['width'] ) ) {
                    $sizes['full']['height'] = $meta['height'];
                    $sizes['full']['width'] = $meta['width'];
                    $sizes['full']['orientation'] = ( $meta['height'] > $meta['width'] ? 'portrait' : 'landscape' );
                }
                $response = array_merge( $response, $sizes['full'] );
            } elseif ( $meta['sizes']['full']['file'] ) {
                $sizes['full'] = array(
                    'url'         => $base_url . $meta['sizes']['full']['file'],
                    'height'      => $meta['sizes']['full']['height'],
                    'width'       => $meta['sizes']['full']['width'],
                    'orientation' => ( $meta['sizes']['full']['height'] > $meta['sizes']['full']['width'] ? 'portrait' : 'landscape' ),
                );
            }
            $response = array_merge( $response, array(
                'sizes' => $sizes,
            ) );
        }
        if ( $meta && 'video' === $type ) {
            if ( isset( $meta['width'] ) ) {
                $response['width'] = (int) $meta['width'];
            }
            if ( isset( $meta['height'] ) ) {
                $response['height'] = (int) $meta['height'];
            }
        }
        if ( $meta && ('audio' === $type || 'video' === $type) ) {
            if ( isset( $meta['length_formatted'] ) ) {
                $response['fileLength'] = $meta['length_formatted'];
                $response['fileLengthHumanReadable'] = human_readable_duration( $meta['length_formatted'] );
            }
            $response['meta'] = array();
            foreach ( wp_get_attachment_id3_keys( $attachment, 'js' ) as $key => $label ) {
                $response['meta'][$key] = false;
                if ( !empty( $meta[$key] ) ) {
                    $response['meta'][$key] = $meta[$key];
                }
            }
            $id = get_post_thumbnail_id( $attachment->ID );
            if ( !empty( $id ) ) {
                list( $src, $width, $height ) = wp_get_attachment_image_src( $id, 'full' );
                $response['image'] = compact( 'src', 'width', 'height' );
                list( $src, $width, $height ) = wp_get_attachment_image_src( $id, 'thumbnail' );
                $response['thumb'] = compact( 'src', 'width', 'height' );
            } else {
                $src = wp_mime_type_icon( $attachment->ID );
                $width = 48;
                $height = 64;
                $response['image'] = compact( 'src', 'width', 'height' );
                $response['thumb'] = compact( 'src', 'width', 'height' );
            }
        }
        return $response;
    }

    function pgc_sgb_woocommerce_helper() {
        global $pgc_sgb_wc_to_sgb;
    }

    add_action( 'init', 'pgc_sgb_woocommerce_helper' );
    /** Frontend Script and Style */
    function pgc_sgb_menager_script() {
        global $pgc_sgb_skins_list, $pgc_sgb_skins_presets;
        /**  Block style CSS. */
        wp_register_style(
            PGC_SGB_SLUG . '-frontend',
            PGC_SGB_URL . 'blocks/pgc_sgb.min.style.css',
            array(),
            PGC_SGB_VERSION
        );
        /** Parser */
        wp_register_script(
            PGC_SGB_SLUG . '-script',
            PGC_SGB_URL . 'blocks/pgc_sgb.min.js',
            array(),
            PGC_SGB_VERSION,
            true
        );
        if ( is_array( $pgc_sgb_skins_list ) ) {
            foreach ( $pgc_sgb_skins_list as $skin_key => $skin_url ) {
                $pgc_sgb_skins_list[$skin_key] = esc_url_raw( (string) $skin_url );
            }
        }
        $globalJS = array(
            'assets'        => PGC_SGB_URL . 'assets/',
            'skinsFolder'   => PGC_SGB_URL . 'blocks/skins/',
            'skinsList'     => $pgc_sgb_skins_list,
            'wpApiRoot'     => esc_url_raw( rest_url() ),
            'postType'      => PGC_SGB_POST_TYPE,
            'skinsSettings' => $pgc_sgb_skins_presets,
        );
        wp_localize_script( PGC_SGB_SLUG . '-script', 'PGC_SGB', $globalJS );
    }

    add_action( 'wp_enqueue_scripts', 'pgc_sgb_menager_script' );
    function pgc_sgb_tags_migrate() {
        /** Tags to Terms 3.3.1 */
        $old_tags = get_option( 'pgc_sgb_tags_list' );
        if ( !empty( $old_tags ) ) {
            $tagsList = array_filter( array_map( 'trim', explode( ',', $old_tags ) ) );
            foreach ( $tagsList as $tag ) {
                $tag = sanitize_text_field( $tag );
                if ( $tag === '' ) {
                    continue;
                }
                if ( !term_exists( $tag, PGC_SGB_TAGS ) ) {
                    wp_insert_term( $tag, PGC_SGB_TAGS );
                }
            }
        }
        //delete_option('pgc_sgb_tags_list');
    }

    function pgc_sgb_get_tags_list() {
        $terms = get_terms( array(
            'taxonomy'   => PGC_SGB_TAGS,
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ) );
        if ( empty( $terms ) || is_wp_error( $terms ) ) {
            return '';
        }
        $names = wp_list_pluck( $terms, 'name' );
        return implode( ',', $names );
    }

    function pgc_sgb_can_delete_stored_tags() {
        return current_user_can( 'upload_files' ) && current_user_can( 'edit_others_posts' );
    }

    function pgc_sgb_update_tags_list(  $tagsArr, $delete = NULL  ) {
        if ( !is_null( $delete ) && !pgc_sgb_can_delete_stored_tags() ) {
            return new WP_Error('rest_forbidden', __( 'You do not have permission to remove tags from shared storage.', 'simply-gallery-block' ), array(
                'status' => 403,
            ));
        }
        if ( is_string( $tagsArr ) ) {
            $inputTags = array_filter( array_map( 'trim', explode( ',', $tagsArr ) ) );
        } elseif ( is_array( $tagsArr ) ) {
            $inputTags = array_filter( array_map( 'trim', $tagsArr ) );
        } else {
            return pgc_sgb_get_tags_list();
        }
        $deleted = array();
        foreach ( $inputTags as $tag ) {
            $tag = sanitize_text_field( $tag );
            if ( $tag === '' ) {
                continue;
            }
            if ( is_null( $delete ) ) {
                if ( !term_exists( $tag, PGC_SGB_TAGS ) ) {
                    wp_insert_term( $tag, PGC_SGB_TAGS );
                }
            } else {
                $term = term_exists( $tag, PGC_SGB_TAGS );
                if ( $term && !is_wp_error( $term ) ) {
                    wp_delete_term( $term['term_id'], PGC_SGB_TAGS );
                    $deleted[] = $tag;
                }
            }
        }
        $res = array();
        if ( !is_null( $delete ) ) {
            $res['delete'] = true;
        }
        $tagsString = pgc_sgb_get_tags_list();
        $res['tagsList'] = $tagsString;
        return $res;
    }

    function pgc_sgb_delete_post_tags_meta(  $postIDs, $tagsArr, $attachment_only = false  ) {
        if ( !is_array( $postIDs ) ) {
            $postIDs = array($postIDs);
        }
        if ( !is_array( $tagsArr ) ) {
            $tagsArr = array($tagsArr);
        }
        $postIDs = array_values( array_filter( array_map( 'absint', $postIDs ) ) );
        $tagsArr = array_values( array_filter( array_map( 'sanitize_text_field', $tagsArr ) ) );
        $deleted = array();
        $skipped = array();
        $errors = array();
        foreach ( $postIDs as $postId ) {
            if ( $attachment_only && get_post_type( $postId ) !== 'attachment' ) {
                $skipped[] = $postId;
                $errors[$postId] = __( 'Media item not found.', 'simply-gallery-block' );
                continue;
            }
            if ( !current_user_can( 'delete_post_meta', $postId ) ) {
                $skipped[] = $postId;
                $errors[$postId] = __( 'You do not have permission to edit this media item.', 'simply-gallery-block' );
                continue;
            }
            foreach ( $tagsArr as $tag ) {
                if ( !isset( $deleted[$postId] ) ) {
                    $deleted[$postId] = array();
                }
                if ( $tag !== '' && delete_post_meta( $postId, 'pgc_sgb_tag', $tag ) ) {
                    $deleted[$postId][] = $tag;
                } elseif ( in_array( $tag, get_post_meta( $postId, 'pgc_sgb_tag' ), true ) ) {
                    $skipped[] = $postId;
                    $errors[$postId] = __( 'Some tags could not be removed.', 'simply-gallery-block' );
                }
            }
        }
        return array(
            'deleted' => $deleted,
            'skipped' => array_values( array_unique( $skipped ) ),
            'errors'  => $errors,
        );
    }

    function pgc_sgb_can_write_direct(  $path  ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        if ( get_filesystem_method( array(), $path, true ) === 'direct' ) {
            $creds = request_filesystem_credentials(
                site_url() . '/wp-admin/',
                '',
                false,
                false,
                array()
            );
            if ( !WP_Filesystem( $creds ) ) {
                return false;
            }
            return true;
        }
        return false;
    }

    function pgc_sgb_run_migrations() {
        $installed_version = get_option( 'pgc_sgb_version' );
        if ( !$installed_version ) {
            pgc_sgb_tags_migrate();
            pgc_sgb_migrate_presets();
            update_option( 'pgc_sgb_version', PGC_SGB_VERSION );
            return;
        }
        if ( $installed_version !== PGC_SGB_VERSION ) {
            if ( version_compare( $installed_version, '3.3.1', '<' ) ) {
                pgc_sgb_tags_migrate();
                pgc_sgb_migrate_presets();
            }
            update_option( 'pgc_sgb_version', PGC_SGB_VERSION );
        }
    }

    function pgc_sgb_init() {
        register_taxonomy( PGC_SGB_TAGS, array('post'), array(
            'label'        => __( 'SimpLy Tags', 'simply-gallery-block' ),
            'public'       => false,
            'show_ui'      => false,
            'hierarchical' => false,
            'capabilities' => array(
                'manage_terms' => 'edit_posts',
                'edit_terms'   => 'edit_posts',
                'delete_terms' => 'edit_posts',
                'assign_terms' => 'edit_posts',
            ),
        ) );
        register_post_type( PGC_SGB_PRESET, array(
            'label'           => 'Simply Gallery Preset',
            'public'          => false,
            'show_ui'         => false,
            'capability_type' => 'post',
            'supports'        => array('title'),
        ) );
        pgc_sgb_run_migrations();
    }

    add_action( 'init', 'pgc_sgb_init' );
    function pgc_sgb_action_wizard() {
        global $post, $pgc_sgb_wc_to_sgb, $pgc_sgb_skins_list;
        check_ajax_referer( 'pgc-sgb-nonce', 'nonce' );
        $json = array();
        $out = array();
        $out['message'] = array();
        $data = array();
        if ( isset( $_POST['props'] ) && is_string( $_POST['props'] ) ) {
            // Decode the request before sanitizing the fields of the link metadata JSON.
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitize values after decoding the JSON so valid URL escape sequences are preserved.
            $globaldata = wp_unslash( $_POST['props'] );
            $json = json_decode( $globaldata, true );
            if ( ($json['type'] ?? '') !== 'update_post_meta' || ($json['key'] ?? '') !== 'pgc_sgb_link' ) {
                $json = json_decode( sanitize_text_field( $globaldata ), true );
            }
        }
        switch ( $json['type'] ?? '' ) {
            case 'create_post_thumbnail':
                $post_id = ( isset( $json['postId'] ) ? absint( $json['postId'] ) : 0 );
                $has_poster_scope = array_key_exists( 'posterScope', $json );
                $poster_scope = $json['posterScope'] ?? 'library';
                if ( !$post_id || !in_array( $poster_scope, array('block', 'library'), true ) || $has_poster_scope && (get_post_type( $post_id ) !== 'attachment' || !wp_attachment_is( 'video', $post_id ) || !current_user_can( 'read_post', $post_id )) ) {
                    break;
                }
                $can_save_poster = current_user_can( 'upload_files' ) && ($poster_scope === 'block' || current_user_can( 'add_post_meta', $post_id ) && current_user_can( 'edit_post', $post_id ));
                if ( $can_save_poster ) {
                    $videoName_raw = ( $has_poster_scope ? get_post_field( 'post_name', $post_id ) : (( isset( $json['name'] ) ? wp_unslash( $json['name'] ) : '' )) );
                    // Force a safe, traversal-free filename (no slashes, no dot-dot segments).
                    $poster_base = sanitize_file_name( $videoName_raw . '_poster.jpg' );
                    $poster_base = wp_basename( $poster_base );
                    if ( $poster_base === '' || $poster_base === '.' || $poster_base === '..' ) {
                        $poster_base = 'poster.jpg';
                    }
                    $uploadsDir = wp_upload_dir();
                    $poster_tmp_dir = trailingslashit( $uploadsDir['path'] ) . 'poster_tmp/';
                    wp_mkdir_p( $poster_tmp_dir );
                    // Ensure unique filename in tmp dir.
                    $poster_filename = wp_unique_filename( $poster_tmp_dir, $poster_base );
                    $tmpPosterPath = $poster_tmp_dir . $poster_filename;
                    if ( isset( $_POST['thumb_raw_data'] ) ) {
                        $imgData = wp_unslash( $_POST['thumb_raw_data'] );
                    }
                    if ( isset( $imgData ) ) {
                        // Strictly parse data URI, only allow PNG/JPEG.
                        $imgData = trim( (string) $imgData );
                        if ( !preg_match( '~^data:(image/(png|jpeg));base64,(.*)$~s', $imgData, $m ) ) {
                            $out['message']['poster'] = 'false';
                            $out['message']['error'] = 'Error: Unsupported image format';
                            break;
                        }
                        $raw_b64 = str_replace( ' ', '+', $m[3] );
                        $decoded_png = base64_decode( $raw_b64, true );
                        // Basic size and content validation to avoid abuse.
                        if ( $decoded_png === false ) {
                            $out['message']['poster'] = 'false';
                            $out['message']['error'] = 'Error: Invalid base64 data';
                            break;
                        }
                        $max_bytes = (int) apply_filters( 'pgc_sgb_max_thumbnail_bytes', 5 * 1024 * 1024, $post_id );
                        if ( strlen( $decoded_png ) > $max_bytes ) {
                            $out['message']['poster'] = 'false';
                            $out['message']['error'] = 'Error: Image too large';
                            break;
                        }
                        $img_info = @getimagesizefromstring( $decoded_png );
                        if ( empty( $img_info ) || empty( $img_info['mime'] ) || $img_info['mime'] !== $m[1] || !in_array( $img_info['mime'], array('image/jpeg', 'image/png'), true ) ) {
                            $out['message']['poster'] = 'false';
                            $out['message']['error'] = 'Error: Invalid image';
                            break;
                        }
                        if ( pgc_sgb_can_write_direct( dirname( $tmpPosterPath ) ) ) {
                            global $wp_filesystem;
                            $success = $wp_filesystem->put_contents( $tmpPosterPath, $decoded_png );
                            if ( $success ) {
                                $file = array(
                                    'name'     => $poster_filename,
                                    'type'     => $img_info['mime'],
                                    'tmp_name' => $tmpPosterPath,
                                    'size'     => filesize( $tmpPosterPath ),
                                );
                                $sideload = wp_handle_sideload( $file, array(
                                    'test_form' => false,
                                ) );
                                if ( $wp_filesystem->exists( $tmpPosterPath ) ) {
                                    $wp_filesystem->delete( $tmpPosterPath );
                                }
                                if ( !empty( $sideload['error'] ) ) {
                                    $out['message']['poster'] = 'false';
                                    $out['message']['error'] = $sideload;
                                } else {
                                    $attachment_id = wp_insert_attachment( array(
                                        'guid'           => $sideload['url'],
                                        'post_mime_type' => $sideload['type'],
                                        'post_title'     => preg_replace( '/\\.[^.]+$/', '', basename( $sideload['file'] ) ),
                                        'post_content'   => '',
                                        'post_status'    => 'inherit',
                                    ), $sideload['file'] );
                                    if ( is_wp_error( $attachment_id ) || !$attachment_id ) {
                                        if ( $has_poster_scope ) {
                                            wp_delete_file( $sideload['file'] );
                                        }
                                        $out['message']['poster'] = 'false';
                                        $out['message']['error'] = 'Error: insert attachment';
                                    } else {
                                        require_once ABSPATH . 'wp-admin/includes/image.php';
                                        $meta_data = wp_generate_attachment_metadata( $attachment_id, $sideload['file'] );
                                        wp_update_attachment_metadata( $attachment_id, $meta_data );
                                        $out['message']['metaData'] = $meta_data;
                                        $out['message']['sideload'] = $sideload;
                                        $out['message']['posterId'] = $attachment_id;
                                        if ( !$has_poster_scope ) {
                                            $out['message']['poster'] = set_post_thumbnail( $post_id, $attachment_id );
                                            break;
                                        }
                                        $poster = pgc_sgb_media_folders_normalize_image_src( wp_get_attachment_image_src( $attachment_id, 'full' ) );
                                        if ( !$poster || empty( $meta_data['width'] ) || empty( $meta_data['height'] ) || $poster_scope === 'library' && !wp_get_attachment_image( $attachment_id, 'thumbnail' ) ) {
                                            wp_delete_attachment( $attachment_id, true );
                                            $out['message']['poster'] = false;
                                            break;
                                        }
                                        if ( $poster_scope === 'library' ) {
                                            set_post_thumbnail( $post_id, $attachment_id );
                                            if ( (int) get_post_thumbnail_id( $post_id ) !== $attachment_id ) {
                                                wp_delete_attachment( $attachment_id, true );
                                                $out['message']['poster'] = false;
                                                break;
                                            }
                                        }
                                        $out['message']['poster'] = true;
                                        $out['message']['posterData'] = array(
                                            'id' => $attachment_id,
                                        ) + $poster;
                                    }
                                }
                            } else {
                                $out['message']['poster'] = 'false';
                                $out['message']['error'] = 'Error: temp file';
                            }
                        }
                    } else {
                        $out['message']['poster'] = 'false';
                        $out['message']['error'] = 'Error: Image data';
                    }
                }
                break;
            case 'update_post_thumbnail':
                $post_id = ( isset( $json['postId'] ) ? absint( $json['postId'] ) : 0 );
                $include_poster = !empty( $json['includePoster'] );
                if ( !$post_id || !current_user_can( 'edit_post', $post_id ) || !current_user_can( 'add_post_meta', $post_id ) ) {
                    break;
                }
                if ( $include_poster && (get_post_type( $post_id ) !== 'attachment' || !wp_attachment_is( 'video', $post_id ) && !wp_attachment_is( 'audio', $post_id )) ) {
                    break;
                }
                $thumbnail_id = ( isset( $json['value'] ) ? (int) $json['value'] : 0 );
                if ( $thumbnail_id === 0 && !$include_poster && ($json['key'] ?? '') === 'deleted' ) {
                    $out['message']['deleted'] = delete_post_thumbnail( $post_id );
                    break;
                }
                if ( $thumbnail_id <= 0 || !current_user_can( 'read_post', $thumbnail_id ) || !wp_attachment_is_image( $thumbnail_id ) || !wp_get_attachment_image( $thumbnail_id, 'thumbnail' ) ) {
                    break;
                }
                $poster = ( $include_poster ? pgc_sgb_media_folders_normalize_image_src( wp_get_attachment_image_src( $thumbnail_id, 'full' ) ) : null );
                if ( $include_poster && !$poster ) {
                    break;
                }
                if ( (int) get_post_thumbnail_id( $post_id ) !== $thumbnail_id ) {
                    set_post_thumbnail( $post_id, $thumbnail_id );
                }
                $out['message']['added'] = (int) get_post_thumbnail_id( $post_id ) === $thumbnail_id;
                if ( $include_poster && $out['message']['added'] ) {
                    $out['message']['poster'] = array(
                        'id' => $thumbnail_id,
                    ) + $poster;
                    if ( wp_attachment_is( 'audio', $post_id ) ) {
                        $poster_attachment = wp_prepare_attachment_for_js( $thumbnail_id );
                        $out['message']['poster']['imageSizes'] = $poster_attachment['sizes'] ?? array();
                    }
                }
                break;
            case 'update_post_meta':
                $post_id = ( isset( $json['postId'] ) ? absint( $json['postId'] ) : 0 );
                $key_raw = ( isset( $json['key'] ) ? (string) $json['key'] : '' );
                $value_raw = ( isset( $json['value'] ) ? $json['value'] : '' );
                if ( $post_id && current_user_can( 'edit_post', $post_id ) && current_user_can( 'add_post_meta', $post_id ) ) {
                    // Only allow plugin-owned meta keys.
                    $key = sanitize_key( $key_raw );
                    if ( strpos( $key, 'pgc_sgb_' ) === 0 ) {
                        if ( $key === 'pgc_sgb_link' ) {
                            if ( get_post_type( $post_id ) !== 'attachment' ) {
                                $out['message'][$key] = false;
                                break;
                            }
                            $value = pgc_sgb_sanitize_attachment_link_meta( $value_raw );
                            if ( !is_object( json_decode( $value ) ) ) {
                                $out['message'][$key] = false;
                                break;
                            }
                            $updated = update_post_meta( $post_id, $key, wp_slash( $value ) );
                            $saved = get_post_meta( $post_id, $key, true );
                            $out['message'][$key] = $saved === $value && metadata_exists( 'post', $post_id, $key );
                            if ( $out['message'][$key] ) {
                                if ( !$updated ) {
                                    pgc_sgb_remote_video_sync_provider( null, $post_id, $key );
                                }
                                $link_data = json_decode( $saved, true );
                                $out['message']['linkText'] = $link_data['linkText'] ?? '';
                                $link = pgc_sgb_remote_video_get_url_from_link_meta( $saved );
                                $provider = ( wp_attachment_is_image( $post_id ) ? pgc_sgb_remote_video_get_provider( $link ) : '' );
                                $out['message']['linkBadge'] = array(
                                    'id'            => $post_id,
                                    'embedProvider' => $provider,
                                    'hasCustomLink' => $link !== '' && $provider === '',
                                );
                            }
                        } else {
                            $out['message'][$key] = update_post_meta( $post_id, $key, sanitize_text_field( $value_raw ) );
                        }
                    } else {
                        $out['message']['error'] = 'Error: Invalid meta key';
                    }
                }
                break;
            case 'add_posts_meta':
                $tagsArr = $json['value'];
                $postIDs = $json['postIDs'];
                $key = $json['key'];
                if ( isset( $tagsArr ) && isset( $postIDs ) && isset( $key ) && $key === 'pgc_sgb_tag' ) {
                    $out['message'][$json['key']] = true;
                    foreach ( $postIDs as $postId ) {
                        if ( current_user_can( 'add_post_meta', intval( $postId ) ) ) {
                            $itemTags = get_post_meta( $postId, 'pgc_sgb_tag' );
                            foreach ( $tagsArr as $val ) {
                                if ( $val !== '' ) {
                                    if ( !isset( $data[$postId] ) ) {
                                        $data[$postId] = array();
                                    }
                                    if ( !empty( $itemTags ) ) {
                                        if ( array_search( $val, $itemTags ) === false ) {
                                            if ( add_post_meta(
                                                $postId,
                                                $key,
                                                $val,
                                                false
                                            ) ) {
                                                array_push( $data[$postId], $val );
                                            }
                                        }
                                    } else {
                                        if ( add_post_meta(
                                            $postId,
                                            $key,
                                            $val,
                                            false
                                        ) ) {
                                            array_push( $data[$postId], $val );
                                        }
                                    }
                                }
                            }
                        }
                        $out['message']['tags_list'] = pgc_sgb_update_tags_list( $tagsArr );
                    }
                }
                break;
            case 'delete_posts_meta':
                $tagsArr = $json['value'];
                $postIDs = $json['postIDs'];
                $key = $json['key'];
                if ( isset( $tagsArr ) && isset( $postIDs ) && isset( $key ) && $key === 'pgc_sgb_tag' ) {
                    $out['message'][$json['key']] = true;
                    $delete_result = pgc_sgb_delete_post_tags_meta( $postIDs, $tagsArr );
                    $data = $delete_result['deleted'];
                }
                break;
            case 'get_attachments_for_admin':
                $details_only = array_key_exists( 'detailsAttachmentId', $json );
                if ( $details_only ) {
                    $id = filter_var( $json['detailsAttachmentId'], FILTER_VALIDATE_INT, array(
                        'options' => array(
                            'min_range' => 1,
                        ),
                    ) );
                    $query = ( $id ? array(
                        'post__in'       => array($id),
                        'posts_per_page' => 1,
                    ) : null );
                } else {
                    $query = $json['query'] ?? null;
                }
                if ( !current_user_can( 'upload_files' ) || !$query ) {
                    $out['message']['success'] = false;
                } else {
                    $q_args = array(
                        'post_mime_type' => array('image', 'video', 'audio'),
                        'post_status'    => 'inherit',
                        'post_type'      => 'attachment',
                        'orderby'        => 'post__in',
                        'order'          => 'DESC',
                        'posts_per_page' => -1,
                        'paged'          => 1,
                    );
                    if ( isset( $query['tax_query'] ) ) {
                        $tax_query = array();
                        foreach ( $query['tax_query'] as $tax ) {
                            array_push( $tax_query, (array) $tax );
                        }
                        $query['tax_query'] = $tax_query;
                    }
                    if ( isset( $query['meta_query'] ) ) {
                        $meta_query = array(
                            'relation' => 'OR',
                        );
                        foreach ( $query['meta_query'] as $meta ) {
                            array_push( $meta_query, (array) $meta );
                        }
                        $query['meta_query'] = $meta_query;
                    }
                    $query = array_merge( $q_args, (array) $query );
                    $attachments_query = new WP_Query($query);
                    $postsWithMeta = array();
                    $itemsMetaDataCollection = array();
                    foreach ( $attachments_query->posts as $attachment ) {
                        if ( $details_only && !current_user_can( 'read_post', $attachment->ID ) ) {
                            continue;
                        }
                        $my_post = wp_prepare_attachment_for_js( $attachment );
                        if ( !$my_post ) {
                            continue;
                        }
                        $meta_data = get_post_meta( $my_post['id'] );
                        $attachment_meta_data = wp_get_attachment_metadata( $my_post['id'], true );
                        $saved_link = $meta_data['pgc_sgb_link'][0] ?? '';
                        $link_fields = json_decode( $saved_link, true );
                        if ( $meta_data ) {
                            if ( isset( $meta_data['pgc_sgb_link'] ) || isset( $meta_data['pgc_sgb_tag'] ) ) {
                                $itemSubMeta = array();
                                $itemSubMeta['id'] = $my_post['id'];
                                if ( is_array( $link_fields ) ) {
                                    $itemSubMeta = array_merge( $itemSubMeta, $link_fields );
                                }
                                if ( isset( $meta_data['pgc_sgb_tag'] ) ) {
                                    $itemSubMeta['tags'] = $meta_data['pgc_sgb_tag'];
                                }
                                array_push( $itemsMetaDataCollection, $itemSubMeta );
                            }
                        }
                        $postExt = $my_post;
                        if ( $details_only ) {
                            $postExt['canEdit'] = current_user_can( 'edit_post', $my_post['id'] );
                            $preview_id = ( $my_post['type'] === 'image' ? $my_post['id'] : get_post_thumbnail_id( $my_post['id'] ) );
                            $postExt['fitPreview'] = ( $preview_id ? pgc_sgb_media_folders_get_fit_preview( $preview_id ) : null );
                            if ( in_array( $my_post['type'], array('video', 'audio'), true ) && $preview_id ) {
                                $poster = pgc_sgb_media_folders_normalize_image_src( wp_get_attachment_image_src( $preview_id, 'full' ) );
                                $postExt['poster'] = ( $poster ? array(
                                    'id' => (int) $preview_id,
                                ) + $poster : null );
                                if ( $poster && $my_post['type'] === 'audio' ) {
                                    $poster_attachment = wp_prepare_attachment_for_js( $preview_id );
                                    $postExt['poster']['imageSizes'] = $poster_attachment['sizes'] ?? array();
                                }
                            }
                            $external_url = pgc_sgb_remote_video_get_url_from_link_meta( $saved_link );
                            $postExt['embedProvider'] = ( $my_post['type'] === 'image' ? pgc_sgb_remote_video_get_provider( $external_url ) : '' );
                            if ( $postExt['embedProvider'] !== '' ) {
                                $postExt['embedPreview'] = array(
                                    'src'    => pgc_sgb_remote_video_get_preview_url( $external_url, $postExt['embedProvider'] ),
                                    'width'  => (int) ($postExt['fitPreview']['width'] ?? $my_post['width'] ?? 0),
                                    'height' => (int) ($postExt['fitPreview']['height'] ?? $my_post['height'] ?? 0),
                                );
                            }
                            $postExt['externalLink'] = ( $external_url !== '' ? array(
                                'url'    => $external_url,
                                'text'   => html_entity_decode( (string) ($link_fields['linkText'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
                                'target' => ( ($link_fields['linkTarget'] ?? '') === '_blank' ? '_blank' : '_self' ),
                            ) : null );
                        }
                        // Preserve the attachment permalink under the gallery item's field name.
                        $postExt['postlink'] = $my_post['link'];
                        if ( $attachment_meta_data ) {
                            if ( isset( $attachment_meta_data['sizes'] ) && isset( $postExt['sizes'] ) ) {
                                if ( isset( $postExt['sizes']['large'] ) && isset( $attachment_meta_data['sizes']['large'] ) ) {
                                    $postExt['sizes']['large']['height'] = $attachment_meta_data['sizes']['large']['height'];
                                    $postExt['sizes']['large']['width'] = $attachment_meta_data['sizes']['large']['width'];
                                }
                                if ( isset( $postExt['sizes']['medium'] ) && isset( $attachment_meta_data['sizes']['medium'] ) ) {
                                    $postExt['sizes']['medium']['height'] = $attachment_meta_data['sizes']['medium']['height'];
                                    $postExt['sizes']['medium']['width'] = $attachment_meta_data['sizes']['medium']['width'];
                                }
                            }
                            if ( isset( $attachment_meta_data['image_meta'] ) ) {
                                $postExt['imageMeta'] = $attachment_meta_data['image_meta'];
                            }
                        }
                        array_push( $postsWithMeta, $postExt );
                    }
                    $out['message']['success'] = true;
                    $out['message']['itemsMetaData'] = $itemsMetaDataCollection;
                    // History synchronization must distinguish deletion from a filtered/partial result.
                    if ( !empty( $json['verifyMissingAttachments'] ) && !empty( $query['post__in'] ) ) {
                        $requested_ids = array_values( array_unique( array_map( 'absint', (array) $query['post__in'] ) ) );
                        $missing_ids = array();
                        foreach ( $requested_ids as $requested_id ) {
                            $requested_post = get_post( $requested_id );
                            if ( !$requested_post || $requested_post->post_type === 'attachment' && $requested_post->post_status === 'trash' ) {
                                $missing_ids[] = $requested_id;
                            }
                        }
                        $out['message']['requestedIds'] = $requested_ids;
                        $out['message']['missingIds'] = $missing_ids;
                    }
                    $data = $postsWithMeta;
                }
                wp_reset_query();
                break;
            case 'get_attachments_metadata':
                foreach ( $json['iDs'] as $i => $value ) {
                    if ( current_user_can( 'read_post', intval( $json['iDs'][$i] ) ) ) {
                        $data[$json['iDs'][$i]] = wp_get_attachment_metadata( $json['iDs'][$i], true );
                    }
                }
                break;
            case 'get_posts_metadata':
                foreach ( $json['iDs'] as $i => $value ) {
                    if ( current_user_can( 'read_post', intval( $json['iDs'][$i] ) ) ) {
                        $main_meta = get_post_meta( $json['iDs'][$i], ( $json['key'] ? $json['key'] : '' ), true );
                        $tags = get_post_meta( $json['iDs'][$i], 'pgc_sgb_tag' );
                        if ( !$main_meta || !empty( $main_meta ) ) {
                            $main_meta = json_decode( $main_meta, true );
                        } else {
                            $main_meta = array();
                        }
                        if ( $tags || !empty( $main_meta ) ) {
                            $main_meta['tags'] = $tags;
                        }
                        if ( !empty( $main_meta ) ) {
                            $data[$json['iDs'][$i]] = wp_json_encode( $main_meta );
                        }
                    }
                }
                break;
            case 'update_tags_list':
                if ( $json['action'] === 'delete' && !pgc_sgb_can_delete_stored_tags() ) {
                    wp_send_json_error( array(
                        'message' => __( 'You do not have permission to remove tags from shared storage.', 'simply-gallery-block' ),
                    ), 403 );
                }
                $value = $json['value'];
                if ( current_user_can( 'edit_posts' ) ) {
                    $out['message'][$json['key']] = true;
                    $out['message']['tags_list'] = pgc_sgb_update_tags_list( $value, ( $json['action'] === 'delete' ? true : NULL ) );
                }
                break;
            case 'update_option':
                if ( !current_user_can( 'manage_options' ) ) {
                    wp_send_json_error( array(
                        'message' => __( 'Insufficient permissions.', 'simply-gallery-block' ),
                    ), 403 );
                }
                foreach ( $json['options'] as $key => $value ) {
                    if ( strpos( $key, 'pgc_sgb' ) === 0 ) {
                        if ( isset( $pgc_sgb_skins_list[$key] ) || $key === 'pgc_sgb_lightbox' ) {
                            // Presets must not replace gallery content, even with empty or null values.
                            if ( !is_array( $value ) || array_key_exists( 'images', $value ) || array_key_exists( 'itemsMetaDataCollection', $value ) || array_key_exists( 'customCSS', $value ) && !is_string( $value['customCSS'] ) ) {
                                $out['message'][$key] = false;
                                $out['message']['status'] = 'invalid';
                                continue;
                            }
                            $out['message'][$key] = pgc_sgb_update_preset( $key, $value );
                        } else {
                            $out['message'][$key] = update_option( $key, $value );
                        }
                    }
                }
                break;
            case 'get_option':
                foreach ( $json['options'] as $key => $value ) {
                    if ( strpos( $key, 'pgc_sgb' ) === 0 ) {
                        if ( $key === 'pgc_sgb_tags_list' ) {
                            $out['message'][$key] = pgc_sgb_get_tags_list();
                        } elseif ( isset( $pgc_sgb_skins_list[$key] ) ) {
                            $out['message'][$key] = pgc_sgb_get_preset_by_slug( $key );
                        } else {
                            if ( current_user_can( 'manage_options' ) ) {
                                $out['message'][$key] = get_option( $key );
                            }
                        }
                    }
                }
                break;
            case 'get_media_organization_sources':
                $data = array(
                    'folders' => array(),
                    'tags'    => array(),
                );
                if ( !current_user_can( 'upload_files' ) ) {
                    $out['message']['success'] = false;
                    $out['message']['error'] = 'Error: Insufficient permissions';
                    break;
                }
                $data['folderSortBy'] = ( function_exists( 'pgc_sgb_media_folders_get_folder_sort_by' ) ? pgc_sgb_media_folders_get_folder_sort_by() : 'date' );
                $data['folderOrder'] = ( function_exists( 'pgc_sgb_media_folders_get_folder_order' ) ? pgc_sgb_media_folders_get_folder_order() : 'ASC' );
                if ( function_exists( 'pgc_sgb_media_folders_get_terms' ) && function_exists( 'pgc_sgb_media_folders_normalize_term' ) ) {
                    $folder_counts = ( function_exists( 'pgc_sgb_media_folders_get_counts' ) ? pgc_sgb_media_folders_get_counts() : array() );
                    foreach ( pgc_sgb_media_folders_get_terms() as $term ) {
                        $count_key = (string) $term->term_id;
                        $data['folders'][] = pgc_sgb_media_folders_normalize_term( $term, ( isset( $folder_counts[$count_key] ) ? $folder_counts[$count_key] : null ) );
                    }
                }
                if ( function_exists( 'pgc_sgb_media_folders_get_normalized_tags' ) ) {
                    $data['tags'] = pgc_sgb_media_folders_get_normalized_tags();
                } else {
                    $tags_string = ( function_exists( 'pgc_sgb_get_tags_list' ) ? pgc_sgb_get_tags_list() : '' );
                    $tags = ( $tags_string === '' ? array() : array_filter( array_map( 'trim', explode( ',', $tags_string ) ) ) );
                    natcasesort( $tags );
                    foreach ( $tags as $tag ) {
                        $data['tags'][] = array(
                            'name'  => $tag,
                            'count' => 0,
                        );
                    }
                }
                $out['message']['success'] = true;
                break;
            case 'get_categories_by_taxonomy':
                $taxonomy = $json['taxonomy'];
                $categories = get_categories( [
                    'taxonomy'   => $taxonomy,
                    'hide_empty' => 1,
                    'orderby'    => 'name',
                    'order'      => 'ASC',
                ] );
                $data = [];
                foreach ( $categories as $cat ) {
                    $catData = array();
                    $catData['term_name'] = $cat->name;
                    $catData['term_id'] = $cat->term_id;
                    $catData['count'] = $cat->count;
                    $catData['description'] = $cat->category_description;
                    array_push( $data, $catData );
                }
                break;
            case 'get_posts_by_type':
                $my_query = null;
                $postType = $json['postType'];
                $extended = ( array_key_exists( 'extended', $json ) ? true : false );
                $term_id = ( isset( $json['term_id'] ) ? $json['term_id'] : null );
                $q_args = [
                    'post_type'      => $postType,
                    'posts_per_page' => -1,
                ];
                if ( $extended ) {
                    $q_args['post_status'] = 'publish';
                }
                if ( isset( $term_id ) ) {
                    $q_args['tax_query'] = array(array(
                        'taxonomy'         => PGC_SGB_TAXONOMY,
                        'terms'            => $term_id,
                        'include_children' => false,
                    ));
                }
                $my_query = new WP_Query($q_args);
                if ( $my_query->have_posts() ) {
                    $postslist = $my_query->posts;
                    $data = [];
                    foreach ( $postslist as $post ) {
                        $postData = array();
                        $postData['title'] = ( $post->post_title !== '' ? $post->post_title : $post->ID );
                        $postData['ID'] = $post->ID;
                        $postData['postStatus'] = $post->post_status;
                        if ( current_user_can( 'read_post', intval( $postData['ID'] ) ) ) {
                            if ( $extended ) {
                                $postData['id'] = $post->ID;
                                $postData['modified'] = $post->post_modified;
                                $postData['date'] = $post->post_date;
                                $postData['postLink'] = get_post_permalink( $post->ID );
                                $postData['type'] = $post->post_type;
                                $postData['slug'] = $post->post_name;
                            }
                            if ( has_post_thumbnail( $post ) ) {
                                $postData['thumbURL'] = get_the_post_thumbnail_url( $post, 'thumbnail' );
                                if ( $extended ) {
                                    $thumbId = get_post_thumbnail_id( $post );
                                    if ( $thumbId !== false ) {
                                        $thumbPost = get_post( $thumbId );
                                        $thumbData = wp_prepare_attachment_for_js( $thumbPost );
                                        $postData['thumb'] = ( isset( $thumbData['sizes'] ) ? $thumbData['sizes'] : null );
                                    }
                                }
                            } else {
                                if ( $extended ) {
                                    $postData['thumbURL'] = PGC_SGB_URL . 'assets/coverAlbum-400x400.png';
                                } else {
                                    $postData['thumbURL'] = PGC_SGB_URL . 'assets/icon-150x150.png';
                                }
                            }
                            array_push( $data, $postData );
                        }
                    }
                }
                wp_reset_query();
                break;
            case 'get_post_content':
                $id = intval( $json['postID'] );
                if ( current_user_can( 'read_post', $id ) ) {
                    $postData = get_post_field( 'post_content', $id, 'display' );
                    $postStatus = get_post_field( 'post_status', $id, 'attribute' );
                    $output = '';
                    if ( $postData !== '' || !is_wp_error( $postData ) ) {
                        $blocks = parse_blocks( $postData );
                        foreach ( $blocks as $block ) {
                            $output .= render_block( $block );
                        }
                    }
                    if ( $postStatus !== '' || !is_wp_error( $postStatus ) ) {
                        $data['postStatus'] = $postStatus;
                    }
                    $data['postID'] = $id;
                    $data['raw'] = $output;
                }
                break;
            case 'get_terms_for_taxonomy':
                $taxonomyName = $json['name'];
                $terms = get_terms( [
                    'taxonomy'   => $taxonomyName,
                    'hide_empty' => false,
                ] );
                $data[$taxonomyName] = $terms;
                break;
            case 'deletePosts':
                $post_type = ( isset( $json['post_type'] ) ? sanitize_key( $json['post_type'] ) : '' );
                if ( $post_type !== 'pgc_simply_cache' ) {
                    $out['message']['success'] = false;
                    $out['message']['error'] = 'Error: Invalid cache post type';
                    break;
                }
                $p_arg = array(
                    'post_type'     => 'pgc_simply_cache',
                    'post_status'   => 'publish',
                    'numberposts'   => -1,
                    'fields'        => 'ids',
                    'no_found_rows' => true,
                );
                if ( isset( $json['name'] ) ) {
                    $name = ( function_exists( 'pgc_sgb_normalize_cache_name' ) ? pgc_sgb_normalize_cache_name( $json['name'] ) : sanitize_title( $json['name'] ) );
                    if ( !$name ) {
                        $out['message']['success'] = false;
                        $out['message']['error'] = 'Error: Invalid cache name';
                        break;
                    }
                    $p_arg['name'] = $name;
                }
                $post_ids = get_posts( $p_arg );
                if ( !empty( $post_ids ) ) {
                    foreach ( $post_ids as $post_id ) {
                        $postId = intval( $post_id );
                        if ( current_user_can( 'delete_post', intval( $postId ) ) ) {
                            $deleted = is_object( wp_delete_post( $postId ) );
                            array_push( $data, array(
                                $postId . '' => $deleted,
                            ) );
                        }
                    }
                }
                break;
            case 'get_products_for_admin':
                if ( isset( $pgc_sgb_wc_to_sgb ) ) {
                    $query = ( array_key_exists( 'query', $json ) ? $json['query'] : null );
                    if ( isset( $query['naviHelper'] ) ) {
                        $out['message']['naviHelper'] = $query['naviHelper'];
                        unset($query['naviHelper']);
                    }
                    $q_args = array();
                    $q_args = array(
                        'post_status' => 'publish',
                        'perm'        => 'readable',
                    );
                    if ( isset( $query['tax_query'] ) ) {
                        $tax_query = array();
                        foreach ( $query['tax_query'] as $tax ) {
                            array_push( $tax_query, (array) $tax );
                        }
                        $query['tax_query'] = $tax_query;
                    }
                    $query = array_merge( $q_args, (array) $query );
                    $products_query = new WP_Query($query);
                    $posts = $products_query->posts;
                    $productsData = $pgc_sgb_wc_to_sgb( $posts );
                    $products = $productsData['products'];
                    $itemsMetaDataCollection = $productsData['itemsMetaData'];
                    $out['message']['success'] = true;
                    $out['message']['itemsMetaData'] = $itemsMetaDataCollection;
                    $data = $products;
                    wp_reset_query();
                } else {
                    $out['message']['success'] = false;
                    $data = array();
                }
                break;
        }
        $out['message']['data'] = $data;
        header( 'Content-Type: application/json; charset=' . get_option( 'blog_charset' ), true );
        echo wp_json_encode( $out );
        wp_die();
    }

    if ( wp_doing_ajax() ) {
        add_action( 'wp_ajax_pgc_sgb_action_wizard', 'pgc_sgb_action_wizard' );
    }
    require_once plugin_dir_path( __FILE__ ) . 'blocks/init.php';
    require_once plugin_dir_path( __FILE__ ) . 'plugins/media_folders_download/init.php';
    require_once plugin_dir_path( __FILE__ ) . 'plugins/media_folders_download/sharing-fallback.php';
    require_once plugin_dir_path( __FILE__ ) . 'plugins/init.php';
    require_once plugin_dir_path( __FILE__ ) . 'plugins/media_folders/init.php';
    require_once plugin_dir_path( __FILE__ ) . 'plugins/remote_video_import/init.php';
}