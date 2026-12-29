-- Set address_type to place where street matches the locality
UPDATE bev_addresses
SET address_type = 'place'
WHERE street = locality;