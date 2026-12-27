#!/usr/bin/php
<?php

require_once "config.php";

$maxElements = 10;
if (isset($argv[1])) {
    if (!ctype_digit($argv[1]) || (int)$argv[1] < 1) {
        fwrite(STDERR, "Usage: php adressClusters.php [max_elements>=1]\n");
        exit(1);
    }
    $maxElements = (int)$argv[1];
}

$sql = <<<SQL
    WITH grouped AS (
      SELECT
        ST_AsBinary(point::geometry) AS point_key,
        COUNT(*) AS overlap_count
      FROM bev_addresses
      GROUP BY ST_AsBinary(point::geometry)
      HAVING COUNT(*) > 1
      ORDER BY overlap_count DESC
      LIMIT \$1
    )
    SELECT
      g.overlap_count,
    --   ST_Y(ST_Transform(b.point::geometry, 4326)) AS lat,
    --   ST_X(ST_Transform(b.point::geometry, 4326)) AS lon,
      CONCAT('https://bev.kolmann.at/map/#20/', ST_Y(ST_Transform(b.point::geometry, 4326)), '/', ST_X(ST_Transform(b.point::geometry, 4326))) AS map_link
    FROM grouped g
    JOIN bev_addresses b
      ON ST_AsBinary(b.point::geometry) = g.point_key
    GROUP BY g.overlap_count, b.point
    ORDER BY g.overlap_count DESC;
SQL;

$dbconsole = pg_connect(DB_CONNECT_STRING)
   or die('{"status": "server_error", "message":"The web application was unable to connect to the database: ' . pg_last_error().'"}');

$pgQuery = pg_prepare($dbconsole, "addrCluster_query", $sql);
$result = pg_execute($dbconsole, "addrCluster_query", array($maxElements));

print "Overlap\tMap Link\n";
while ($line = pg_fetch_array($result, null, PGSQL_ASSOC)) {
    printf("%5d\t%s\n", (int)$line['overlap_count'], $line['map_link']);
}
