<?php
/**
 * Meetup GraphQL Wrapper.
 *
 * @author Rajat Patel
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meetup GraphQL Wrapper class.
 *
 * @category   Class
 */
class Import_Meetup_Events_API {

    /**
     * Contain Meetup GraphQL URL
     * @access private
     */
    private $api_url = 'https://api.meetup.com/gql-ext';

    /**
     * Contain Meetup API Key
     * @access private
     */
    private $api_key;

    
    /**
     * Initialize Meetup GraphQL.
     *
     * @param string $access_token    Acccess Token OR key
     */
    public function __construct( $api_key = '' ){
        if ( empty( $api_key ) ) {
            $access_token = (array) get_option( 'ime_user_token_options', array() );
            $options      = (array) get_option( 'xtmi_meetup_options', array() );

            if ( ! empty( $access_token['access_token'] ) ) {
                $api_key = $access_token['access_token'];
            } else {
                $api_key = isset( $options['meetup_api_key'] ) ? $options['meetup_api_key'] : '';
            }
        }
        $this->api_key = $api_key;
    }

    /**
     * Get Meetup Event Query
     * @access private
     */
    private function getEventQuery(){
        // phpcs:ignore Squiz.PHP.Heredoc.NotAllowed
        return <<<'GRAPHQL'
                query ($eventId: ID!) {
                    event(id: $eventId) {
                        id
                        title
                        dateTime
                        endTime
                        description
                        eventUrl
                        status
                        maxTickets
                        guestLimit
                        numberOfAllowedGuests
                        guestsAllowed
                        venues{
                            id
                            name
                            address
                            city
                            state
                            country
                            lat
                            lon
                            postalCode
                            venueType
                        }
                        series{
                            endDate
                            description
                        }
                        featuredEventPhoto{
                            id
                            baseUrl
                            thumbUrl
                            standardUrl
                            highResUrl
                        }
                        eventType
                        eventHosts{
                            memberId
                            name
                            memberPhoto{
                                id
                                standardUrl
                                highResUrl
                            }
                        }
                        topics {
                            edges {
                                node {
                                    id
                                    name
                                    urlkey
                                }
                            }
                        }
                        group{
                            id
                            name
                            description
                            emailAnnounceAddress
                            urlname
                            keyGroupPhoto {
                                id
                                standardUrl
                            }
                            topicCategory {
                                id
                                name
                                urlkey
                                color
                                imageUrl
                            }
                        }
                    }
                }
            GRAPHQL;
    }

    /**
     * Get Meetup Group Event Query
     * @access private
     */
    private function getGroupEventsQuery(){
        // phpcs:ignore Squiz.PHP.Heredoc.NotAllowed
        return <<<'GRAPHQL'
            query ($urlname: String!, $itemsNum: Int!, $cursor: String) {
                groupByUrlname(urlname: $urlname) {
                    events(first: $itemsNum, after: $cursor ){
                        pageInfo{
                            hasNextPage
                            endCursor
                        }
                        totalCount
                        edges {
                            node {
                                id
                                title
                                dateTime
                                endTime
                                description
                                eventUrl
                                status
                                maxTickets
                                guestLimit
                                numberOfAllowedGuests
                                guestsAllowed
                                venues{
                                    id
                                    name
                                    address
                                    city
                                    state
                                    country
                                    lat
                                    lon
                                    postalCode
                                    venueType
                                }
                                series{
                                    endDate
                                    description
                                }
                                featuredEventPhoto{
                                    id
                                    baseUrl
                                    thumbUrl
                                    standardUrl
                                    highResUrl
                                }
                                eventType
                                eventHosts{
                                    memberId
                                    name
                                    memberPhoto{
                                        id
                                        standardUrl
                                        highResUrl
                                    }
                                }
                                topics {
                                    edges {
                                        node {
                                            id
                                            name
                                            urlkey
                                        }
                                    }
                                }
                                group{
                                    id
                                    name
                                    description
                                    emailAnnounceAddress
                                    urlname
                                    keyGroupPhoto {
                                        id
                                        standardUrl
                                    }
                                    topicCategory {
                                        id
                                        name
                                        urlkey
                                        color
                                        imageUrl
                                    }
                                }
                            }
                        }
                    }
                }
            }
        GRAPHQL;
    }

