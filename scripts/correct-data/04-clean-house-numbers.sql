-- Remove " ,alle [geraden|ungeraden] Zahlen[ des Intervalls]" strings from the house numbers.
UPDATE bev_addresses SET house_number=split_part(house_number, ', alle', 1)
  WHERE house_number LIKE '%alle geraden%'
  OR house_number LIKE '%alle ungeraden%';
