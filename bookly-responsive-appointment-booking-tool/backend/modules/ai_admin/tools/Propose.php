<?php
namespace Bookly\Backend\Modules\AiAdmin\Tools;

use Bookly\Lib;
use Bookly\Lib\AiAdmin\Proposal;
use Bookly\Lib\AiAdmin\Rules;

/**
 * propose({changes, reason, warning}) — the only write tool: every change of a request in one call.
 * The plugin checks the items in order; an invalid proposal goes back to the model as errors.
 * A valid one becomes a card the owner applies or not — but when the check finds consequences
 * (the preview's warnings: entries' and actions' warnings of the knowledge base and what the
 * action computes from the site's data), the model gets them first, without a card ("check"),
 * and decides what of it the owner must know: it writes that in `warning`, in the owner's
 * language, or changes the proposal. A propose whose consequences were all reported in this
 * turn shows the card. Nothing is saved here.
 */
class Propose extends Tool
{
    const NAME = 'propose';

    /** Tool name of the event message that holds the card (see Ajax::aiAdminPoll()). */
    const CARD = 'ai_admin_card';

    /** Status of a result that returns the consequences to the model instead of a card. */
    const CHECK = 'check';

    public function getName()
    {
        return self::NAME;
    }

    protected function description()
    {
        return 'Propose ALL changes the request needs, in order, in one call, with a short reason in the user\'s language. The plugin checks them; when the change has consequences on this site, it returns them to you first ("check") instead of the card — then call propose again, adding `warning` if one of them matters to the user. Otherwise it shows the user a card with Apply; nothing is saved until the user applies it.';
    }

    protected function parameters()
    {
        return array(
            'type'       => 'object',
            'properties' => array(
                'changes' => array(
                    'type'  => 'array',
                    'items' => array(
                        'type'       => 'object',
                        'properties' => array(
                            'action' => array( 'type' => 'string', 'enum' => array_keys( Rules::actions() ) ),
                            'args'   => array( 'type' => 'object', 'description' => 'Arguments of the action — see actions/<action>.md.' ),
                        ),
                        'required'   => array( 'action', 'args' ),
                    ),
                ),
                'reason'    => array( 'type' => 'string', 'description' => 'Why these changes, in the user\'s language, 1-3 sentences.' ),
                'warning'   => array( 'type' => 'string', 'description' => 'Only after a "check": what the user must know before Apply and would not expect — something they lose, something that changes beyond the card\'s before → after, or that the change will not work as they want. In the user\'s language and your own words, 1-2 sentences, about their request only. Leave it out when nothing in the check matters to them.' ),
                'continues' => array( 'type' => 'boolean', 'description' => 'true when this card is one part of the request and its next part can be proposed only after Apply: once the user applies the card, your next turn starts by itself.' ),
            ),
            'required'   => array( 'changes', 'reason' ),
        );
    }

