<?php
/**
 * Workflow execution result.
 *
 * @package DigitalProductsProAutomation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalize workflow execution results returned by n8n.
 */
final class DPPA_Workflow_Result {

	/**
	 * Supported result schema version.
	 */
	private const SCHEMA_VERSION = '1.0';

	/**
	 * Supported result types.
	 *
	 * @var string[]
	 */
	private const RESULT_TYPES = array(
		'data',
		'report',
		'download',
		'redirect',
	);

	/**
	 * Normalize an n8n workflow response.
	 *
	 * @param array<string, mixed> $response Workflow response.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function normalize( $response ) {
		if ( ! is_array( $response ) ) {
			return new WP_Error(
				'dppa_invalid_workflow_result',
				__(
					'The workflow returned an invalid result.',
					'digital-products-pro-automation'
				)
			);
		}

		if ( empty( $response['success'] ) ) {
			$message = isset( $response['message'] )
				? sanitize_text_field( (string) $response['message'] )
				: __(
					'The workflow reported a failure.',
					'digital-products-pro-automation'
				);

			return new WP_Error(
				'dppa_workflow_failed',
				$message
			);
		}

		$schema_version = isset( $response['result_schema_version'] )
			? sanitize_text_field(
				(string) $response['result_schema_version']
			)
			: '';

		if ( self::SCHEMA_VERSION !== $schema_version ) {
			return new WP_Error(
				'dppa_unsupported_result_schema',
				sprintf(
					/* translators: %s: workflow result schema version. */
					__(
						'Unsupported workflow result schema version: %s.',
						'digital-products-pro-automation'
					),
					$schema_version
				)
			);
		}

		$result = isset( $response['result'] ) &&
			is_array( $response['result'] )
			? $response['result']
			: array();

		$type = isset( $result['type'] )
			? sanitize_key( (string) $result['type'] )
			: 'data';

		if ( ! in_array( $type, self::RESULT_TYPES, true ) ) {
			return new WP_Error(
				'dppa_unsupported_result_type',
				sprintf(
					/* translators: %s: workflow result type. */
					__(
						'Unsupported workflow result type: %s.',
						'digital-products-pro-automation'
					),
					$type
				)
			);
		}

		return array(
			'success' => true,
			'message' => isset( $response['message'] )
				? sanitize_text_field(
					(string) $response['message']
				)
				: __(
					'Workflow completed successfully.',
					'digital-products-pro-automation'
				),
			'version' => $schema_version,
			'result'  => array(
				'type'    => $type,
				'title'   => isset( $result['title'] )
					? sanitize_text_field(
						(string) $result['title']
					)
					: '',
				'summary' => isset( $result['summary'] )
					? sanitize_textarea_field(
						(string) $result['summary']
					)
					: '',
				'data'    => isset( $result['data'] ) &&
					is_array( $result['data'] )
					? $result['data']
					: array(),
				'links'   => self::normalize_links(
					$result['links'] ?? array()
				),
			),
		);
	}

	/**
	 * Normalize result links.
	 *
	 * @param mixed $links Raw links.
	 * @return array<int, array<string, string>>
	 */
	private static function normalize_links( $links ) {
		if ( ! is_array( $links ) ) {
			return array();
		}

		$normalized = array();

		foreach ( $links as $link ) {
			if ( ! is_array( $link ) ) {
				continue;
			}

			$label = isset( $link['label'] )
				? sanitize_text_field( (string) $link['label'] )
				: '';

			$url = isset( $link['url'] )
				? esc_url_raw( (string) $link['url'] )
				: '';

			if ( '' === $label || '' === $url ) {
				continue;
			}

			$normalized[] = array(
				'label' => $label,
				'url'   => $url,
			);
		}

		return $normalized;
	}
}
