<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
echo esc_html( wp_strip_all_tags( $email_content ) ) . "\n\n";

if ( ! empty( $additional_content ) ) {
	echo esc_html( wp_strip_all_tags( $additional_content ) ) . "\n\n";
}

echo "----------------------------------------\n\n";
