<?php
/**
 * Cliente HTTP para envio assinado ao worker (VPS).
 *
 * @package Gubo_Woo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Gubo_Woo_Http
 *
 * Envia payloads ao worker com assinatura HMAC-SHA256, para que o worker
 * verifique a autenticidade da requisição.
 */
class Gubo_Woo_Http {

	/**
	 * Envia um payload ao worker.
	 *
	 * @param string $endpoint Caminho relativo no worker (ex.: '/webhook').
	 * @param array  $payload  Dados a enviar.
	 * @return array {
	 *     Resultado do envio.
	 *
	 *     @type bool   $success Se a requisição retornou 2xx.
	 *     @type int    $code    Código HTTP (0 em erro de transporte).
	 *     @type string $message Mensagem de erro/resposta.
	 * }
	 */
	public static function post( $endpoint, array $payload ) {
		$base   = trim( (string) get_option( 'gubo_woo_worker_url' ) );
		$secret = (string) get_option( 'gubo_woo_shared_secret' );

		if ( '' === $base ) {
			return array(
				'success' => false,
				'code'    => 0,
				'message' => __( 'URL do worker não configurada.', 'gubo-woo' ),
			);
		}

		$url  = rtrim( $base, '/' ) . '/' . ltrim( $endpoint, '/' );
		$body = wp_json_encode( $payload );

		if ( false === $body ) {
			return array(
				'success' => false,
				'code'    => 0,
				'message' => __( 'Falha ao serializar o payload em JSON.', 'gubo-woo' ),
			);
		}

		$timestamp = (string) time();
		$signature = hash_hmac( 'sha256', $timestamp . '.' . $body, $secret );

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 20,
				'headers' => array(
					'Content-Type'      => 'application/json',
					'X-Gubo-Timestamp'  => $timestamp,
					'X-Gubo-Signature'  => 'sha256=' . $signature,
					'X-Gubo-Source'     => home_url(),
				),
				'body'    => $body,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'code'    => 0,
				'message' => $response->get_error_message(),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		return array(
			'success' => ( $code >= 200 && $code < 300 ),
			'code'    => $code,
			'message' => wp_remote_retrieve_body( $response ),
		);
	}
}
