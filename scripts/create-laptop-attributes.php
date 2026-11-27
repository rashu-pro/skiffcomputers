<?php
/**
 * Creates the laptop filter attributes and their values. Safe to run again: existing
 * attributes and values are kept, only missing ones are added.
 *
 *   Processor Type   (new)       Intel, AMD, Apple, …
 *   Processor Model  (extended)  adds Celeron, Pentium, Core Ultra, Apple M1–M4, Snapdragon X
 *   Generation       (extended)  adds Intel 13th/14th Gen, Ryzen 5000–8000 Series
 *   RAM              (new)       4GB … 64GB
 *   Storage          (new)       128GB SSD … 2TB SSD, HDD, eMMC
 *
 * Then puts them first in WooCommerce → Shop Filters (Brand, Processor Type, Processor Model,
 * Generation, RAM, Storage), keeping any other saved filter settings.
 *
 * Run:  wp eval-file scripts/create-laptop-attributes.php
 *   or  php scripts/create-laptop-attributes.php   (local, loads WordPress itself)
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	if ( 'cli' !== PHP_SAPI ) {
		exit;
	}
	$_SERVER['HTTP_HOST']      = $_SERVER['HTTP_HOST'] ?? 'skiffcomputers.test';
	$_SERVER['REQUEST_SCHEME'] = $_SERVER['REQUEST_SCHEME'] ?? 'http';
	require dirname( __DIR__ ) . '/wp-load.php';
}

$skiff_attributes = array(
	'processor-type'  => array(
		'label' => 'Processor Type',
		'terms' => array( 'Intel', 'AMD', 'Apple', 'Qualcomm Snapdragon', 'MediaTek' ),
	),
	'processor-model' => array(
		'label' => 'Processor Model',
		'terms' => array(
			'Intel Celeron',
			'Intel Pentium',
			'Intel Core i3',
			'Intel Core i5',
			'Intel Core i7',
			'Intel Core i9',
			'Intel Core 3',
			'Intel Core 5',
			'Intel Core 7',
			'Intel Core Ultra 5',
			'Intel Core Ultra 7',
			'Intel Core Ultra 9',
			'AMD Ryzen 3',
			'AMD Ryzen 5',
			'AMD Ryzen 7',
			'AMD Ryzen 9',
			'AMD Ryzen AI',
			'Apple M1',
			'Apple M2',
			'Apple M3',
			'Apple M4',
			'Snapdragon X Elite',
			'Snapdragon X Plus',
		),
	),
	'generation'      => array(
		'label' => 'Generation',
		'terms' => array(
			'Intel 8th Gen',
			'Intel 9th Gen',
			'Intel 10th Gen',
			'Intel 11th Gen',
			'Intel 12th Gen',
			'Intel 13th Gen',
			'Intel 14th Gen',
			'Intel Core Ultra Series 1',
			'Intel Core Ultra Series 2',
			'Ryzen 3000 Series',
			'Ryzen 4000 Series',
			'Ryzen 5000 Series',
			'Ryzen 7000 Series',
			'Ryzen 8000 Series',
		),
	),
	'ram'             => array(
		'label' => 'RAM',
		'terms' => array( '4GB', '8GB', '12GB', '16GB', '24GB', '32GB', '64GB' ),
	),
	'storage'         => array(
		'label' => 'Storage',
		'terms' => array( '64GB eMMC', '128GB eMMC', '128GB SSD', '256GB SSD', '512GB SSD', '1TB SSD', '2TB SSD', '500GB HDD', '1TB HDD', '1TB HDD + 256GB SSD' ),
	),
);

$skiff_existing = array();
foreach ( wc_get_attribute_taxonomies() as $skiff_attr ) {
	$skiff_existing[ $skiff_attr->attribute_name ] = (int) $skiff_attr->attribute_id;
}

foreach ( $skiff_attributes as $skiff_slug => $skiff_def ) {
	$skiff_taxonomy = wc_attribute_taxonomy_name( $skiff_slug );

	if ( isset( $skiff_existing[ $skiff_slug ] ) ) {
		echo "= {$skiff_def['label']} ({$skiff_taxonomy}) exists\n";
	} else {
		$skiff_id = wc_create_attribute(
			array(
				'name'         => $skiff_def['label'],
				'slug'         => $skiff_slug,
				'type'         => 'select',
				'order_by'     => 'menu_order', // Values in the order listed above.
				'has_archives' => false,
			)
		);
		if ( is_wp_error( $skiff_id ) ) {
			echo "! {$skiff_def['label']}: " . $skiff_id->get_error_message() . "\n";
			continue;
		}
		echo "+ {$skiff_def['label']} ({$skiff_taxonomy}) created\n";
	}

	// The taxonomy is only registered on the next request; register it now to add values.
	if ( ! taxonomy_exists( $skiff_taxonomy ) ) {
		register_taxonomy( $skiff_taxonomy, array( 'product' ), array( 'hierarchical' => false ) );
	}

	$skiff_added = array();
	foreach ( $skiff_def['terms'] as $skiff_pos => $skiff_name ) {
		$skiff_term = get_term_by( 'name', $skiff_name, $skiff_taxonomy );
		if ( ! $skiff_term ) {
			$skiff_new = wp_insert_term( $skiff_name, $skiff_taxonomy );
			if ( is_wp_error( $skiff_new ) ) {
				echo "  ! {$skiff_name}: " . $skiff_new->get_error_message() . "\n";
				continue;
			}
			$skiff_term_id = (int) $skiff_new['term_id'];
			$skiff_added[] = $skiff_name;
		} else {
			$skiff_term_id = (int) $skiff_term->term_id;
		}
		update_term_meta( $skiff_term_id, 'order', $skiff_pos ); // WooCommerce's custom value order.
	}
	echo '  ' . ( $skiff_added ? 'added: ' . implode( ', ', $skiff_added ) : 'no new values' ) . "\n";
}

// Shop Filters: these first, after Brand; other saved settings stay as they are.
$skiff_option = get_option( 'skiff_attr_filters', array() );
$skiff_option = is_array( $skiff_option ) ? $skiff_option : array();
$skiff_order  = array( 'pa_brand', 'pa_processor-type', 'pa_processor-model', 'pa_generation', 'pa_ram', 'pa_storage' );
foreach ( $skiff_order as $skiff_pos => $skiff_taxonomy ) {
	$skiff_option[ $skiff_taxonomy ] = array(
		'show'  => isset( $skiff_option[ $skiff_taxonomy ] ) ? (bool) $skiff_option[ $skiff_taxonomy ]['show'] : true,
		'open'  => isset( $skiff_option[ $skiff_taxonomy ] ) ? (bool) $skiff_option[ $skiff_taxonomy ]['open'] : true,
		'order' => $skiff_pos + 1, // 1–6: ahead of the admin's own numbers (10, 20, …).
	);
}
update_option( 'skiff_attr_filters', $skiff_option );
delete_transient( 'wc_attribute_taxonomies' );
echo "Shop Filters order: " . implode( ', ', $skiff_order ) . "\n";
