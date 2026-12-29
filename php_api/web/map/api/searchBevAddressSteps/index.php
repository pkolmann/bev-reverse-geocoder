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

function build_free_token_where_clause($category, $tokens, &$params) {
    $clauses = array();
    foreach ($tokens as $token) {
        $isNumeric = preg_match('/^\d+$/', $token) === 1;
        if ($category === 'address') {
            if ($isNumeric) {
                if (strlen($token) === 4) {
                    $params[] = $token;
                    $postcodeIndex = count($params);
                    $params[] = $token.'%';
                    $houseIndex = count($params);
                    $clauses[] = '(postcode = $' . $postcodeIndex .
                        ' OR COALESCE(house_number, \'\') ILIKE $' . $houseIndex .
                        ' OR COALESCE(subaddress, \'\') ILIKE $' . $houseIndex . ')';
                    continue;
                }
                $params[] = $token.'%';
                $houseIndex = count($params);
                $clauses[] = '(COALESCE(house_number, \'\') ILIKE $' . $houseIndex .
                    ' OR COALESCE(subaddress, \'\') ILIKE $' . $houseIndex . ')';
                continue;
            }

            $params[] = '%'.$token.'%';
            $index = count($params);
            $clauses[] = '(municipality ILIKE $' . $index .
                ' OR locality ILIKE $' . $index .
                ' OR street ILIKE $' . $index . ')';
            continue;
        }

        if ($category === 'street') {
            if ($isNumeric) {
                if (strlen($token) === 4) {
                    $params[] = $token;
                    $postcodeIndex = count($params);
                    $params[] = '%'.$token.'%';
                    $streetIndex = count($params);
                    $clauses[] = '(postcode = $' . $postcodeIndex . ' OR street ILIKE $' . $streetIndex . ')';
                    continue;
                }
                $params[] = '%'.$token.'%';
                $index = count($params);
                $clauses[] = 'street ILIKE $' . $index;
                continue;
            }

            $params[] = '%'.$token.'%';
            $index = count($params);
            $clauses[] = '(municipality ILIKE $' . $index .
                ' OR locality ILIKE $' . $index .
                ' OR street ILIKE $' . $index . ')';
            continue;
        }

        if ($category === 'locality') {
            if ($isNumeric) {
                if (strlen($token) === 4) {
                    $params[] = $token;
                    $index = count($params);
                    $clauses[] = 'postcode = $' . $index;
                }
                continue;
            }

            $params[] = '%'.$token.'%';
            $index = count($params);
            $clauses[] = '(municipality ILIKE $' . $index . ' OR locality ILIKE $' . $index . ')';
            continue;
        }

        if ($category === 'municipality') {
            if ($isNumeric) {
                if (strlen($token) === 4) {
                    $params[] = $token;
                    $index = count($params);
                    $clauses[] = 'postcode = $' . $index;
                }
                continue;
            }

            $params[] = '%'.$token.'%';
            $index = count($params);
            $clauses[] = 'municipality ILIKE $' . $index;
        }
    }

    if (count($clauses) === 0) {
        return 'FALSE';
    }
    return implode(' AND ', $clauses);
}

$step = '';
if (array_key_exists('step', $_GET)) {
    $step = trim($_GET['step']);
}

if ($step === '') {
    respond('bad_request', array("message" => "Missing step parameter."));
}

