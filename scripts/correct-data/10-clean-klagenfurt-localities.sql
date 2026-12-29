UPDATE bev_addresses SET locality = split_part(locality, ':', 2)
  WHERE municipality = 'Klagenfurt am Wörthersee';
