<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SWM_Crypto {
	const PREFIX = 'swm1:';

	public function encrypt( $plaintext ) {
		$plaintext = (string) $plaintext;
		if ( '' === $plaintext ) {
			return '';
		}

		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return new WP_Error( 'swm_crypto_unavailable', __( 'OpenSSL is required to protect proxy credentials.', 'zaxmultispace' ) );
		}

		try {
			$iv = random_bytes( 12 );
		} catch ( Exception $exception ) {
			return new WP_Error( 'swm_random_unavailable', __( 'Secure random data could not be generated.', 'zaxmultispace' ) );
		}

		$tag        = '';
		$ciphertext = openssl_encrypt(
			$plaintext,
			'aes-256-gcm',
			$this->key(),
			OPENSSL_RAW_DATA,
			$iv,
			$tag,
			'zaxmultispace'
		);

		if ( false === $ciphertext ) {
			return new WP_Error( 'swm_encrypt_failed', __( 'The credential could not be encrypted.', 'zaxmultispace' ) );
		}

		return self::PREFIX . base64_encode( $iv . $tag . $ciphertext );
	}

	public function decrypt( $payload ) {
		$payload = (string) $payload;
		if ( '' === $payload ) {
			return '';
		}

		if ( 0 !== strpos( $payload, self::PREFIX ) || ! function_exists( 'openssl_decrypt' ) ) {
			return new WP_Error( 'swm_decrypt_failed', __( 'The encrypted credential is invalid.', 'zaxmultispace' ) );
		}

		$decoded = base64_decode( substr( $payload, strlen( self::PREFIX ) ), true );
		if ( false === $decoded || strlen( $decoded ) < 29 ) {
			return new WP_Error( 'swm_decrypt_failed', __( 'The encrypted credential is invalid.', 'zaxmultispace' ) );
		}

		$iv         = substr( $decoded, 0, 12 );
		$tag        = substr( $decoded, 12, 16 );
		$ciphertext = substr( $decoded, 28 );
		$plaintext  = openssl_decrypt(
			$ciphertext,
			'aes-256-gcm',
			$this->key(),
			OPENSSL_RAW_DATA,
			$iv,
			$tag,
			'zaxmultispace'
		);

		if ( false === $plaintext ) {
			return new WP_Error( 'swm_decrypt_failed', __( 'The encrypted credential could not be opened. Check that the WordPress salts have not changed.', 'zaxmultispace' ) );
		}

		return $plaintext;
	}

	private function key() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|zaxmultispace|v1', true );
	}
}