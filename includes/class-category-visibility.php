<?php
/**
 * Скрытие товарных категорий из каталога.
 *
 * Категория помечается term meta и не удаляется: её можно вернуть в любой момент.
 * Скрываются также все подкатегории и ссылки на них на страницах товаров.
 *
 * @package mks-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Флаг видимости товарных категорий и фильтрация витрины.
 */
class MKS_Core_Category_Visibility {

	const META_KEY = '_mks_hidden';
	const NONCE    = 'mks_visibility_nonce';

	/**
	 * Скрытые ID с потомками, вычисляются один раз за запрос.
	 *
	 * @var int[]|null
	 */
	private static $hidden = null;

	/**
	 * Хуки.
	 */
	public static function init() {
		add_action( 'product_cat_add_form_fields', array( __CLASS__, 'render_add_field' ) );
		add_action( 'product_cat_edit_form_fields', array( __CLASS__, 'render_edit_field' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'save' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'save' ) );

		add_filter( 'manage_edit-product_cat_columns', array( __CLASS__, 'add_column' ) );
		add_filter( 'manage_product_cat_custom_column', array( __CLASS__, 'render_column' ), 10, 3 );

		add_filter( 'bulk_actions-edit-product_cat', array( __CLASS__, 'add_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-product_cat', array( __CLASS__, 'handle_bulk_actions' ), 10, 3 );
		add_action( 'admin_notices', array( __CLASS__, 'bulk_notice' ) );

		add_filter( 'woocommerce_product_subcategories_args', array( __CLASS__, 'exclude_hidden' ), 20 );
		add_filter( 'woocommerce_product_categories_widget_args', array( __CLASS__, 'exclude_hidden' ), 20 );
		add_filter( 'woocommerce_product_categories_widget_dropdown_args', array( __CLASS__, 'exclude_hidden' ), 20 );
		add_filter( 'woocommerce_product_categories', array( __CLASS__, 'filter_category_list' ) );

		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'filter_menu_items' ) );
		add_filter( 'term_links-product_cat', array( __CLASS__, 'filter_term_links' ), 9 );
		add_filter( 'wpseo_breadcrumb_links', array( __CLASS__, 'filter_breadcrumbs' ), 20 );
		add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', array( __CLASS__, 'exclude_from_sitemap' ) );

