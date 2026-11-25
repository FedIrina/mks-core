<?php
/**
 * Действия с заказом: повторная отправка письма «Выполненный заказ».
 *
 * @package mks-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Добавляет в «Действия с заказом» пункт повторной отправки письма о выполнении.
 */
class MKS_Core_Order_Emails {

	/** Ключ действия в списке «Действия с заказом». */
	const ACTION_RESEND_COMPLETED = 'mks_resend_completed_order_email';

	/**
	 * Подключается к списку и обработчику действий с заказом.
	 */
	public static function init() {
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'add_resend_completed_action' ), 10, 2 );
		add_action( 'woocommerce_order_action_' . self::ACTION_RESEND_COMPLETED, array( __CLASS__, 'resend_completed_email' ) );
	}

	/**
	 * Пункт доступен только у выполненных заказов.
	 *
	 * @param array         $actions Действия с заказом.
	 * @param WC_Order|null $order   Заказ.
	 * @return array
	 */
	public static function add_resend_completed_action( $actions, $order = null ) {
		if ( $order instanceof WC_Order && $order->has_status( 'completed' ) ) {
			$actions[ self::ACTION_RESEND_COMPLETED ] = __( 'Повторно отправить письмо «Выполненный заказ»', 'mks-core' );
		}

		return $actions;
	}

	/**
	 * Повторно отправляет покупателю письмо «Выполненный заказ».
	 *
	 * @param WC_Order $order Заказ.
	 * @return void
	 */
	public static function resend_completed_email( $order ) {
		WC()->mailer()->emails['WC_Email_Customer_Completed_Order']->trigger( $order->get_id(), $order );
	}
}
