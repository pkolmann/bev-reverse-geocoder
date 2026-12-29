-- Clean up the locality strings of the cities of Vienna, Graz, and Klagenfurt
UPDATE bev_addresses SET locality = split_part(locality, ',', 2)
  WHERE municipality = 'Wien';