if ($step === 'free') {
    $q = '';
    if (array_key_exists('q', $_GET)) {
        $q = trim($_GET['q']);
    }
    if ($q === '') {
        respond('bad_request', array("message" => "Missing query parameter q."));
    }

    $tokens = preg_split('/[\s,;]+/u', $q, -1, PREG_SPLIT_NO_EMPTY);
    if ($tokens === false || count($tokens) === 0) {
        respond('bad_request', array("message" => "Missing query parameter q."));
    }

    $addressParams = array();
    $addressWhere = build_free_token_where_clause('address', $tokens, $addressParams);

    $addressQuery = <<<SQL
      SELECT
        municipality,
        locality,
        postcode,
        street,
        CASE
          WHEN subaddress IS NOT NULL AND subaddress != '' THEN COALESCE(house_number, '') || subaddress
          ELSE house_number
        END AS house_number,
        CONCAT(adrcd, '-', subcd) AS adrcd,
        ST_Y(point::geometry) AS lat,
        ST_X(point::geometry) AS lon
      FROM bev_addresses b
      WHERE $addressWhere
      ORDER BY
        CASE
          WHEN b.house_number ~ '^[0-9]+' THEN substring(b.house_number from '^[0-9]+')::int
          ELSE NULL
        END NULLS LAST,
        regexp_replace(COALESCE(b.house_number, ''), '^[0-9]+', ''),
        COALESCE(b.subaddress, ''),
        municipality,
        locality,
        street,
        b.adrcd,
        b.subcd
      LIMIT 60
SQL;

    $streetParams = array();
    $streetWhere = build_free_token_where_clause('street', $tokens, $streetParams);

    $streetQuery = <<<SQL
      SELECT
        gkz,
        COALESCE(okz, '') AS okz,
        municipality,
        locality,
        postcode,
        street,
        count(*) AS address_count,
        ST_Y(ST_Centroid(ST_Collect(point::geometry))) AS lat,
        ST_X(ST_Centroid(ST_Collect(point::geometry))) AS lon
      FROM bev_addresses
      WHERE $streetWhere
      GROUP BY gkz, COALESCE(okz, ''), municipality, locality, postcode, street
      ORDER BY count(*) DESC, municipality, locality, street
      LIMIT 40
SQL;

    $localityParams = array();
    $localityWhere = build_free_token_where_clause('locality', $tokens, $localityParams);

    $localityQuery = <<<SQL
      SELECT
        gkz,
        COALESCE(okz, '') AS okz,
        municipality,
        locality,
        string_agg(DISTINCT postcode, ', ' ORDER BY postcode) AS postcode,
        count(*) AS address_count,
        ST_Y(ST_Centroid(ST_Collect(point::geometry))) AS lat,
        ST_X(ST_Centroid(ST_Collect(point::geometry))) AS lon
      FROM bev_addresses
      WHERE $localityWhere
      GROUP BY gkz, COALESCE(okz, ''), municipality, locality
      ORDER BY count(*) DESC, municipality, locality
      LIMIT 40
SQL;

    $municipalityParams = array();
    $municipalityWhere = build_free_token_where_clause('municipality', $tokens, $municipalityParams);

    $municipalityQuery = <<<SQL
      SELECT
        gkz,
        municipality,
        string_agg(DISTINCT postcode, ', ' ORDER BY postcode) AS postcode,
        count(*) AS address_count,
        ST_Y(ST_Centroid(ST_Collect(point::geometry))) AS lat,
        ST_X(ST_Centroid(ST_Collect(point::geometry))) AS lon
      FROM bev_addresses
      WHERE $municipalityWhere
      GROUP BY gkz, municipality
      ORDER BY count(*) DESC, municipality, gkz
      LIMIT 40
SQL;

    $addressRows = pg_query_params($dbconn, $addressQuery, $addressParams);
    if ($addressRows === false) {
        respond('server_error', array("message" => "There was a problem querying addresses."));
    }
    $streetRows = pg_query_params($dbconn, $streetQuery, $streetParams);
    if ($streetRows === false) {
        respond('server_error', array("message" => "There was a problem querying streets."));
    }
    $localityRows = pg_query_params($dbconn, $localityQuery, $localityParams);
    if ($localityRows === false) {
        respond('server_error', array("message" => "There was a problem querying localities."));
    }
    $municipalityRows = pg_query_params($dbconn, $municipalityQuery, $municipalityParams);
    if ($municipalityRows === false) {
        respond('server_error', array("message" => "There was a problem querying municipalities."));
    }

    $data = array();

    while ($line = pg_fetch_array($municipalityRows, null, PGSQL_ASSOC)) {
        $data[] = array(
            "kind" => "municipality",
            "gkz" => strval($line['gkz']),
            "municipality" => $line['municipality'],
            "postcode" => $line['postcode'],
            "address_count" => intval($line['address_count']),
            "lat" => floatval($line['lat']),
            "lon" => floatval($line['lon'])
        );
    }

    while ($line = pg_fetch_array($localityRows, null, PGSQL_ASSOC)) {
        $data[] = array(
            "kind" => "locality",
            "gkz" => strval($line['gkz']),
            "okz" => $line['okz'],
            "municipality" => $line['municipality'],
            "locality" => $line['locality'],
            "postcode" => $line['postcode'],
            "address_count" => intval($line['address_count']),
            "lat" => floatval($line['lat']),
            "lon" => floatval($line['lon'])
        );
    }

    while ($line = pg_fetch_array($streetRows, null, PGSQL_ASSOC)) {
        $data[] = array(
            "kind" => "street",
            "gkz" => strval($line['gkz']),
            "okz" => $line['okz'],
            "municipality" => $line['municipality'],
            "locality" => $line['locality'],
            "postcode" => $line['postcode'],
            "street" => $line['street'],
            "address_count" => intval($line['address_count']),
            "lat" => floatval($line['lat']),
            "lon" => floatval($line['lon'])
        );
    }

    while ($line = pg_fetch_array($addressRows, null, PGSQL_ASSOC)) {
        $data[] = array(
            "kind" => "address",
            "municipality" => $line['municipality'],
            "locality" => $line['locality'],
            "postcode" => $line['postcode'],
            "street" => $line['street'],
            "house_number" => $line['house_number'],
            "adrcd" => $line['adrcd'],
            "lat" => floatval($line['lat']),
            "lon" => floatval($line['lon'])
        );
    }

    respond('ok', array("step" => "free", "results" => $data));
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
          SELECT
            gkz,
            municipality,
            postcode,
            count(*) AS address_count,
            ST_Y(ST_Centroid(ST_Collect(point::geometry))) AS lat,
            ST_X(ST_Centroid(ST_Collect(point::geometry))) AS lon,
            MIN(ST_Y(point::geometry)) AS min_lat,
            MAX(ST_Y(point::geometry)) AS max_lat,
            MIN(ST_X(point::geometry)) AS min_lon,
            MAX(ST_X(point::geometry)) AS max_lon
          FROM bev_addresses
          WHERE postcode = $1
          GROUP BY gkz, municipality, postcode
          ORDER BY municipality, gkz
SQL;
        $rows = pg_query_params($dbconn, $query, array($q));
    } else {
        $query = <<<SQL
          SELECT
            gkz,
            municipality,
            string_agg(DISTINCT postcode, ', ' ORDER BY postcode) AS postcode,
            count(*) AS address_count,
            ST_Y(ST_Centroid(ST_Collect(point::geometry))) AS lat,
            ST_X(ST_Centroid(ST_Collect(point::geometry))) AS lon,
            MIN(ST_Y(point::geometry)) AS min_lat,
            MAX(ST_Y(point::geometry)) AS max_lat,
            MIN(ST_X(point::geometry)) AS min_lon,
            MAX(ST_X(point::geometry)) AS max_lon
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
            "address_count" => intval($line['address_count']),
            "lat" => floatval($line['lat']),
            "lon" => floatval($line['lon']),
            "min_lat" => floatval($line['min_lat']),
            "max_lat" => floatval($line['max_lat']),
            "min_lon" => floatval($line['min_lon']),
            "max_lon" => floatval($line['max_lon'])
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
      SELECT
        COALESCE(okz, '') AS okz,
        locality,
        count(*) AS address_count,
        ST_Y(ST_Centroid(ST_Collect(point::geometry))) AS lat,
        ST_X(ST_Centroid(ST_Collect(point::geometry))) AS lon,
        MIN(ST_Y(point::geometry)) AS min_lat,
        MAX(ST_Y(point::geometry)) AS max_lat,
        MIN(ST_X(point::geometry)) AS min_lon,
        MAX(ST_X(point::geometry)) AS max_lon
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
            "address_count" => intval($line['address_count']),
            "lat" => floatval($line['lat']),
            "lon" => floatval($line['lon']),
            "min_lat" => floatval($line['min_lat']),
            "max_lat" => floatval($line['max_lat']),
            "min_lon" => floatval($line['min_lon']),
            "max_lon" => floatval($line['max_lon'])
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
      SELECT
        street,
        count(*) AS address_count,
        ST_Y(ST_Centroid(ST_Collect(point::geometry))) AS lat,
        ST_X(ST_Centroid(ST_Collect(point::geometry))) AS lon,
        MIN(ST_Y(point::geometry)) AS min_lat,
        MAX(ST_Y(point::geometry)) AS max_lat,
        MIN(ST_X(point::geometry)) AS min_lon,
        MAX(ST_X(point::geometry)) AS max_lon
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
            "address_count" => intval($line['address_count']),
            "lat" => floatval($line['lat']),
            "lon" => floatval($line['lon']),
            "min_lat" => floatval($line['min_lat']),
            "max_lat" => floatval($line['max_lat']),
            "min_lon" => floatval($line['min_lon']),
            "max_lon" => floatval($line['max_lon'])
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
