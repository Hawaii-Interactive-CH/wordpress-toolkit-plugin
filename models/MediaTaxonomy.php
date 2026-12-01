<?php

namespace Toolkit\models;

// Prevent direct access.
defined( 'ABSPATH' ) or exit;

class MediaTaxonomy extends Taxonomy {
	const TYPE             = 'hithto_media_category';
	const DEFAULT_CATEGORY = 'Uncategorized';

	/**
	 * Register the media category taxonomy
	 *
	 * @return void
	 */
	public static function register() {
		// Register the taxonomy
		register_taxonomy(
			self::TYPE,
			'attachment',
			[
				'hierarchical'            => true,
				'show_admin_column'       => true,
				'publicly_queryable'      => true,
				'show_in_rest'            => true,
				'show_in_nav_menus'       => true,
				'show_ui'                 => true,
				'show_tagcloud'           => false,
				'update_count_callback'   => '_update_generic_term_count',
				// Keep the public URLs of the former "media_category" taxonomy
				'rewrite'                 => [ 'slug' => 'media_category' ],
				'labels'                  => [
					'name'              => __( 'Categories', 'hi-theme-toolkit' ),
					'singular_name'     => __( 'Category', 'hi-theme-toolkit' ),
					'search_items'      => __( 'Search Categories', 'hi-theme-toolkit' ),
					'all_items'         => __( 'All Categories', 'hi-theme-toolkit' ),
					'parent_item'       => __( 'Parent Category', 'hi-theme-toolkit' ),
					'parent_item_colon' => __( 'Parent Category:', 'hi-theme-toolkit' ),
					'edit_item'         => __( 'Edit Category', 'hi-theme-toolkit' ),
					'update_item'       => __( 'Update Category', 'hi-theme-toolkit' ),
					'add_new_item'      => __( 'Add New Category', 'hi-theme-toolkit' ),
					'new_item_name'     => __( 'New Category Name', 'hi-theme-toolkit' ),
					'menu_name'         => __( 'Categories', 'hi-theme-toolkit' ),
				],
			]
		);

		// Make sure attachments support the taxonomy
		self::register_attachment_taxonomy_support();

		// Add list view filter to the media library
		add_action( 'restrict_manage_posts', [ self::class, 'add_media_category_filter' ] );

		// Modify attachment query based on selected category
		add_filter( 'parse_query', [ self::class, 'filter_media_by_category' ] );

		// Change media filter dropdown labels
		add_filter( 'media_view_strings', [ self::class, 'change_media_filter_labels' ], 10, 1 );

		// Create default category after the taxonomy is registered
		add_action( 'init', [ self::class, 'create_default_category' ], 20 );

		// Set default category for new uploads
		add_action( 'add_attachment', [ self::class, 'set_default_category_for_new_uploads' ] );

		// Make media terms available to JavaScript
		add_action( 'wp_prepare_attachment_for_js', [ self::class, 'include_categories_in_attachment_js' ], 10, 3 );

		add_filter( 'attachment_fields_to_edit', [ self::class, 'category_checkboxes_field' ], 10, 2 );
		add_filter( 'attachment_fields_to_save', [ self::class, 'save_category_checkboxes' ], 10, 2 );
		add_action( 'wp_enqueue_media', [ self::class, 'enqueue_media_category_script' ] );

		add_filter( 'bulk_actions-upload', [ self::class, 'add_bulk_category_actions' ] );
		add_filter( 'handle_bulk_actions-upload', [ self::class, 'handle_bulk_category_actions' ], 10, 3 );
		add_action( 'restrict_manage_posts', [ self::class, 'bulk_category_panel' ], 20, 2 );
		add_action( 'admin_notices', [ self::class, 'bulk_category_notice' ] );
		add_filter( 'removable_query_args', [ self::class, 'removable_bulk_query_args' ] );
		add_action( 'admin_enqueue_scripts', [ self::class, 'enqueue_bulk_category_script' ] );
	}

	/**
	 * @return string[]
	 */
	private static function bulk_category_actions() {
		return [
			self::TYPE . '_add'    => __( 'Add to categories', 'hi-theme-toolkit' ),
			self::TYPE . '_set'    => __( 'Replace categories', 'hi-theme-toolkit' ),
			self::TYPE . '_remove' => __( 'Remove from categories', 'hi-theme-toolkit' ),
		];
	}

