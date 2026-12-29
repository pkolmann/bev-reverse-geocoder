-- Some bigger cities have their own districts, and those are set as the locality in the BEV data set. However, in
-- OpenStreetMap, the addr:city tag in Vienna, Graz, Innsbruck, and Klagenfurt am Wörtersee, etc. are set to the name of
-- the city, not the district. Some other cities like Leonding and Klosterneuburg have smaller localities around the
-- city, but even there the city name is taken for addr:city.
/* UPDATE bev_addresses SET locality = municipality
  WHERE municipality IN (
    'Wien', 'Graz', 'Innsbruck', 'Klagenfurt am Wörthersee', 'Villach', 'Wels', 'Bregenz', 'Leonding', 'Klosterneuburg',
    'Leoben', 'Krems an der Donau', 'Traun', 'Kapfenberg', 'Hallein', 'Kufstein', 'Braunau am Inn'
  )
  -- There are some exceptions, for example, Ranshofen in the municipality of Braunau am Inn is mostly mentioned as the
  -- city in addresses instead of the municipality name "Braunau am Inn".
  AND locality NOT IN (
    'Ranshofen'
  );*/

-- -- Set the column "municipality_has_ambiguous_addresses" to TRUE for addresses in municipalities that have ambiguous
-- -- addresses. This happens if one municipality has a specific combination of postcode and street distributed over
-- -- multiple localities (see Amstetten, for example). This is important because then, we need to set the "addr:city" tag
-- -- to the value of the locality and not the municipality so that the address is unique.
-- SELECT CONCAT(' -- Set the column "municipality_has_ambiguous_addresses" to TRUE for addresses in municipalities that ',
--               'have ambiguous addresses. This happens if one municipality has a specific combination of postcode and ',
--               'street distributed over multiple localities (see Amstetten, for example). This is important because then, ',
--               'we need to set the "addr:city" tag to the value of the locality and not the municipality so that the ',
--               'address is unique. --') AS comment;
-- UPDATE bev_addresses
-- SET municipality_has_ambiguous_addresses = TRUE
-- WHERE municipality IN (
--   SELECT municipality FROM (
--     SELECT DISTINCT
--       municipality,
--       string_agg(locality, ', ' ORDER BY locality) AS localities,
--       postcode,
--       street,
--       COUNT(DISTINCT(locality))
--     FROM
--       bev_addresses
--     GROUP BY
--       municipality,
--       postcode,
--       street,
--       house_number
--     HAVING
--       COUNT(DISTINCT(locality)) > 1
--   ) as non_unique_addresses
-- );

-- Same as above but now only those Streets will get the flag that are relevant, not the whole municipality.
WITH non_unique_locality_streets AS (
	SELECT DISTINCT
      municipality,
      string_agg(locality, ', ' ORDER BY locality) AS localities,
      postcode,
      street,
      COUNT(DISTINCT(locality))
    FROM
      bev_addresses
    GROUP BY
      municipality,
      postcode,
      street,
      house_number
    HAVING
      COUNT(DISTINCT(locality)) > 1
),
non_unique_addresses AS (
SELECT a.postcode, a.municipality, a.locality, a.street, a.house_number, a.gkz, a.okz, a.adrcd
FROM bev_addresses a
	INNER JOIN non_unique_locality_streets b ON a.municipality = b.municipality
										AND a.street = b.street
										AND a.postcode = b.postcode
ORDER BY a.postcode, a.municipality, a.street, a.locality
)
UPDATE bev_addresses b
SET municipality_has_ambiguous_addresses = TRUE
FROM non_unique_addresses nu
WHERE nu.municipality = b.municipality
	AND nu.street = b.street
	AND nu.postcode = b.postcode
;
