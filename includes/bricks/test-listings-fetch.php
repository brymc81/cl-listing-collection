<?php

declare( strict_types=1 );

// Standalone CLI fixture. All HTTP responses are supplied in memory.
define( "ABSPATH", __DIR__ );

function plugin_dir_path( string $file ): string {
    return dirname( $file ) . "/";
}

function add_action( ...$args ): void {}
function add_filter( ...$args ): void {}

function home_url( string $path ): string {
    return "https://example.test" . $path;
}

function wp_json_encode( $value ): string {
    return json_encode( $value, JSON_THROW_ON_ERROR );
}

function add_query_arg( array $params, string $url ): string {
    return $url . "?" . http_build_query( $params, "", "&", PHP_QUERY_RFC3986 );
}

class WP_Error {}

function wp_remote_get( string $url, array $options ) {
    $GLOBALS["requests"][] = $url;
    return $GLOBALS["http_fixture"];
}

function is_wp_error( $response ): bool {
    return $response instanceof WP_Error;
}

function wp_remote_retrieve_response_code( array $response ): int {
    return $response["response"]["code"];
}

function wp_remote_retrieve_body( array $response ): string {
    return $response["body"];
}

require_once dirname( __DIR__, 2 ) . "/cl-listing-collection.php";

function http_fixture( int $code, string $body ): array {
    return [ "response" => [ "code" => $code ], "body" => $body ];
}

$failures = 0;
$tests_run = 0;
function assert_true( bool $condition, string $message ): void {
    global $failures, $tests_run;
    $tests_run++;
    $failures += (int) ! $condition;
    echo ( $condition ? "[PASS] " : "[FAIL] " ) . $message . PHP_EOL;
}

$legacy_criteria = [
    "mls_area" => "11 - Fixture Area,12 - Second Area",
    "geo_shape_id" => "fixture_shape",
    "property_type" => "Residential",
];
$listing = [
    "listing_id" => "fixture-123",
    "detail_url" => "https://example.test/listing/canonical",
    "media" => [ "primary_photo" => "https://example.test/media/portrait.jpg" ],
    "compliance" => [ "listing_firm_name" => "Fixture Realty" ],
];
$meta = [ "applied_geo_scope" => [ "kind" => "topic", "topic_id" => "fixture-topic", "mode" => "entire_topic" ] ];
$success = [
    "ok" => true,
    "code" => 200,
    "items" => [],
    "meta" => [],
    "error" => false,
    "decoded" => true,
    "state" => "",
];
$cases = [
    "RC.24 retired legacy criterion" => [
        $legacy_criteria,
        http_fixture( 503, '{"ok":false,"error":{"code":"mls_area_unavailable","message":"Current MLS Area membership is unavailable."}}' ),
        [ "ok" => false, "code" => 503, "error" => true ],
    ],
    "non-2xx with canonical items" => [
        [ "geo_shape_id" => "http_failure" ],
        http_fixture( 502, wp_json_encode( [ "data" => [ "items" => [ $listing ] ] ] ) ),
        [ "ok" => false, "code" => 502, "error" => true, "items" => [ $listing ] ],
    ],
    "transport failure" => [
        [ "geo_shape_id" => "transport_failure" ],
        new WP_Error(),
        [ "ok" => false, "code" => 0, "error" => true, "decoded" => false ],
    ],
    "invalid JSON" => [
        [ "geo_shape_id" => "invalid_json" ],
        http_fixture( 200, '{"data":' ),
        [ "error" => true, "decoded" => false ],
    ],
    "malformed items container" => [
        [ "geo_shape_id" => "malformed_items" ],
        http_fixture( 200, '{"data":{"items":"invalid"}}' ),
        [ "error" => true ],
    ],
    "malformed response root" => [
        [ "geo_shape_id" => "malformed_root" ],
        http_fixture( 200, 'null' ),
        [ "error" => true ],
    ],
    "recognized engine_error soft state" => [
        [ "geo_shape_id" => "soft_failure" ],
        http_fixture( 200, '{"state":" ENGINE_ERROR ","items":[]}' ),
        [ "state" => "engine_error" ],
    ],
    "successful zero matches" => [
        [ "geo_shape_id" => "no_matches" ],
        http_fixture( 200, '{"data":{"items":[]}}' ),
        [],
    ],
    "successful canonical listing and topic scope" => [
        [ "topic_id" => "fixture-topic" ],
        http_fixture( 200, wp_json_encode( [ "data" => [ "items" => [ $listing ] ], "meta" => $meta ] ) ),
        [ "items" => [ $listing ], "meta" => $meta ],
    ],
];

foreach ( $cases as $label => [ $criteria, $http_fixture, $expected ] ) {
    $requests = [];
    $result = cllc_fetch_listings( $criteria );
    assert_true( $result === array_replace( $success, $expected ), $label . " preserves the helper result" );

    $request_parts = explode( "?", $requests[0] ?? "", 2 );
    parse_str( $request_parts[1] ?? "", $sent_criteria );
    ksort( $criteria );
    assert_true(
        count( $requests ) === 1 && $request_parts[0] === "https://example.test/api/properties/search"
            && $sent_criteria === $criteria,
        $label . " sends exact criteria to canonical search once"
    );
}

echo PHP_EOL . "Tests run: " . $tests_run . PHP_EOL;
echo "Failures: " . $failures . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