	/**
	 * @return bool
	 */
	private static function can_bulk_assign() {
		$taxonomy = get_taxonomy( self::TYPE );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list view state
		$trash = isset( $_REQUEST['attachment-filter'] ) && 'trash' === sanitize_key( wp_unslash( $_REQUEST['attachment-filter'] ) );

		return $taxonomy && ! $trash && current_user_can( $taxonomy->cap->assign_terms );
	}

	/**
	 * @param array $actions Bulk actions.
	 * @return array
	 */
	public static function add_bulk_category_actions( $actions ) {
		return self::can_bulk_assign() ? array_merge( $actions, self::bulk_category_actions() ) : $actions;
	}

	/**
	 * @param string $location Redirect URL.
	 * @param string $action   Bulk action.
	 * @param int[]  $post_ids Attachment IDs.
	 * @return string
	 */
	public static function handle_bulk_category_actions( $location, $action, $post_ids ) {
		if ( ! array_key_exists( $action, self::bulk_category_actions() ) || ! self::can_bulk_assign() ) {
			return $location;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked by upload.php (bulk-media)
		$term_ids = array_map( 'intval', array_keys( (array) wp_unslash( $_REQUEST[ self::TYPE . '_bulk' ] ?? [] ) ) );
		$term_ids = array_values( array_filter( $term_ids, fn( $id ) => term_exists( $id, self::TYPE ) ) );
		if ( ! $term_ids || ! $post_ids ) {
			return add_query_arg( self::TYPE . '_updated', 0, $location );
		}

		$updated = 0;
		foreach ( $post_ids as $post_id ) {
			if ( 'attachment' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
				continue;
			}

			if ( self::TYPE . '_remove' === $action ) {
				$result = wp_remove_object_terms( $post_id, $term_ids, self::TYPE );
			} else {
				$result = wp_set_object_terms( $post_id, $term_ids, self::TYPE, self::TYPE . '_add' === $action );
			}

			if ( ! is_wp_error( $result ) ) {
				++$updated;
			}
		}

		return add_query_arg( self::TYPE . '_updated', $updated, $location );
	}

	/**
	 * @param string $post_type Post type.
	 * @param string $which     Table nav position.
	 * @return void
	 */
	public static function bulk_category_panel( $post_type, $which = 'top' ) {
		if ( 'attachment' !== $post_type || 'bottom' === $which || ! self::can_bulk_assign() ) {
			return;
		}

		$terms = get_terms( [
			'taxonomy'   => self::TYPE,
			'hide_empty' => false,
			'orderby'    => 'name',
		] );
		if ( is_wp_error( $terms ) || ! $terms ) {
			return;
		}

		$children = [];
		foreach ( $terms as $term ) {
			$children[ $term->parent ][] = $term;
		}

		echo '<div class="categorydiv hithto-media-bulk-categories" hidden>';
		echo '<p class="hithto-media-bulk-title">' . esc_html__( 'Select the categories, then click Apply', 'hi-theme-toolkit' ) . '</p>';
		echo '<div class="tabs-panel">';
		echo self::category_checkboxes( $children, 0, [], self::TYPE . '_bulk', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in category_checkboxes
		echo '</div></div>';
	}

	/**
	 * @return void
	 */
	public static function bulk_category_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only
		if ( 'upload' !== get_current_screen()?->id || ! isset( $_GET[ self::TYPE . '_updated' ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only
		$count = absint( $_GET[ self::TYPE . '_updated' ] );
		if ( $count ) {
			$message = sprintf(
				/* translators: %d: number of media files */
				_n( 'Categories updated for %d media file.', 'Categories updated for %d media files.', $count, 'hi-theme-toolkit' ),
				$count
			);
			wp_admin_notice( esc_html( $message ), [ 'type' => 'success', 'dismissible' => true ] );
		} else {
			wp_admin_notice( esc_html__( 'No categories updated: select at least one media file and one category.', 'hi-theme-toolkit' ), [ 'type' => 'warning', 'dismissible' => true ] );
		}
	}

	/**
	 * @param string[] $args Query args removed from the URL.
	 * @return string[]
	 */
	public static function removable_bulk_query_args( $args ) {
		$args[] = self::TYPE . '_updated';
		return $args;
	}

	/**
	 * @param string $hook_suffix Admin page.
	 * @return void
	 */
	public static function enqueue_bulk_category_script( $hook_suffix ) {
		if ( 'upload.php' !== $hook_suffix || ! self::can_bulk_assign() ) {
			return;
		}

		wp_enqueue_script(
			'hithto-media-bulk-categories',
			HITHTO_URL . 'admin/assets/js/media-bulk-categories.js',
			[],
			HITHTO_VERSION,
			true
		);
		wp_localize_script( 'hithto-media-bulk-categories', 'hithtoMediaBulkCategories', [
			'prefix'     => self::TYPE . '_',
			'noCategory' => __( 'Select at least one category.', 'hi-theme-toolkit' ),
		] );
	}

	/**
	 * @param array    $form_fields Attachment form fields.
	 * @param \WP_Post $post        Attachment post.
	 * @return array
	 */
	public static function category_checkboxes_field( $form_fields, $post ) {
		if ( ! isset( $form_fields[ self::TYPE ] ) ) {
			return $form_fields;
		}

		$taxonomy = get_taxonomy( self::TYPE );
		$terms    = get_terms( [
			'taxonomy'   => self::TYPE,
			'hide_empty' => false,
			'orderby'    => 'name',
		] );
		if ( ! $taxonomy || is_wp_error( $terms ) ) {
			return $form_fields;
		}

		$children = [];
		foreach ( $terms as $term ) {
			$children[ $term->parent ][] = $term;
		}

		$popular = get_terms( [
			'taxonomy'   => self::TYPE,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 10,
			'hide_empty' => true,
		] );
		$popular = is_wp_error( $popular ) ? [] : $popular;

		$checked  = wp_get_object_terms( $post->ID, self::TYPE, [ 'fields' => 'ids' ] );
		$checked  = is_wp_error( $checked ) ? [] : array_map( 'intval', $checked );
		$disabled = current_user_can( 'edit_post', $post->ID ) ? '' : ' disabled';
		$name     = 'attachments[' . $post->ID . '][' . self::TYPE . '_ids]';

		$html  = '<div class="categorydiv hithto-media-categorydiv">';
		$html .= '<input type="hidden" name="attachments[' . esc_attr( $post->ID ) . '][' . esc_attr( self::TYPE ) . '_submitted]" value="1">';
		$html .= '<ul class="category-tabs">';
		$html .= '<li class="tabs"><a href="#" data-hithto-tab="all">' . esc_html( $taxonomy->labels->all_items ) . '</a></li>';
		$html .= '<li class="hide-if-no-js"><a href="#" data-hithto-tab="pop">' . esc_html__( 'Most Used', 'hi-theme-toolkit' ) . '</a></li>';
		$html .= '</ul>';

		$html .= '<div class="tabs-panel tabs-panel-inactive" data-hithto-panel="pop"><ul class="categorychecklist form-no-clear">';
		foreach ( $popular as $term ) {
			$html .= sprintf(
				'<li><label class="selectit"><input type="checkbox" data-hithto-term="%d"%s%s> %s</label></li>',
				esc_attr( $term->term_id ),
				checked( in_array( $term->term_id, $checked, true ), true, false ),
				$disabled,
				esc_html( $term->name )
			);
		}
		$html .= '</ul></div>';

		$html .= '<div class="tabs-panel tabs-panel-active" data-hithto-panel="all">';
		$html .= self::category_checkboxes( $children, 0, $checked, $name, $disabled );
		$html .= '</div>';

		if ( ! $disabled && current_user_can( $taxonomy->cap->edit_terms ) ) {
			$html .= '<div class="wp-hidden-children">';
			$html .= '<a href="#" class="hide-if-no-js taxonomy-add-new" data-hithto-add-toggle>+ ' . esc_html( $taxonomy->labels->add_new_item ) . '</a>';
			$html .= '<p class="category-add wp-hidden-child">';
			$html .= '<input type="text" class="form-required" data-hithto-new-name aria-label="' . esc_attr( $taxonomy->labels->new_item_name ) . '"> ';
			$html .= wp_dropdown_categories( [
				'taxonomy'          => self::TYPE,
				'hide_empty'        => false,
				'hierarchical'      => true,
				'orderby'           => 'name',
				'name'              => '',
				'id'                => '',
				'class'             => 'hithto-media-category-parent',
				'show_option_none'  => '— ' . $taxonomy->labels->parent_item . ' —',
				'option_none_value' => '0',
				'echo'              => false,
			] );
			$html .= ' <input type="button" class="button category-add-submit" data-hithto-add-submit value="' . esc_attr( $taxonomy->labels->add_new_item ) . '">';
			$html .= '</p></div>';
		}

		$html .= '</div>';

		$form_fields[ self::TYPE ]['input'] = 'html';
		$form_fields[ self::TYPE ]['html']  = $html;

		return $form_fields;
	}

	/**
	 * @param array  $children Terms grouped by parent ID.
	 * @param int    $parent   Parent term ID.
	 * @param int[]  $checked  Checked term IDs.
	 * @param string $name     Base input name.
	 * @param string $disabled Disabled attribute.
	 * @return string
	 */
	private static function category_checkboxes( $children, $parent, $checked, $name, $disabled ) {
		$html = 0 === $parent ? '<ul class="categorychecklist form-no-clear">' : '<ul class="children">';
		if ( empty( $children[ $parent ] ) ) {
			return 0 === $parent ? $html . '</ul>' : '';
		}

		foreach ( $children[ $parent ] as $term ) {
			$html .= sprintf(
				'<li><label class="selectit"><input type="checkbox" name="%s" value="1" data-hithto-term="%d"%s%s> %s</label>%s</li>',
				esc_attr( $name . '[' . $term->term_id . ']' ),
				esc_attr( $term->term_id ),
				checked( in_array( $term->term_id, $checked, true ), true, false ),
				$disabled,
				esc_html( $term->name ),
				self::category_checkboxes( $children, $term->term_id, $checked, $name, $disabled )
			);
		}

		return $html . '</ul>';
	}

	/**
	 * @param array $post            Attachment post data.
	 * @param array $attachment_data Submitted attachment fields.
	 * @return array
	 */
	public static function save_category_checkboxes( $post, $attachment_data ) {
		if ( empty( $attachment_data[ self::TYPE . '_submitted' ] ) || ! current_user_can( 'edit_post', $post['ID'] ) ) {
			return $post;
		}

		$ids = array_keys( (array) ( $attachment_data[ self::TYPE . '_ids' ] ?? [] ) );
		wp_set_object_terms( $post['ID'], array_map( 'intval', $ids ), self::TYPE, false );

		return $post;
	}

	/**
	 * @return void
	 */
	public static function enqueue_media_category_script() {
		wp_enqueue_script(
			'hithto-media-categories',
			HITHTO_URL . 'admin/assets/js/media-categories.js',
			[ 'media-views', 'wp-api-fetch' ],
			HITHTO_VERSION,
			true
		);
		wp_localize_script( 'hithto-media-categories', 'hithtoMediaCategories', [
			'restBase' => '/wp/v2/' . ( get_taxonomy( self::TYPE )->rest_base ?: self::TYPE ),
		] );
	}

	/**
	 * Include category information in attachment JS data
	 *
	 * @param array    $response   Attachment JS data.
	 * @param \WP_Post $attachment Attachment post.
	 * @param array    $meta       Attachment metadata.
	 * @return array
	 */
	public static function include_categories_in_attachment_js( $response, $attachment, $meta ) {
		// Get the terms for this attachment
		$terms = get_the_terms( $attachment->ID, self::TYPE );

		// Add terms to the response
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			$response[ self::TYPE ] = [];

			foreach ( $terms as $term ) {
				$response[ self::TYPE ][] = [
					'id'   => $term->term_id,
					'name' => $term->name,
					'slug' => $term->slug,
				];
			}
		}

		return $response;
	}

	/**
	 * Create default category if it doesn't exist
	 *
	 * @return void
	 */
	public static function create_default_category() {
		// Get all terms to check if default category exists
		$terms = get_terms( [
			'taxonomy'   => self::TYPE,
			'hide_empty' => false,
		] );

		// Return if there's an error or if terms already exist (no need to create default)
		if ( is_wp_error( $terms ) || ! empty( $terms ) ) {
			return;
		}

		// Create the default category
		wp_insert_term(
			self::DEFAULT_CATEGORY,
			self::TYPE,
			[
				'slug'        => sanitize_title( self::DEFAULT_CATEGORY ),
				'description' => __( 'Default category for media attachments', 'hi-theme-toolkit' ),
			]
		);
	}

	/**
	 * Set default category for new media uploads
	 *
	 * @param int $attachment_id Attachment post ID.
	 * @return void
	 */
	public static function set_default_category_for_new_uploads( $attachment_id ) {
		// Skip if attachment already has categories
		$has_terms = wp_get_object_terms( $attachment_id, self::TYPE, [ 'fields' => 'ids' ] );
		if ( ! empty( $has_terms ) && ! is_wp_error( $has_terms ) ) {
			return;
		}

		// Get default category
		$default_term = get_term_by( 'name', self::DEFAULT_CATEGORY, self::TYPE );

		// If default category exists, assign it to the attachment
		if ( $default_term && ! is_wp_error( $default_term ) ) {
			wp_set_object_terms( $attachment_id, [ $default_term->term_id ], self::TYPE );
		}
	}

	/**
	 * Register taxonomy support for attachments
	 *
	 * @return void
	 */
	public static function register_attachment_taxonomy_support() {
		// Ensure the attachment post type supports taxonomies
		add_post_type_support( 'attachment', 'thumbnail' );

		// Register attachment in the post types that support our taxonomy
		register_taxonomy_for_object_type( self::TYPE, 'attachment' );

		// Add attachment to post types shown in category admin
		add_action( 'admin_init', function () {
			global $wp_taxonomies;

			// Ensure the taxonomy is registered before trying to modify it
			if ( isset( $wp_taxonomies[ self::TYPE ] ) ) {
				// Make sure 'attachment' is in the object_type array
				if ( ! in_array( 'attachment', $wp_taxonomies[ self::TYPE ]->object_type, true ) ) {
					$wp_taxonomies[ self::TYPE ]->object_type[] = 'attachment';
				}
			}
		} );
	}

	/**
	 * Change the media filter dropdown labels
	 *
	 * @param array $strings Media view strings.
	 * @return array
	 */
	public static function change_media_filter_labels( $strings ) {
		// Change the filter type label (the main dropdown that shows "Toutes")
		$strings['filterByType'] = __( 'Categories', 'hi-theme-toolkit' );

		// Change the "All" text in the dropdown
		$strings['all'] = __( 'All Categories', 'hi-theme-toolkit' );

		return $strings;
	}

	/**
	 * Add the category filter dropdown to media library
	 *
	 * @return void
	 */
	public static function add_media_category_filter() {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only media library filter; nonce not appropriate for bookmarkable filter URLs
		$get_data = wp_unslash( $_GET );
		$mode     = isset( $get_data['mode'] ) ? sanitize_key( $get_data['mode'] ) : '';

		// Only add on the media library page in list mode
		if ( 'upload.php' !== $pagenow || 'grid' === $mode ) {
			return;
		}

		// Get all media categories
		$media_categories = get_terms( [
			'taxonomy'   => self::TYPE,
			'hide_empty' => false,
		] );

		// Don't display the dropdown if there are no categories
		if ( empty( $media_categories ) || is_wp_error( $media_categories ) ) {
			return;
		}

		// Get the current filter value
		$current = isset( $get_data[ self::TYPE ] ) ? sanitize_text_field( $get_data[ self::TYPE ] ) : '';

		// Display dropdown
		echo '<label for="media-category-filter" class="screen-reader-text">' . esc_html__( 'Filter by category', 'hi-theme-toolkit' ) . '</label>';
		echo '<select name="' . esc_attr( self::TYPE ) . '" id="media-category-filter" class="postform">';
		echo '<option value="">' . esc_html__( 'All Categories', 'hi-theme-toolkit' ) . '</option>';

		foreach ( $media_categories as $category ) {
			printf(
				'<option value="%s" %s>%s (%d)</option>',
				esc_attr( $category->slug ),
				selected( $current, $category->slug, false ),
				esc_html( $category->name ),
				esc_html( $category->count )
			);
		}

		echo '</select>';
	}

	/**
	 * Filter the media library by the selected category
	 *
	 * @param \WP_Query $query The WP_Query instance.
	 * @return \WP_Query
	 */
	public static function filter_media_by_category( $query ) {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only media library filter; nonce not appropriate for bookmarkable filter URLs
		$get_data = wp_unslash( $_GET );

		// Only filter on the media library page
		if ( 'upload.php' !== $pagenow || ! isset( $get_data[ self::TYPE ] ) || empty( $get_data[ self::TYPE ] ) ) {
			return $query;
		}

		// Get the selected category
		$category = sanitize_text_field( $get_data[ self::TYPE ] );

		// Set tax query for filtering
		$tax_query = $query->get( 'tax_query' );
		if ( ! is_array( $tax_query ) ) {
			$tax_query = [];
		}

		$tax_query[] = [
			'taxonomy' => self::TYPE,
			'field'    => 'slug',
			'terms'    => $category,
		];

		$query->set( 'tax_query', $tax_query );

		return $query;
	}
}
