-- In Carinthia's municipality of Frauenstein, most streets are named like "<hamlet>/<street>". The following
-- statement corrects this to simply "<street>".
UPDATE bev_addresses SET street=split_part(street, '/', 2) WHERE municipality='Frauenstein' and street like '%/%';
