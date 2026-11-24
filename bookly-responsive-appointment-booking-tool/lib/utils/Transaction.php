<?php
namespace Bookly\Lib\Utils;

/**
 * Class Transaction
 * Database transaction that is committed only when no query failed, and rolled back
 * by itself when it is not committed.
 *
 * Usage:
 *   $transaction = Transaction::start();
 *   ...
 *   $transaction->commit();
 *
 * Keep the object in a variable until commit(): when it is destroyed uncommitted
 * (an exception flies through, an early return) the transaction is rolled back.
 *
 * wpdb does not throw on a failed query, it returns false and adds the error to the
 * global $EZSQL_ERROR list (also when errors are suppressed). commit() compares that
 * list with its length at the outermost start() and throws instead of committing a
 * partial write. When PHP stops on a fatal error, the open transaction is rolled back
 * by MySQL as the connection closes.
 *
 * A start() inside an open transaction joins it: a nested commit() commits nothing
 * but throws on a failed query just the same, so the code that ran it learns at once;
 * a nested transaction rolled back makes the outermost commit() fail.
 */
class Transaction
{
    /** @var int */
    private static $depth = 0;
    /** @var int */
    private static $errors = 0;
    /** @var bool */
    private static $failed = false;

    /** @var bool committed or rolled back */
    private $done = false;
    /** @var int */
    private $queries;

    /**
     * Begin a transaction, or join the one that is open.
     *
     * @return static
     */
    public static function start()
    {
        /** @global \wpdb $wpdb */
        global $wpdb;

        if ( self::$depth ++ == 0 ) {
            self::$errors = self::errorCount();
            self::$failed = false;
            $wpdb->query( 'START TRANSACTION' );
        }

        return new static( $wpdb->num_queries );
    }

    /**
     * @param int $queries
     */
    private function __construct( $queries )
    {
        $this->queries = $queries;
    }

    /**
     * Commit the transaction; inside another one only leave it.
     *
     * @throws \Exception when a query failed or a nested transaction was rolled back
     *                    since the outermost start(); the transaction is rolled back then
     */
    public function commit()
    {
        /** @global \wpdb $wpdb */
        global $wpdb, $EZSQL_ERROR;

        if ( $this->done ) {
            return;
        }
        if ( self::errorCount() > self::$errors ) {
            $error = end( $EZSQL_ERROR );
            $this->rollback();
            throw new \Exception( 'Database error: ' . $error['error_str'] . ' in query: ' . $error['query'] );
        }
        if ( self::$failed ) {
            $this->rollback();
            throw new \Exception( 'Nested transaction rolled back' );
        }
        $this->done = true;
        if ( -- self::$depth == 0 ) {
            $wpdb->query( 'COMMIT' );
        }
    }

    /**
     * Roll back the transaction; inside another one leave it and make the outer one fail.
     */
    public function rollback()
    {
        /** @global \wpdb $wpdb */
        global $wpdb;

        if ( $this->done ) {
            return;
        }
        $this->done = true;
        if ( -- self::$depth > 0 ) {
            self::$failed = true;
        } else {
            $wpdb->query( 'ROLLBACK' );
        }
    }

    /**
     * Not committed: roll back.
     */
    public function __destruct()
    {
        /** @global \wpdb $wpdb */
        global $wpdb;

        if ( ! $this->done && $wpdb->num_queries == $this->queries ) {
            // Most likely start() was called without keeping the object.
            _doing_it_wrong( __METHOD__, 'Keep the object returned by Transaction::start() in a variable until commit().', '' );
        }
        $this->rollback();
    }

    /**
     * @return int
     */
    private static function errorCount()
    {
        global $EZSQL_ERROR;

        return is_array( $EZSQL_ERROR ) ? count( $EZSQL_ERROR ) : 0;
    }
}
