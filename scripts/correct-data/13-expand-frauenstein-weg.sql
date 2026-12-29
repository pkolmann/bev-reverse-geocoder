-- In the same municipality, there are streets that end with "-W.". The following statement corrects this to "-Weg".
UPDATE bev_addresses SET street=replace(street, '-W.', '-Weg') WHERE municipality='Frauenstein' AND street LIKE '%-W.';