    /**
     * Get Meetup Group Past Event Query
     * @access private
     */
    private function getGroupPastEventsQuery(){
        // phpcs:ignore Squiz.PHP.Heredoc.NotAllowed
        return <<<'GRAPHQL'
            query ($urlname: String!, $itemsNum: Int!, $cursor: String) {
                groupByUrlname(urlname: $urlname) {
                    pastEvents: events(first: $itemsNum, after: $cursor, filter: { status: PAST }, sort: DESC ){
                        pageInfo{
                            hasNextPage
                            endCursor
                        }
                        totalCount
                        edges {
                            node {
                                id
                                title
                                dateTime
                                endTime
                                description
                                eventUrl
                                status
                                maxTickets
                                guestLimit
                                numberOfAllowedGuests
                                guestsAllowed
                                venues{
                                    id
                                    name
                                    address
                                    city
                                    state
                                    country
                                    lat
                                    lon
                                    postalCode
                                    venueType
                                }
                                series{
                                    endDate
                                    description
                                }
                                featuredEventPhoto{
                                    id
                                    baseUrl
                                    thumbUrl
                                    standardUrl
                                    highResUrl
                                }
                                eventType
                                eventHosts{
                                    memberId
                                    name
                                    memberPhoto{
                                        id
                                        standardUrl
                                        highResUrl
                                    }
                                }
                                topics {
                                    edges {
                                        node {
                                            id
                                            name
                                            urlkey
                                        }
                                    }
                                }
                                group{
                                    id
                                    name
                                    description
                                    emailAnnounceAddress
                                    urlname
                                    keyGroupPhoto {
                                        id
                                        standardUrl
                                    }
                                    topicCategory {
                                        id
                                        name
                                        urlkey
                                        color
                                        imageUrl
                                    }
                                }
                            }
                        }
                    }
                }
            }
        GRAPHQL;
    }

    /**
     * Get Meetup Event by Id.
     *
     * @return array Meetup Event array.
     */
    public function getEvent( $event_id = 0 ){         
        $query = $this->getEventQuery();
        $variables = ['eventId' => $event_id];
        return $this->graphql_query( $this->api_url, $query, $variables );
    }
    
    /**
     * Get Meetup Events By Group ID With pagination
     *
     * @return array Group ID
     */
    public function getGroupEvents( $meetup_group_id = '', $itemsNum = 0, $cursor = '' ){
        $query = $this->getGroupEventsQuery();
        $variables = ['urlname' => $meetup_group_id, 'itemsNum' => $itemsNum, 'cursor'=> $cursor ];
        return $this->graphql_query( $this->api_url, $query, $variables );
    }

    /**
     * Get Meetup Past Events By Group ID With pagination
     *
     * @return array Group ID
     */
    public function getGroupPastEvents( $meetup_group_id = '', $itemsNum = 0, $cursor = '' ){
        $query = $this->getGroupPastEventsQuery();
        $variables = ['urlname' => $meetup_group_id, 'itemsNum' => $itemsNum, 'cursor'=> $cursor ];
        return $this->graphql_query( $this->api_url, $query, $variables );
    }

    /**
     * Get Meetup Authorized User Data
     * 
     * @return array User data
     */
    public function getGroupName(  $meetup_group_id = '' ){
        // phpcs:ignore Squiz.PHP.Heredoc.NotAllowed
        $query = <<<'GRAPHQL'
        query ($urlname: String!) {
            groupByUrlname(urlname: $urlname) {
                id
                name
            }
        }
        GRAPHQL;
        $variables = [ 'urlname' => $meetup_group_id ];
        return $this->graphql_query( $this->api_url, $query, $variables );
    }

    /**
     * Get Meetup Authorized User Data
     * 
     * @return array User data
     */
    public function getAuthUser(){
        // phpcs:ignore Squiz.PHP.Heredoc.NotAllowed
        $query = <<<'GRAPHQL'
            query{
                self{
                    id
                    email
                    name
                }
            }
        GRAPHQL;
        $variables = [];
        return $this->graphql_query( $this->api_url, $query, $variables );
    }

    /**
     * grapgql_query function.
     *
     * @access protected
     * @return cURL object
     */
    /**
     * Execute GraphQL query via WordPress HTTP API.
     *
     * @param string $endpoint  GraphQL endpoint URL.
     * @param string $query     GraphQL query string.
     * @param array  $variables Optional GraphQL variables.
     * @return array|null Decoded associative array or null on failure.
     */
    public function graphql_query( $endpoint, $query, $variables = [] ) {
        $headers = array( 'Content-Type' => 'application/json' );
        if ( ! empty( $this->api_key ) ) {
            $headers['Authorization'] = 'Bearer ' . $this->api_key;
        }

        $payload = array( 'query' => $query );
        if ( ! empty( $variables ) ) {
            $payload['variables'] = $variables;
        }

        $json_data = wp_json_encode( $payload );
        if ( false === $json_data ) {
            return null;
        }

        $response = wp_remote_post(
            $endpoint,
            array(
                'timeout' => 20,
                'headers' => $headers,
                'body'    => $json_data,
            )
        );

        if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
            return null;
        }

        $decoded = json_decode( wp_remote_retrieve_body( $response ), true );
        return is_array( $decoded ) ? $decoded : null;
    }
}