		add_action( 'template_redirect', array( __CLASS__, 'block_archive' ) );
	}

	/**
	 * Скрытые ID категорий вместе со всеми потомками.
	 *
	 * @return int[]
	 */
	public static function hidden_ids() {
		if ( null !== self::$hidden ) {
			return self::$hidden;
		}

		self::$hidden = array();

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return self::$hidden;
		}

		update_termmeta_cache( wp_list_pluck( $terms, 'term_id' ) );

		$children = array();
		$hidden   = array();
		foreach ( $terms as $term ) {
			$children[ (int) $term->parent ][] = (int) $term->term_id;
			if ( '1' === (string) get_term_meta( $term->term_id, self::META_KEY, true ) ) {
				$hidden[ (int) $term->term_id ] = true;
			}
		}

		if ( ! $hidden ) {
			return self::$hidden;
		}

		$queue = array_keys( $hidden );
		while ( $queue ) {
			$parent = array_pop( $queue );
			if ( empty( $children[ $parent ] ) ) {
				continue;
			}
			foreach ( $children[ $parent ] as $child ) {
				if ( ! isset( $hidden[ $child ] ) ) {
					$hidden[ $child ] = true;
					$queue[]          = $child;
				}
			}
		}

		self::$hidden = array_keys( $hidden );

		return self::$hidden;
	}

	/**
	 * Скрыта ли категория.
	 *
	 * @param int $term_id ID термина.
	 * @return bool
	 */
	public static function is_hidden( $term_id ) {
		return in_array( (int) $term_id, self::hidden_ids(), true );
	}

	/**
	 * Чекбокс на форме добавления категории.
	 */
	public static function render_add_field() {
		wp_nonce_field( 'mks_category_visibility', self::NONCE );
		?>
		<div class="form-field">
			<label for="mks_hidden">
				<input type="checkbox" name="mks_hidden" id="mks_hidden" value="1" />
				<?php esc_html_e( 'Скрыть из каталога', 'mks-core' ); ?>
			</label>
			<p><?php esc_html_e( 'Категория и её подкатегории не показываются в каталоге и на страницах товаров. Сама категория и её товары остаются на сайте.', 'mks-core' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Чекбокс на форме редактирования категории.
	 *
	 * @param WP_Term $term Редактируемый термин.
	 */
	public static function render_edit_field( $term ) {
		$hidden = '1' === (string) get_term_meta( $term->term_id, self::META_KEY, true );
		?>
		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Каталог', 'mks-core' ); ?></th>
			<td>
				<?php wp_nonce_field( 'mks_category_visibility', self::NONCE ); ?>
				<label for="mks_hidden">
					<input type="checkbox" name="mks_hidden" id="mks_hidden" value="1" <?php checked( $hidden ); ?> />
					<?php esc_html_e( 'Скрыть категорию из каталога', 'mks-core' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Скрываются также все подкатегории и ссылки на них на страницах товаров. Прямой адрес архива отдаёт 404.', 'mks-core' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Сохраняет флаг при добавлении и редактировании категории.
	 *
	 * Быстрое редактирование не содержит поля, поэтому его запросы пропускаются.
	 *
	 * @param int $term_id ID термина.
	 */
	public static function save( $term_id ) {
		if ( ! isset( $_POST[ self::NONCE ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), 'mks_category_visibility' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}

		if ( ! empty( $_POST['mks_hidden'] ) ) {
			update_term_meta( $term_id, self::META_KEY, 1 );
		} else {
			delete_term_meta( $term_id, self::META_KEY );
		}

		self::flush_caches();
	}

	/**
	 * Колонка статуса в списке категорий.
	 *
	 * @param array $columns Колонки.
	 * @return array
	 */
	public static function add_column( $columns ) {
		$result = array();
		foreach ( $columns as $key => $label ) {
			$result[ $key ] = $label;
			if ( 'name' === $key ) {
				$result['mks_visibility'] = __( 'Каталог', 'mks-core' );
			}
		}

		return $result;
	}

	/**
	 * Значение колонки статуса.
	 *
	 * @param string $content     Содержимое колонки.
	 * @param string $column_name Имя колонки.
	 * @param int    $term_id     ID термина.
	 * @return string
	 */
	public static function render_column( $content, $column_name, $term_id ) {
		if ( 'mks_visibility' !== $column_name ) {
			return $content;
		}

		if ( self::is_hidden( $term_id ) ) {
			return '<span style="color:#b32d2e;">' . esc_html__( 'Скрыта', 'mks-core' ) . '</span>';
		}

		return esc_html__( 'Видна', 'mks-core' );
	}

	/**
	 * Массовые действия.
	 *
	 * @param array $actions Действия.
	 * @return array
	 */
	public static function add_bulk_actions( $actions ) {
		$actions['mks_hide'] = __( 'Скрыть из каталога', 'mks-core' );
		$actions['mks_show'] = __( 'Показать в каталоге', 'mks-core' );

		return $actions;
	}

	/**
	 * Обрабатывает массовые действия.
	 *
	 * @param string $redirect_to Адрес возврата.
	 * @param string $action      Действие.
	 * @param array  $term_ids    Выбранные термины.
	 * @return string
	 */
	public static function handle_bulk_actions( $redirect_to, $action, $term_ids ) {
		if ( 'mks_hide' !== $action && 'mks_show' !== $action ) {
			return $redirect_to;
		}
		if ( ! current_user_can( 'manage_product_terms' ) ) {
			return $redirect_to;
		}

		$count = 0;
		foreach ( $term_ids as $term_id ) {
			if ( 'mks_hide' === $action ) {
				update_term_meta( (int) $term_id, self::META_KEY, 1 );
			} else {
				delete_term_meta( (int) $term_id, self::META_KEY );
			}
			++$count;
		}

		self::flush_caches();

		if ( ! $redirect_to ) {
			$redirect_to = admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' );
		}

		return add_query_arg( 'mks_toggled', $count, $redirect_to );
	}

	/**
	 * Уведомление после массового действия.
	 */
	public static function bulk_notice() {
		if ( ! isset( $_GET['mks_toggled'] ) ) {
			return;
		}

		$count = absint( $_GET['mks_toggled'] );
		if ( ! $count ) {
			return;
		}

		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %d: number of categories. */
					__( 'Обновлено категорий: %d.', 'mks-core' ),
					$count
				)
			)
		);
	}

	/**
	 * Добавляет скрытые категории в exclude выборки терминов.
	 *
	 * Работает после фильтров темы, чтобы не затереть исключение «Без категории».
	 *
	 * @param array $args Аргументы get_terms.
	 * @return array
	 */
	public static function exclude_hidden( $args ) {
		$hidden = self::hidden_ids();
		if ( ! $hidden ) {
			return $args;
		}

		$exclude = array();
		if ( isset( $args['exclude'] ) ) {
			$exclude = is_array( $args['exclude'] ) ? $args['exclude'] : explode( ',', (string) $args['exclude'] );
		}
		$exclude = array_filter( array_map( 'absint', $exclude ) );

		$args['exclude'] = array_values( array_unique( array_merge( $exclude, $hidden ) ) );

		return $args;
	}

	/**
	 * Убирает скрытые категории из шорткода [product_categories].
	 *
	 * @param array $terms Термины.
	 * @return array
	 */
	public static function filter_category_list( $terms ) {
		$hidden = self::hidden_ids();
		if ( ! $hidden || ! is_array( $terms ) ) {
			return $terms;
		}

		foreach ( $terms as $key => $term ) {
			if ( $term instanceof WP_Term && in_array( (int) $term->term_id, $hidden, true ) ) {
				unset( $terms[ $key ] );
			}
		}

		return $terms;
	}

	/**
	 * Убирает пункты меню скрытых категорий вместе с их подпунктами.
	 *
	 * @param array $items Пункты меню.
	 * @return array
	 */
	public static function filter_menu_items( $items ) {
		$hidden = self::hidden_ids();
		if ( ! $hidden ) {
			return $items;
		}

		$removed = array();
		foreach ( $items as $item ) {
			if ( 'product_cat' === $item->object && in_array( (int) $item->object_id, $hidden, true ) ) {
				$removed[ $item->ID ] = true;
			}
		}

		if ( ! $removed ) {
			return $items;
		}

		do {
			$added = false;
			foreach ( $items as $item ) {
				if ( ! isset( $removed[ $item->ID ] ) && isset( $removed[ $item->menu_item_parent ] ) ) {
					$removed[ $item->ID ] = true;
					$added                = true;
				}
			}
		} while ( $added );

		foreach ( $items as $key => $item ) {
			if ( isset( $removed[ $item->ID ] ) ) {
				unset( $items[ $key ] );
			}
		}

		return array_values( $items );
	}

	/**
	 * Убирает ссылки скрытых категорий из списка категорий товара.
	 *
	 * @param array $links Ссылки терминов.
	 * @return array
	 */
	public static function filter_term_links( $links ) {
		$hidden = self::hidden_ids();
		if ( ! $hidden || ! is_array( $links ) ) {
			return $links;
		}

		$needles = array();
		foreach ( $hidden as $term_id ) {
			$url = get_term_link( (int) $term_id, 'product_cat' );
			if ( ! is_wp_error( $url ) ) {
				$needles[] = 'href="' . esc_url( $url ) . '"';
			}
		}

		if ( ! $needles ) {
			return $links;
		}

		foreach ( $links as $key => $link ) {
			foreach ( $needles as $needle ) {
				if ( false !== strpos( $link, $needle ) ) {
					unset( $links[ $key ] );
					break;
				}
			}
		}

		return $links;
	}

	/**
	 * Убирает крошки скрытых категорий.
	 *
	 * @param array $links Крошки.
	 * @return array
	 */
	public static function filter_breadcrumbs( $links ) {
		$hidden = self::hidden_ids();
		if ( ! $hidden || ! is_array( $links ) ) {
			return $links;
		}

		$urls = array();
		foreach ( $hidden as $term_id ) {
			$url = get_term_link( (int) $term_id, 'product_cat' );
			if ( ! is_wp_error( $url ) ) {
				$urls[] = untrailingslashit( $url );
			}
		}

		if ( ! $urls ) {
			return $links;
		}

		foreach ( $links as $key => $link ) {
			if ( isset( $link['url'] ) && in_array( untrailingslashit( $link['url'] ), $urls, true ) ) {
				unset( $links[ $key ] );
			}
		}

		return array_values( $links );
	}

	/**
	 * Исключает скрытые категории из карты сайта Yoast.
	 *
	 * @param array $term_ids ID исключённых терминов.
	 * @return array
	 */
	public static function exclude_from_sitemap( $term_ids ) {
		return array_merge( (array) $term_ids, self::hidden_ids() );
	}

	/**
	 * Отдаёт 404 на архиве скрытой категории.
	 */
	public static function block_archive() {
		if ( is_admin() || ! is_product_category() ) {
			return;
		}

		$term = get_queried_object();
		if ( ! $term instanceof WP_Term || ! self::is_hidden( $term->term_id ) ) {
			return;
		}

		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * Сбрасывает вычисленный список и страничный кэш.
	 */
	private static function flush_caches() {
		self::$hidden = null;

		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
	}
}
