-- Remove the place name at the end of each "Bahnstraße" in the municipality of Ebreichsdorf.
UPDATE bev_addresses SET street = 'Bahnstraße' WHERE municipality = 'Ebreichsdorf' AND street LIKE 'Bahnstraße %';
