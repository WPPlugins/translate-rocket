<?php
/**
 * DeepL translation provider.
 *
 * @package TranslateRocket
 */

namespace TranslateRocket\Providers;

defined( 'ABSPATH' ) || exit;

/**
 * DeepL API v2. Free keys (ending in ":fx") use the free endpoint.
 */
class DeepLProvider extends AbstractProvider {

	public function id(): string {
		return 'deepl';
	}

	public function label(): string {
		return 'DeepL';
	}

	public function translate( array $texts, string $source, string $target ): TranslationResult {
		$texts = array_values( $texts );
		if ( empty( $texts ) ) {
			return TranslationResult::ok( array() );
		}
		$key = $this->api_key();
		if ( '' === $key ) {
			return TranslationResult::fail( 'Missing DeepL API key.' );
		}

		$host  = ( ':fx' === substr( $key, -3 ) ) ? 'https://api-free.deepl.com' : 'https://api.deepl.com';
		$query = http_build_query(
			array(
				'source_lang' => strtoupper( substr( $source, 0, 2 ) ),
				'target_lang' => $this->deepl_target( $target ),
			)
		);
		foreach ( $texts as $text ) {
			$query .= '&text=' . rawurlencode( $text );
		}

		$result = $this->post(
			$host . '/v2/translate',
			array(
				'Authorization' => 'DeepL-Auth-Key ' . $key,
				'Content-Type'  => 'application/x-www-form-urlencoded',
			),
			$query
		);
		if ( isset( $result['error'] ) ) {
			return TranslationResult::fail( 'DeepL: ' . $result['error'] );
		}

		$data = json_decode( $result['body'] ?? '', true );
		if ( ! is_array( $data ) || empty( $data['translations'] ) ) {
			return TranslationResult::fail( 'DeepL: unexpected response.' );
		}

		$out = array();
		foreach ( $data['translations'] as $item ) {
			$out[] = (string) ( $item['text'] ?? '' );
		}
		if ( count( $out ) !== count( $texts ) ) {
			return TranslationResult::fail( 'DeepL: item count mismatch.' );
		}
		return TranslationResult::ok( $out );
	}

	/**
	 * Map our code to a DeepL target code.
	 */
	private function deepl_target( string $code ): string {
		$map = array(
			'en'    => 'EN-GB',
			'pt'    => 'PT-PT',
			'pt-br' => 'PT-BR',
			'zh'    => 'ZH',
		);
		$code = strtolower( $code );
		return $map[ $code ] ?? strtoupper( substr( $code, 0, 2 ) );
	}
}
