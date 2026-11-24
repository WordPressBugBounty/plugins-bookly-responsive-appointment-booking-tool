<?php
namespace Bookly\Backend\Components\Dialogs\Service\Edit;

use Bookly\Lib;

class Ajax extends Lib\Base\Ajax
{
    /**
     * Service model and reference data for the service dialog.
     */
    public static function getService()
    {
        $service = Lib\Entities\Service::find( self::parameter( 'id' ) );
        if ( ! $service ) {
            wp_send_json_error();
        }

        $model = Model::load( $service );
        wp_send_json_success( array(
            'service' => $model,
            'meta' => Model::keepStoredDurations( Model::meta( $service->getType(), $service->getDuration() ), $model ),
        ) );
    }

    /**
     * Glance at a service for the preview card.
     */
    public static function getServiceSummary()
    {
        $service = Lib\Entities\Service::find( self::parameter( 'id' ) );
        if ( ! $service ) {
            wp_send_json_error();
        }

        wp_send_json_success( Summary::get( $service ) );
    }

    /**
     * Model of a new service with default values.
     */
    public static function getServiceDraft()
    {
        $type = self::parameter( 'type' );
        $available = false;
        foreach ( Model::types() as $item ) {
            if ( $item['type'] === $type && $item['available'] ) {
                $available = true;
            }
        }
        if ( ! $available ) {
            wp_send_json_error();
        }

        $service = Model::draft( $type );

        wp_send_json_success( array(
            'service' => $service,
            'meta' => Model::meta( $type, isset( $service['time']['duration'] ) ? $service['time']['duration'] : 0 ),
        ) );
    }

    /**
     * Remember whether the current user edits a simple service on one page or in all tabs.
     */
    public static function saveServiceFullForm()
    {
        update_user_meta( get_current_user_id(), 'bookly_service_full_form', self::parameter( 'full' ) ? 1 : 0 );

        wp_send_json_success();
    }

    /**
     * Create or update service from model.
     */
    public static function saveService()
    {
        $model = self::parameter( 'service' );
        if ( ! is_array( $model ) ) {
            wp_send_json_error();
        }
        $errors = Model::validate( $model );
        if ( $errors ) {
            wp_send_json_error( compact( 'errors' ) );
        }

        try {
            $service = Model::save( $model, (bool) self::parameter( 'sync_to_staff', false ) );
        } catch ( \Exception $e ) {
            Lib\Utils\Log::error( $e->getMessage(), $e->getFile(), $e->getLine() );
            wp_send_json_error();
        }

        $model = Model::load( $service );
        wp_send_json_success( array(
            'service' => $model,
            'meta' => Model::keepStoredDurations( Model::meta( $service->getType(), $service->getDuration() ), $model ),
        ) );
    }
}
