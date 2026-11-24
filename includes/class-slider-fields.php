<?php
/**
 * Поля слайдера на Главной.
 *
 * @package mks-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Регистрирует группу полей слайдера на Главной кодом.
 *
 * Ключи группы и полей совпадают с группой, ранее созданной в админке,
 * чтобы существующие значения метаданных остались привязаны к своим полям.
 */
class MKS_Core_Slider_Fields {

	/**
	 * Хуки.
	 */
	public static function init() {
		add_action( 'acf/init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Объявляет группу полей.
	 */
	public static function register() {
		acf_add_local_field_group(
			array(
				'key'                   => 'group_684fe37bce016',
				'title'                 => __( 'Слайдер на Главной', 'mks-core' ),
				'fields'                => array(
					array(
						'key'           => 'field_684fe37f49dc3',
						'label'         => __( 'Слайдер для Главной', 'mks-core' ),
						'name'          => 'front_page_slider',
						'type'          => 'repeater',
						'layout'        => 'block',
						'button_label'  => __( 'Добавить', 'mks-core' ),
						'rows_per_page' => 20,
						'sub_fields'    => array(
							array(
								'key'   => 'field_684fe3ac49dc4',
								'label' => __( 'Текст на слайде', 'mks-core' ),
								'name'  => 'slide_title',
								'type'  => 'text',
							),
							array(
								'key'   => 'field_684ff196c0f91',
								'label' => __( 'Дополнительный заголовок слайда', 'mks-core' ),
								'name'  => 'slide_suptitle',
								'type'  => 'text',
							),
							array(
								'key'           => 'field_684fe6456d6f3',
								'label'         => __( 'Изображение на слайде для десктопа', 'mks-core' ),
								'name'          => 'slide_image',
								'type'          => 'image',
								'return_format' => 'array',
								'preview_size'  => 'medium',
								'library'       => 'all',
								'wrapper'       => array(
									'width' => '33.33',
								),
							),
							array(
								'key'           => 'field_mks_slide_image_tablet',
								'label'         => __( 'Изображение для планшета', 'mks-core' ),
								'instructions'  => __( 'Необязательно. Если не заполнено, используется изображение на слайде для десктопа.', 'mks-core' ),
								'name'          => 'slide_image_tablet',
								'type'          => 'image',
								'return_format' => 'array',
								'preview_size'  => 'medium',
								'library'       => 'all',
								'wrapper'       => array(
									'width' => '33.33',
								),
							),
							array(
								'key'           => 'field_mks_slide_image_mobile',
								'label'         => __( 'Изображение для мобильного', 'mks-core' ),
								'instructions'  => __( 'Необязательно. Если не заполнено, используется изображение для планшета или изображение на слайде для десктопа.', 'mks-core' ),
								'name'          => 'slide_image_mobile',
								'type'          => 'image',
								'return_format' => 'array',
								'preview_size'  => 'medium',
								'library'       => 'all',
								'wrapper'       => array(
									'width' => '33.33',
								),
							),
							array(
								'key'     => 'field_684febfb06a9a',
								'label'   => __( 'Текст на кнопке', 'mks-core' ),
								'name'    => 'slide_button_text',
								'type'    => 'text',
								'wrapper' => array(
									'width' => '50',
								),
							),
							array(
								'key'          => 'field_684fec1306a9b',
								'label'        => __( 'Ссылка слайда', 'mks-core' ),
								'instructions' => __( 'Ссылка для перехода по клику на весь слайд и на кнопку.', 'mks-core' ),
								'name'         => 'slide_button_url',
								'type'         => 'text',
								'wrapper'      => array(
									'width' => '50',
								),
							),
							array(
								'key'           => 'field_mks_slide_button_color',
								'label'         => __( 'Цвет кнопки', 'mks-core' ),
								'instructions'  => __( 'Необязательно. Если не заполнено, используется цвет по умолчанию.', 'mks-core' ),
								'name'          => 'slide_button_color',
								'type'          => 'color_picker',
								'return_format' => 'string',
								'wrapper'       => array(
									'width' => '50',
								),
							),
							array(
								'key'           => 'field_mks_slide_button_hover_color',
								'label'         => __( 'Цвет кнопки по наведению', 'mks-core' ),
								'instructions'  => __( 'Необязательно. Если не заполнено, используется цвет по умолчанию.', 'mks-core' ),
								'name'          => 'slide_button_hover_color',
								'type'          => 'color_picker',
								'return_format' => 'string',
								'wrapper'       => array(
									'width' => '50',
								),
							),
							array(
								'key'           => 'field_684fe3f849dc5',
								'label'         => __( 'Фоновое изображение слайда для десктопа', 'mks-core' ),
								'name'          => 'slide_back_image',
								'type'          => 'image',
								'return_format' => 'array',
								'preview_size'  => 'medium',
								'library'       => 'all',
								'wrapper'       => array(
									'width' => '33.33',
								),
							),
							array(
								'key'           => 'field_mks_slide_back_image_tablet',
								'label'         => __( 'Фоновое изображение для планшета', 'mks-core' ),
								'instructions'  => __( 'Необязательно. Если не заполнено, используется фоновое изображение слайда для десктопа.', 'mks-core' ),
								'name'          => 'slide_back_image_tablet',
								'type'          => 'image',
								'return_format' => 'array',
								'preview_size'  => 'medium',
								'library'       => 'all',
								'wrapper'       => array(
									'width' => '33.33',
								),
							),
							array(
								'key'           => 'field_mks_slide_back_image_mobile',
								'label'         => __( 'Фоновое изображение для мобильного', 'mks-core' ),
								'instructions'  => __( 'Необязательно. Если не заполнено, используется фоновое изображение для планшета или фоновое изображение слайда для десктопа.', 'mks-core' ),
								'name'          => 'slide_back_image_mobile',
								'type'          => 'image',
								'return_format' => 'array',
								'preview_size'  => 'medium',
								'library'       => 'all',
								'wrapper'       => array(
									'width' => '33.33',
								),
							),
							array(
								'key'           => 'field_684fe44549dc6',
								'label'         => __( 'Цвет фона (если не назначено изображение слайда)', 'mks-core' ),
								'name'          => 'slide_back_color',
								'type'          => 'color_picker',
								'return_format' => 'string',
								'wrapper'       => array(
									'width' => '50',
								),
							),
							array(
								'key'           => 'field_mks_slide_back_image_size',
								'label'         => __( 'Заполнение фоновым изображением', 'mks-core' ),
								'name'          => 'slide_back_image_size',
								'type'          => 'select',
								'choices'       => array(
									'contain'   => __( 'Вместить полностью, без обрезки', 'mks-core' ),
									'cover'     => __( 'Заполнить блок с обрезкой по краям', 'mks-core' ),
									'100% 100%' => __( 'Растянуть на весь блок', 'mks-core' ),
								),
								'default_value' => 'contain',
								'return_format' => 'value',
								'wrapper'       => array(
									'width' => '50',
								),
							),
						),
					),
				),
				'location'              => array(
					array(
						array(
							'param'    => 'page',
							'operator' => '==',
							'value'    => '317828',
						),
					),
				),
				'position'              => 'acf_after_title',
				'style'                 => 'default',
				'label_placement'       => 'top',
				'instruction_placement' => 'label',
				'show_in_rest'          => 0,
			)
		);
	}
}
