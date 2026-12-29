-- Delete addresses with no house number.
DELETE FROM bev_addresses WHERE house_number = '';
