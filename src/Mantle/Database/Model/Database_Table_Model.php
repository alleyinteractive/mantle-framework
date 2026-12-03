<?php
/**
 * Database_Table_Model class file
 *
 * @package Mantle
 */

namespace Mantle\Database\Model;

use InvalidArgumentException;
use Mantle\Contracts\Database\Updatable;
use Mantle\Database\Attributes\Query_Builder;
use Mantle\Database\Attributes\Table;
use Mantle\Database\Query\Database_Query_Builder;
use Mantle\Support\Reflector;
use Mantle\Support\Str;

use function Mantle\Support\Helpers\class_basename;

/**
 * Database Table Model
 *
 * A model to represent items in a database table. Ideally models in Mantle will
 * represent posts/terms/users/etc. but there may be cases where you need
 * to represent a custom table in the database. This class provides a base for
 * such models, allowing you to define the table name and handle basic CRUD
 * operations.
 */
#[Query_Builder( Database_Query_Builder::class )]
abstract class Database_Table_Model extends Model implements Updatable {
	/**
	 * The table name for the model from its Table attribute, without the site's table prefix.
	 *
	 * Without the attribute, the name is inferred from the class name.
	 */
	public static function get_table_name(): string {
		return Reflector::class_attribute( static::class, Table::class )->name
			?? Str::snake( class_basename( static::class ), '_' );
	}

	/**
	 * Find a queue record by ID.
	 *
	 * @throws InvalidArgumentException If the provided object is not a string.
	 *
	 * @param mixed $object The object to find.
	 */
	public static function find( mixed $object ): ?static {
		global $wpdb;

		assert( $wpdb instanceof \wpdb );

		$primary_key = static::get_primary_key();

		$table = $wpdb->prefix . static::get_table_name();

		$result = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE {$primary_key} = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL
				$object,
			),
			ARRAY_A,
		);

		return $result ? static::new_from_existing( $result ) : null;
	}

	/**
	 * Save the model.
	 *
	 * @throws Model_Exception If the model is not saved.
	 *
	 * @param array<mixed> $attributes Attributes to save.
	 */
	public function save( array $attributes = [] ): bool {
		$this->set_attributes( $attributes );

		global $wpdb;

		assert( $wpdb instanceof \wpdb );

		$table = $wpdb->prefix . static::get_table_name();

		if ( $this->exists ) {
			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				$this->get_attributes_for_insert(),
				[ static::get_primary_key() => $this->get_attribute( static::get_primary_key() ) ],
			);

			// An update that changes nothing affects zero rows, which is not a failure.
			if ( false === $result ) {
				throw new Model_Exception(
					sprintf(
						'Failed to update %s table. Please check your database connection and permissions.',
						$table,
					),
				);
			}
		} else {
			$result = $wpdb->insert( $table, $this->get_attributes_for_insert() ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			if ( ! $result ) {
				throw new Model_Exception(
					sprintf(
						'Failed to insert into %s table. Please check your database connection and permissions.',
						$table,
					),
				);
			}

			$this->set_attribute( static::get_primary_key(), $wpdb->insert_id );

			$this->exists = true;
		}

		return true;
	}

	/**
	 * Delete the model.
	 *
	 * @throws Model_Exception If the model is not deleted.
	 *
	 * @param bool $force Force delete the mode.
	 */
	public function delete( bool $force = false ): mixed {
		global $wpdb;

		assert( $wpdb instanceof \wpdb );

		if ( ! $this->exists ) {
			throw new Model_Exception( 'Cannot delete a model that does not exist.' );
		}

		$table = $wpdb->prefix . static::get_table_name();

		$result = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$table,
			[ static::get_primary_key() => $this->get_attribute( static::get_primary_key() ) ],
		);

		if ( ! $result ) {
			throw new Model_Exception(
				sprintf(
					'Failed to delete from %s table. Please check your database connection and permissions.',
					static::get_table_name(),
				),
			);
		}

		$this->exists = false;

		return true;
	}
}
