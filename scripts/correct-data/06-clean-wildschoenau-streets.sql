-- In Wildschönau, streets are depicted as "street, locality". We delete the part after the comma because the locality
-- can be found in the "locality" column anyway.
UPDATE bev_addresses SET street=split_part(street, ', ', 1)
  WHERE municipality = 'Wildschönau';
