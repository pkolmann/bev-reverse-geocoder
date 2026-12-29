-- Identify place-based addressing candidates: All addresses within the locality use the locality name.
WITH locality_stats AS (
    SELECT
        gkz,
        okz,
        locality,
        COUNT(*) AS total_addresses,
        COUNT(*) FILTER (
            WHERE street <> locality
        ) AS other_street_addresses
    FROM bev_addresses
    GROUP BY gkz, okz, locality
)
UPDATE bev_addresses a
SET address_type = 'place'
FROM locality_stats s
WHERE a.gkz = s.gkz
  AND a.okz = s.okz
  AND a.locality = s.locality
  AND s.other_street_addresses = 0;
