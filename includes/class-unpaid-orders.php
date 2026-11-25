<?php
/**
 * Автоотмена неоплаченных заказов, созданных через REST API.
 *
 * @package mks-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Расширяет автоотмену WooCommerce на заказы, пришедшие через REST API.
 *
 * Ядро WooCommerce отменяет неоплаченные заказы только с created_via
 * 'checkout' и 'store-api'. Заказы интеграций (например, Росмедлиб)
 * создаются через REST API и висят в «Ожидании оплаты» до ручной отмены.
 */
class MKS_Core_Unpaid_Orders {

	/** Способы оплаты, при которых заказ неоплачен по своей природе. */
	const OFFLINE_PAYMENT_METHODS = array( 'cod', 'bacs', 'cheque' );

	/** Опция-переключатель: заглушить письма ровно на один прогон автоотмены. */
	const MUTE_ONCE_OPTION = 'mks_unpaid_cancel_mute_once';

	/**
	 * Подключает фильтр автоотмены и мьют писем об отмене.
	 */
	public static function init() {
		add_action( 'woocommerce_cancel_unpaid_orders', array( __CLASS__, 'mute_cancelled_order_email' ), 1 );
		add_filter( 'woocommerce_cancel_unpaid_order', array( __CLASS__, 'allow_rest_api_orders' ), 10, 2 );
	}

	/**
	 * Отключает письмо «Заказ отменён» на время одного прогона автоотмены.
	 *
	 * Иначе за один запуск уходит письмо по каждому отменённому заказу.
	 * Флаг снимается сразу, поэтому следующие прогоны отправляют письма как обычно.
	 */
	public static function mute_cancelled_order_email() {
		if ( ! get_option( self::MUTE_ONCE_OPTION ) ) {
			return;
		}

		delete_option( self::MUTE_ONCE_OPTION );

		add_filter( 'woocommerce_email_enabled_cancelled_order', '__return_false' );
	}

	/**
	 * Разрешает автоотмену для заказов, созданных через REST API.
	 *
	 * Заказы с оплатой при получении не отменяются: они неоплаченны по условиям.
	 *
	 * @param bool     $should_cancel Отменять ли заказ по правилам WooCommerce.
	 * @param WC_Order $order         Заказ.
	 * @return bool
	 */
	public static function allow_rest_api_orders( $should_cancel, $order ) {
		if ( 'rest-api' !== $order->get_created_via() ) {
			return $should_cancel;
		}

		return ! in_array( $order->get_payment_method(), self::OFFLINE_PAYMENT_METHODS, true );
	}
}
