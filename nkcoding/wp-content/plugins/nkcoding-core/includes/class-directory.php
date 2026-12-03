<?php
/**
 * The searchable, filterable problem directory.
 *
 * Every card is rendered server-side (so Google and no-JS visitors see and can
 * follow every link); directory.js then filters instantly in the browser and
 * keeps the URL in sync (?q=adblue&marque=mercedes-benz) so filtered views are
 * shareable and the back button works.
 *
 * Use [nk_directory] anywhere, or nkc_directory() in a template.
 * Attributes: category, symptom, marque, audience (preset filter, slug),
 *             filters="0" (hide the filter bar), limit.
 */

defined( 'ABSPATH' ) || exit;

class NKC_Directory {

	public static function init() {
		add_shortcode( 'nk_directory', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'nk_software', array( __CLASS__, 'software_table' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets() {
		wp_register_script( 'nkc-directory', NKC_URL . 'assets/directory.js', array(), NKC_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	public static function shortcode( $atts ) {
		return self::render( shortcode_atts( array( 'category' => '', 'symptom' => '', 'marque' => '', 'system' => '', 'audience' => '', 'filters' => '1', 'limit' => 200, 'heading' => '' ), $atts ) );
	}

	/**
	 * @param array $args See class doc. Also accepts 'posts' => WP_Post[] to render a given set.
	 */
	public static function render( $args = array() ) {
		$args = wp_parse_args( $args, array( 'category' => '', 'symptom' => '', 'marque' => '', 'system' => '', 'audience' => '', 'filters' => '1', 'limit' => 200, 'posts' => null, 'heading' => '' ) );

		if ( is_array( $args['posts'] ) ) {
			$posts = $args['posts'];
		} else {
			$tax_query = array();
			foreach ( array( 'category', 'symptom', 'marque', 'system', 'audience' ) as $k ) {
				if ( $args[ $k ] ) {
					$tax_query[] = array( 'taxonomy' => 'nk_' . $k, 'field' => 'slug', 'terms' => array_map( 'trim', explode( ',', $args[ $k ] ) ) );
				}
			}
			$posts = get_posts(
				array(
					'post_type'      => 'nk_service',
					'posts_per_page' => (int) $args['limit'],
					'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
					'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
		}
		if ( ! $posts ) {
			return '';
		}

		$show_filters = '0' !== (string) $args['filters'] && count( $posts ) > 3;
		if ( $show_filters ) {
			wp_enqueue_script( 'nkc-directory' );
		}

		ob_start();
		echo '<div class="nk-directory" data-nk-directory>';
		if ( $show_filters ) {
			self::filter_bar( $posts );
		}
		if ( $args['heading'] ) {
			echo '<h2 class="nk-directory__heading">' . esc_html( $args['heading'] ) . '</h2>';
		}
		echo '<ul class="nk-cards" role="list" data-nk-results>';
		foreach ( $posts as $p ) {
			echo self::card( $p ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
		echo '</ul>';
		if ( $show_filters ) {
			$contact = get_page_by_path( 'contact' );
			echo '<div class="nk-empty" data-nk-empty hidden>';
			echo '<h3>' . esc_html__( 'Nothing matches those filters yet', 'nkcoding' ) . '</h3>';
			echo '<p>' . esc_html__( 'Most faults we fix aren\'t on a list. Send the registration, the warning or fault code and where the car is — we\'ll tell you honestly whether we can help before you book.', 'nkcoding' ) . '</p>';
			echo '<p class="nk-empty__actions"><button type="button" class="nk-btn nk-btn--ghost" data-nk-clear>' . esc_html__( 'Clear filters', 'nkcoding' ) . '</button>';
			if ( $contact ) {
				echo ' <a class="nk-btn" href="' . esc_url( get_permalink( $contact ) ) . '">' . esc_html__( 'Describe your fault', 'nkcoding' ) . '</a>';
			}
			echo '</p></div>';
		}
		echo '</div>';
		return ob_get_clean();
	}

	private static function terms_used( $posts, $taxonomy ) {
		$ids   = wp_list_pluck( $posts, 'ID' );
		$terms = wp_get_object_terms( $ids, $taxonomy, array( 'orderby' => 'name' ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$seen = array();
		foreach ( $terms as $t ) {
			$seen[ $t->term_id ] = $t;
		}
		return array_values( $seen );
	}

	public static function software_table() {
		return nkc_software_table_html();
	}

	private static function filter_bar( $posts ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filter state.
		$q   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$uid = wp_unique_id( 'nkd' );
		echo '<form class="nk-filters" role="search" data-nk-filters action="' . esc_url( get_post_type_archive_link( 'nk_service' ) ) . '" method="get">';
		echo '<div class="nk-filters__search"><label class="screen-reader-text" for="' . esc_attr( $uid ) . '-q">' . esc_html__( 'Search faults, warning lights or features', 'nkcoding' ) . '</label>';
		echo '<input id="' . esc_attr( $uid ) . '-q" type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr__( 'Try "AdBlue", "DPF", "CarPlay", "W205"…', 'nkcoding' ) . '" autocomplete="off" data-nk-q></div>';

		$cats = self::terms_used( $posts, 'nk_category' );
		if ( count( $cats ) > 1 ) {
			$cur = isset( $_GET['category'] ) ? sanitize_key( $_GET['category'] ) : '';
			echo '<fieldset class="nk-chips"><legend class="screen-reader-text">' . esc_html__( 'Category', 'nkcoding' ) . '</legend>';
			printf( '<label class="nk-chip"><input type="radio" name="category" value=""%s data-nk-filter="category"><span>%s</span></label>', checked( '', $cur, false ), esc_html__( 'Everything', 'nkcoding' ) );
			foreach ( $cats as $t ) {
				printf( '<label class="nk-chip"><input type="radio" name="category" value="%1$s"%2$s data-nk-filter="category"><span>%3$s</span></label>', esc_attr( $t->slug ), checked( $t->slug, $cur, false ), esc_html( $t->name ) );
			}
			echo '</fieldset>';
		}

		echo '<div class="nk-filters__selects">';
		$selects = array(
			'symptom'  => array( 'nk_symptom', __( 'Problem, feature or warning', 'nkcoding' ), __( 'Any problem or feature', 'nkcoding' ) ),
			'marque'   => array( 'nk_marque', __( 'Marque / chassis', 'nkcoding' ), __( 'Any marque', 'nkcoding' ) ),
			'system'   => array( 'nk_system', __( 'Head unit / system', 'nkcoding' ), __( 'Any head unit or system', 'nkcoding' ) ),
			'audience' => array( 'nk_audience', __( 'I am a…', 'nkcoding' ), __( 'Car owner or garage', 'nkcoding' ) ),
		);
		foreach ( $selects as $key => $s ) {
			$terms = self::terms_used( $posts, $s[0] );
			if ( count( $terms ) < 2 ) {
				continue;
			}
			$cur = isset( $_GET[ $key ] ) ? sanitize_key( $_GET[ $key ] ) : '';
			echo '<div class="nk-select"><label for="' . esc_attr( "$uid-$key" ) . '">' . esc_html( $s[1] ) . '</label>';
			echo '<select id="' . esc_attr( "$uid-$key" ) . '" name="' . esc_attr( $key ) . '" data-nk-filter="' . esc_attr( $key ) . '"><option value="">' . esc_html( $s[2] ) . '</option>';
			// Parents first, children indented beneath (marque → chassis).
			$by_parent = array();
			foreach ( $terms as $t ) {
				$by_parent[ $t->parent ][] = $t;
			}
			$all_ids = wp_list_pluck( $terms, 'term_id' );
			foreach ( $terms as $t ) {
				if ( $t->parent && in_array( $t->parent, $all_ids, true ) ) {
					continue;
				}
				printf( '<option value="%s"%s>%s</option>', esc_attr( $t->slug ), selected( $t->slug, $cur, false ), esc_html( $t->name ) );
				foreach ( $by_parent[ $t->term_id ] ?? array() as $c ) {
					printf( '<option value="%s"%s>&nbsp;&nbsp;– %s</option>', esc_attr( $c->slug ), selected( $c->slug, $cur, false ), esc_html( $c->name ) );
				}
			}
			echo '</select></div>';
		}
		echo '</div>';
		echo '<noscript><button class="nk-btn" type="submit">' . esc_html__( 'Filter', 'nkcoding' ) . '</button></noscript>';
		echo '<p class="nk-filters__status" aria-live="polite" data-nk-status></p>';
		echo '</form>';
		// phpcs:enable
	}

	/** One directory card. Data attributes carry every filterable value (incl. parent marques). */
	public static function card( $post ) {
		$s = nkc_service( $post );
		if ( ! $s ) {
			return '';
		}
		$data = array();
		foreach ( array( 'category', 'symptom', 'marque', 'system', 'audience' ) as $k ) {
			$terms = get_the_terms( $post, 'nk_' . $k );
			$slugs = array();
			if ( $terms && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $t ) {
					$slugs[] = $t->slug;
					foreach ( get_ancestors( $t->term_id, $t->taxonomy, 'taxonomy' ) as $a ) {
						$slugs[] = get_term( $a )->slug;
					}
				}
			}
			$data[ $k ] = implode( ' ', array_unique( $slugs ) );
		}
		$cat      = nkc_primary_term( $post->ID, 'nk_category' );
		$marques  = get_the_terms( $post, 'nk_marque' );
		$types    = nkc_requirement_types();
		$req      = $s['requires'];
		// Factory software of the marques it covers, so "ODIS" or "Xentry" finds the right jobs.
		$software = array();
		if ( $marques && ! is_wp_error( $marques ) ) {
			foreach ( $marques as $m ) {
				$software = array_merge( $software, nkc_term_software( $m ) );
			}
		}
		$keywords = strtolower( wp_strip_all_tags( implode( ' ', array_unique( $software ) ) . ' ' . $s['title'] . ' ' . $s['summary'] . ' ' . get_post_meta( $post->ID, '_nk_short', true ) . ' ' . str_replace( '-', ' ', implode( ' ', $data ) ) . ' ' . implode( ' ', wp_list_pluck( array_intersect_key( $types, array_flip( $req ) ), 'label' ) ) ) );
		$badge    = array(
			'fixed'   => __( 'Fixed price', 'nkcoding' ),
			'deposit' => __( 'Diagnostic deposit', 'nkcoding' ),
			'quote'   => __( 'Free compatibility check', 'nkcoding' ),
		);

		$html  = '<li class="nk-card" data-category="' . esc_attr( $data['category'] ) . '" data-symptom="' . esc_attr( $data['symptom'] ) . '" data-marque="' . esc_attr( $data['marque'] ) . '" data-system="' . esc_attr( $data['system'] ) . '" data-requires="' . esc_attr( implode( ' ', $req ) ) . '" data-audience="' . esc_attr( $data['audience'] ) . '" data-search="' . esc_attr( $keywords ) . '">';
		$html .= '<a class="nk-card__link" href="' . esc_url( $s['url'] ) . '">';
		$html .= '<span class="nk-card__body">';
		if ( $cat ) {
			$html .= '<span class="nk-card__eyebrow">' . esc_html( $cat->name ) . '</span>';
		}
		$html .= '<span class="nk-card__title">' . esc_html( get_post_meta( $post->ID, '_nk_short', true ) ?: $s['title'] ) . '</span>';
		$html .= '<span class="nk-card__summary">' . esc_html( wp_trim_words( $s['summary'], 22 ) ) . '</span>';
		$html .= '<span class="nk-card__meta">';
		if ( null !== $s['price_from'] ) {
			$html .= '<span class="nk-card__price">' . esc_html( sprintf( /* translators: %s price */ __( 'From %s', 'nkcoding' ), nkc_money( $s['price_from'] ) ) ) . '</span>';
		}
		$html .= '<span class="nk-tag nk-tag--' . esc_attr( $s['booking'] ) . '">' . esc_html( $badge[ $s['booking'] ] ?? '' ) . '</span>';
		// Lead with the most important dependency, so "coding only" and "needs hardware" read differently at a glance.
		$lead = array_values( array_diff( $req, array( 'coding' ) ) )[0] ?? ( $req ? 'coding' : '' );
		if ( $lead ) {
			$html .= '<span class="nk-tag nk-tag--req nk-tag--' . esc_attr( $lead ) . '" title="' . esc_attr( $types[ $lead ]['desc'] ) . '">' . esc_html( $types[ $lead ]['short'] ) . '</span>';
		}
		if ( $marques && ! is_wp_error( $marques ) ) {
			$top   = array_filter( $marques, static fn( $m ) => 0 === $m->parent );
			$names = wp_list_pluck( $top ?: $marques, 'name' );
			$html .= '<span class="nk-card__marques">' . esc_html( implode( ' · ', array_slice( $names, 0, 4 ) ) . ( count( $names ) > 4 ? ' +' . ( count( $names ) - 4 ) : '' ) ) . '</span>';
		}
		$html .= '</span></span>';
		$html .= '<span class="nk-card__go" aria-hidden="true">→</span>';
		$html .= '</a></li>';
		return $html;
	}
}

/**
 * [nk_software] — marque → factory diagnostic software table, linked to each marque page.
 * Driven by the marque terms' "Factory software" field, so it stays in step with the marque pages.
 */
function nkc_software_table_html() {
	$terms = get_terms( array( 'taxonomy' => 'nk_marque', 'hide_empty' => false, 'parent' => 0, 'meta_key' => 'nk_order', 'orderby' => 'meta_value_num', 'order' => 'ASC' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}
	$html = '<div class="nk-software"><table class="nk-software__table"><thead><tr><th scope="col">' . esc_html__( 'Marque', 'nkcoding' ) . '</th><th scope="col">' . esc_html__( 'Factory software', 'nkcoding' ) . '</th></tr></thead><tbody>';
	foreach ( $terms as $t ) {
		$sw = nkc_term_software( $t );
		if ( ! $sw ) {
			continue;
		}
		$html .= '<tr><th scope="row"><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></th><td>' . esc_html( implode( ' · ', $sw ) ) . '</td></tr>';
	}
	$html .= '</tbody></table></div>';
	return $html;
}

function nkc_directory( $args = array() ) {
	echo NKC_Directory::render( $args ); // phpcs:ignore WordPress.Security.EscapeOutput
}