    public function execute( array $arguments )
    {
        $changes   = isset( $arguments['changes'] ) && is_array( $arguments['changes'] ) ? array_values( $arguments['changes'] ) : array();
        $reason    = isset( $arguments['reason'] ) ? (string) $arguments['reason'] : '';
        $warning   = isset( $arguments['warning'] ) ? trim( (string) $arguments['warning'] ) : '';
        $continues = ! empty( $arguments['continues'] );
        foreach ( $changes as $i => $item ) {
            if ( ! is_array( $item ) ) {
                $changes[ $i ] = array();
            }
        }
        $implemented = Proposal::actions();
        $described   = Rules::actions();
        foreach ( $changes as $i => $item ) {
            if ( isset( $item['action'] ) && ! isset( $implemented[ $item['action'] ] ) && isset( $described[ $item['action'] ] ) ) {
                return self::json( array( 'status' => 'rejected', 'errors' => array(
                    sprintf( 'item %d: the action %s is not available yet — tell the user where to change it by hand.', $i + 1, $item['action'] ),
                ) ) );
            }
        }
        $check = Proposal::check( $changes );
        if ( $check['errors'] ) {
            return self::json( array( 'status' => 'rejected', 'errors' => $check['errors'] ) );
        }

        // Consequences go to the model before the card, once per turn: a fact reported in this
        // turn is not reported again, so the next propose (with a warning or a changed proposal)
        // shows the card.
        $facts    = Proposal::facts( $check['items'] );
        $reported = $this->reportedFacts();
        $new      = array_values( array_diff( $facts, $reported ) );
        if ( $new ) {
            return self::json( array(
                'status' => self::CHECK,
                'card'   => Proposal::groupsText( $check['groups'] ),
                'facts'  => $new,
                'note'   => 'Not shown to the user yet. These are consequences of this change on this site, computed by the plugin. Decide what of it the user must know for THEIR request: something they lose, something that changes beyond the before → after, or that the change will not work as they want. Then call propose again: the same changes with `warning` (in the user\'s language, your own words, 1-2 sentences) — or without it when nothing matters to them; or changed changes when a fact shows the proposal is wrong. Write nothing to the user in between.',
            ) );
        }

        // A new card replaces the ones not applied yet: their Apply would save what the owner no
        // longer asks for (the new card is made from the newer request).
        /** @var Lib\Entities\AiMessage[] $earlier */
        $earlier = Lib\Entities\AiMessage::query()
            ->where( 'conversation_id', $this->conversation->getId() )
            ->where( 'role', Lib\Entities\AiMessage::ROLE_EVENT )
            ->where( 'tool_name', self::CARD )
            ->find();
        foreach ( $earlier as $old ) {
            $data = json_decode( $old->getContent(), true );
            if ( $data['status'] === 'pending' ) {
                $data['status'] = 'replaced';
                $old->setContent( wp_json_encode( $data ) )->save();
            }
        }

        $card = new Lib\Entities\AiMessage();
        $card
            ->setConversationId( $this->conversation->getId() )
            ->setRole( Lib\Entities\AiMessage::ROLE_EVENT )
            ->setToolName( self::CARD )
            ->setContent( wp_json_encode( array(
                'status'    => 'pending',
                'changes'   => $changes,
                'reason'    => $reason,
                'warning'   => $warning,
                'items'     => $check['items'],
                'groups'    => $check['groups'],
                'continues' => $continues,
            ) ) )
            ->save();

        // The model gets the card as the owner reads it, nothing more; the warnings are for the owner.
        return self::json( array(
            'status' => 'shown',
            'card'   => Proposal::groupsText( $check['groups'] ),
            'note'   => $continues
                ? 'The card is on the user\'s screen with Apply. Do not write anything else in this turn; after Apply your next turn starts by itself.'
                : 'The card is on the user\'s screen with Apply. Do not write anything else in this turn.',
        ) );
    }

    /**
     * Consequences already returned to the model in this turn (results of propose with the status
     * "check" after the last user message or note).
     *
     * @return string[]
     */
    protected function reportedFacts()
    {
        $since = (int) Lib\Entities\AiMessage::query()
            ->select( 'MAX(id) AS id' )
            ->where( 'conversation_id', $this->conversation->getId() )
            ->whereRaw( '( role = %s OR ( role = %s AND tool_name = %s ) )', array( Lib\Entities\AiMessage::ROLE_USER, Lib\Entities\AiMessage::ROLE_EVENT, \Bookly\Backend\Modules\AiAdmin\Ajax::NOTE ) )
            ->fetchVar( 'id' );
        /** @var Lib\Entities\AiMessage[] $results */
        $results = Lib\Entities\AiMessage::query()
            ->where( 'conversation_id', $this->conversation->getId() )
            ->where( 'role', Lib\Entities\AiMessage::ROLE_TOOL )
            ->where( 'tool_name', self::NAME )
            ->whereGt( 'id', $since )
            ->find();
        $facts = array();
        foreach ( $results as $result ) {
            $data = json_decode( $result->getContent(), true );
            if ( isset( $data['status'], $data['facts'] ) && $data['status'] === self::CHECK ) {
                $facts = array_merge( $facts, $data['facts'] );
            }
        }

        return $facts;
    }
}
