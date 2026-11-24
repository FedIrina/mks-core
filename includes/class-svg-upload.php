<?php
/**
 * Загрузка SVG в медиатеку.
 *
 * @package mks-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Разрешает администраторам загружать SVG-файлы.
 *
 * SVG может содержать скрипты, поэтому право на загрузку ограничено
 * пользователями с доступом к настройкам сайта.
 */
class MKS_Core_Svg_Upload {

	/**
	 * Хуки.
	 */
	public static function init() {
		add_filter( 'upload_mimes', array( __CLASS__, 'allow_svg' ) );
		add_filter( 'wp_check_filetype_and_ext', array( __CLASS__, 'fix_filetype' ), 10, 4 );
	}

	/**
	 * Добавляет SVG в список разрешённых типов файлов.
	 *
	 * @param array $mimes Разрешённые типы.
	 * @return array
	 */
	public static function allow_svg( $mimes ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $mimes;
		}

		$mimes['svg'] = 'image/svg+xml';

		return $mimes;
	}

	/**
	 * Определяет тип SVG-файла: ядро не распознаёт его как изображение.
	 *
	 * @param array  $data     Результат проверки типа файла.
	 * @param string $file     Путь к загруженному файлу.
	 * @param string $filename Имя файла.
	 * @param array  $mimes    Разрешённые типы.
	 * @return array
	 */
	public static function fix_filetype( $data, $file, $filename, $mimes ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $data;
		}

		if ( 'svg' !== strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) {
			return $data;
		}

		$data['ext']  = 'svg';
		$data['type'] = 'image/svg+xml';

		return $data;
	}
}
