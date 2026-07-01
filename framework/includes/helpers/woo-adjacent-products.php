<?php
/**
 * @package    HaruTheme
 * @version    1.0.0
 * @author     Administrator <admin@harutheme.com>
 * @copyright  Copyright 2022, HaruTheme
*/

namespace HARU\Classes;

use WC_Product;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Haru_Adjacent_Products' ) ) :
	/**
	 * The WooCommerce Adjacent Products Class
	 */
	class Haru_Adjacent_Products {

		/**
		 * The current product ID.
		 *
		 * @var int|null
		 */
		private $current_product_id = null;

		/**
		 * Whether post should be in a same taxonomy term.
		 *
		 * @var bool
		 */
		private $in_same_term = false;

		/**
		 * List of excluded term IDs.
		 *
		 * @var string
		 */
		private $excluded_terms = '';

		/**
		 * Taxonomy slug.
		 *
		 * @var string
		 */
		private $taxonomy = 'product_cat';

		/**
		 * Whether to retrieve previous product.
		 *
		 * @var bool
		 */
		private $previous = false;

		/**
		 * Constructor.
		 */
		public function __construct( $in_same_term = false, $excluded_terms = '', $taxonomy = 'product_cat', $previous = false ) {
			$this->in_same_term   = $in_same_term;
			$this->excluded_terms = $excluded_terms;
			$this->taxonomy       = $taxonomy;
			$this->previous       = $previous;
		}

		/**
		 * Get adjacent product or circle back to the first/last valid product.
		 *
		 * @return WC_Product|false Product object if successful. False if no valid product is found.
		 */
		public function get_product() {
			global $post;

			if ( ! $post || $post->post_type !== 'product' ) {
	            return false;
	        }

	        $this->current_product_id = (int) $post->ID;

	        $args = [
	            'limit'      => 1,
	            'exclude'    => [ $this->current_product_id ],
	            'status'     => 'publish',
	            'visibility' => 'catalog',
	            'orderby'    => 'date',
	            'order'      => $this->previous ? 'DESC' : 'ASC',
	        ];

	        if ( $this->in_same_term ) {
	            $term_ids = wp_get_post_terms(
	                $this->current_product_id,
	                $this->taxonomy,
	                [ 'fields' => 'ids' ]
	            );

	            if ( ! empty( $term_ids ) && ! is_wp_error( $term_ids ) ) {
	                $args['tax_query'] = [[
	                    'taxonomy'         => $this->taxonomy,
	                    'field'            => 'term_id',
	                    'terms'            => [ reset( $term_ids ) ],
	                    'include_children' => false,
	                ]];
	            }
	        }

	        $products = wc_get_products(
	            apply_filters( 'haru_adjacent_product_query_args', $args, $this )
	        );

	        if ( ! empty( $products ) && $products[0] instanceof WC_Product ) {
	            return $products[0];
	        }

			return false;
		}

		/**
		 * Get adjacent post.
		 *
		 * @return WP_POST|false Post object if successful. False if no valid post is found.
		 */
		private function get_adjacent() {
			$direction = $this->previous ? 'previous' : 'next';

			add_filter( 'get_' . $direction . '_post_where', array( $this, 'filter_post_where' ) );

			$adjacent = get_adjacent_post( $this->in_same_term, $this->excluded_terms, $this->previous, $this->taxonomy );

			remove_filter( 'get_' . $direction . '_post_where', array( $this, 'filter_post_where' ) );

			return $adjacent;
		}

		/**
		 * @param string $where The `WHERE` clause in the SQL.
		 *
		 * @return WP_POST|false Post object if successful. False if no valid post is found.
		 */
		public function filter_post_where( $where ) {
			global $post;

			$new = get_post( $this->current_product_id );

			$where = str_replace( $post->post_date, $new->post_date, $where );

			return $where;
		}

		/**
		 * Query WooCommerce for either the first or last products.
		 *
		 * @return WC_Product|false Post object if successful. False if no valid post is found.
		 */
		private function query_wc() {
			global $post;

			$args = array(
				'limit'      => 2,
				'visibility' => 'catalog',
				'exclude'    => array( $post->ID ),
				'orderby'    => 'date',
				'status'     => 'publish',
			);

			if ( ! $this->previous ) {
				$args['order'] = 'ASC';
			}

			if ( $this->in_same_term ) {
				$terms = get_the_terms( $post->ID, $this->taxonomy );

				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					$args['category'] = wp_list_pluck( $terms, 'slug' );
				}
			}

			$products = wc_get_products( apply_filters( 'woodmart_woocommerce_adjacent_query_args', $args ) );

			// At least 2 results are required, otherwise previous/next will be the same.
			if ( ! empty( $products ) && count( $products ) >= 2 ) {
				return $products[0];
			}

			return false;
		}
	}

endif;