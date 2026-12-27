<?php
header("content-type: application/json");

$appDir = dirname(__FILE__, 5);
require_once($appDir . DIRECTORY_SEPARATOR . "config.php");

$dbconn = pg_connect(DB_CONNECT_STRING)
   or die('{"status": "server_error", "message":"The web application was unable to connect to the database: ' . pg_last_error().'"}');

function respond($status, $payload) {
    $result = array("status" => $status);
    foreach ($payload as $key => $value) {
        $result[$key] = $value;
    }
    print json_encode($result);
    die;
}

$step = '';
if (array_key_exists('step', $_GET)) {
    $step = trim($_GET['step']);
}

if ($step === '') {
    respond('bad_request', array("message" => "Missing step parameter."));
}

if ($step === 'places') {
    $q = '';
    if (array_key_exists('q', $_GET)) {
        $q = trim($_GET['q']);
    }
    if ($q === '') {
        respond('bad_request', array("message" => "Missing query parameter q."));
    }

    if (preg_match('/^\d{4}$/', $q) === 1) {
        $query = <<<SQL
          SELECT gkz, municipality, postcode, count(*) AS address_count
          FROM bev_addresses
          WHERE postcode = $1
          GROUP BY gkz, municipality, postcode
          ORDER BY municipality, gkz
SQL;
        $rows = pg_query_params($dbconn, $query, array($q));
    } else {
        $query = <<<SQL
          SELECT gkz, municipality, string_agg(DISTINCT postcode, ', ' ORDER BY postcode) AS postcode, count(*) AS address_count
          FROM bev_addresses
          WHERE municipality ILIKE $1 OR locality ILIKE $1
          GROUP BY gkz, municipality
          ORDER BY municipality, gkz
          LIMIT 100
SQL;
        $rows = pg_query_params($dbconn, $query, array('%'.$q.'%'));
    }

    if ($rows === false) {
        respond('server_error', array("message" => "There was a problem querying places."));
    }

    $data = array();
    while ($line = pg_fetch_array($rows, null, PGSQL_ASSOC)) {
        $data[] = array(
            "gkz" => strval($line['gkz']),
            "municipality" => $line['municipality'],
            "postcode" => $line['postcode'],
            "address_count" => intval($line['address_count'])
        );
    }
    respond('ok', array("step" => "places", "results" => $data));
}

if ($step === 'katastralgemeinden') {
    if (!array_key_exists('gkz', $_GET)) {
        respond('bad_request', array("message" => "Missing gkz parameter."));
    }
    $gkz = trim($_GET['gkz']);

    $query = <<<SQL
      SELECT COALESCE(okz, '') AS okz, locality, count(*) AS address_count
      FROM bev_addresses
      WHERE gkz = $1
      GROUP BY 1, 2
      ORDER BY locality
SQL;
    $rows = pg_query_params($dbconn, $query, array($gkz));
    if ($rows === false) {
        respond('server_error', array("message" => "There was a problem querying katastralgemeinden."));
    }

    $data = array();
    while ($line = pg_fetch_array($rows, null, PGSQL_ASSOC)) {
        $data[] = array(
            "okz" => $line['okz'],
            "locality" => $line['locality'],
            "address_count" => intval($line['address_count'])
        );
    }
    respond('ok', array("step" => "katastralgemeinden", "results" => $data));
}

if ($step === 'streets') {
    if (!array_key_exists('gkz', $_GET) || !array_key_exists('okz', $_GET)) {
        respond('bad_request', array("message" => "Missing gkz or okz parameter."));
    }
    $gkz = trim($_GET['gkz']);
    $okz = trim($_GET['okz']);

    $query = <<<SQL
      SELECT street, count(*) AS address_count
      FROM bev_addresses
      WHERE gkz = $1 AND COALESCE(okz, '') = $2
      GROUP BY street
      ORDER BY street
SQL;
    $rows = pg_query_params($dbconn, $query, array($gkz, $okz));
    if ($rows === false) {
        respond('server_error', array("message" => "There was a problem querying streets."));
    }

    $data = array();
    while ($line = pg_fetch_array($rows, null, PGSQL_ASSOC)) {
        $data[] = array(
            "street" => $line['street'],
            "address_count" => intval($line['address_count'])
        );
    }
    respond('ok', array("step" => "streets", "results" => $data));
}

if ($step === 'numbers') {
    if (!array_key_exists('gkz', $_GET) || !array_key_exists('okz', $_GET) || !array_key_exists('street', $_GET)) {
        respond('bad_request', array("message" => "Missing gkz, okz or street parameter."));
    }
    $gkz = trim($_GET['gkz']);
    $okz = trim($_GET['okz']);
    $street = trim($_GET['street']);

    $query = <<<SQL
      SELECT
        CASE
          WHEN subaddress IS NOT NULL AND subaddress != '' THEN COALESCE(house_number, '') || subaddress
          ELSE house_number
        END AS house_number,
        CONCAT(adrcd, '-', subcd) AS adrcd,
        ST_Y(point::geometry) AS lat,
        ST_X(point::geometry) AS lon
      FROM bev_addresses b
      WHERE gkz = $1 AND COALESCE(okz, '') = $2 AND street = $3
      ORDER BY
        CASE
          WHEN b.house_number ~ '^[0-9]+' THEN substring(b.house_number from '^[0-9]+')::int
          ELSE NULL
        END NULLS LAST,
        regexp_replace(COALESCE(b.house_number, ''), '^[0-9]+', ''),
        COALESCE(b.subaddress, ''),
        b.house_number,
        b.adrcd,
        b.subcd
SQL;
    $rows = pg_query_params($dbconn, $query, array($gkz, $okz, $street));
    if ($rows === false) {
        respond('server_error', array("message" => "There was a problem querying house numbers."));
    }

    $data = array();
    while ($line = pg_fetch_array($rows, null, PGSQL_ASSOC)) {
        $data[] = array(
            "house_number" => $line['house_number'],
            "adrcd" => $line['adrcd'],
            "lat" => floatval($line['lat']),
            "lon" => floatval($line['lon'])
        );
    }
    respond('ok', array("step" => "numbers", "results" => $data));
}

respond('bad_request', array("message" => "Unknown step."));
