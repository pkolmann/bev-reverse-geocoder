-- Correct addresses which are marked as "street" type but are of type "place".
UPDATE bev_addresses SET address_type = 'street'
--SELECT municipality, street, count(house_number) FROM bev_addresses
WHERE
  (
    -- Municipalities that don't have any localities but only street names.
    gkz IN (WITH base AS (SELECT DISTINCT gkz, okz
                                 FROM bev_addresses)
                   SELECT gkz
                   FROM base
                   GROUP BY gkz
                   HAVING COUNT(okz) = 1
                   ORDER BY gkz)
 
    -- Common patterns for street names in Austria.
    OR LOWER(street) LIKE '%straße'
		OR LOWER(street) LIKE '%straße %'
		OR LOWER(street) LIKE '%strasse'
		OR LOWER(street) LIKE '%strasse %'
		OR LOWER(street) LIKE '%sträßle'
		OR LOWER(street) LIKE '%sträßle %'
		OR LOWER(street) LIKE '%str.'
		OR LOWER(street) LIKE '%str. %'
		OR LOWER(street) LIKE '%gasse'
		OR LOWER(street) LIKE '%gasse %'
		OR LOWER(street) LIKE '%gasserl'
		OR LOWER(street) LIKE '%gasserl %'
		OR LOWER(street) LIKE '%gässele'
		OR LOWER(street) LIKE '%gässele %'
		OR LOWER(street) LIKE '%gässle'
		OR LOWER(street) LIKE '%gässli'
		OR LOWER(street) LIKE '%gässli %'
		OR LOWER(street) LIKE '%gassl'
		OR LOWER(street) LIKE '%gassl %'
		OR LOWER(street) LIKE '%gäßchen'
		OR LOWER(street) LIKE '%gäßchen %'
		OR LOWER(street) LIKE '%gaßl'
		OR LOWER(street) LIKE '%gaßl %'
		OR LOWER(street) LIKE '%weg'
		OR LOWER(street) LIKE '%weg %'
		OR LOWER(street) LIKE '%ring'
		OR LOWER(street) LIKE '%ring %'
		OR LOWER(street) LIKE '%-ring'
		OR LOWER(street) LIKE '%-ring %'
		OR LOWER(street) LIKE '% ring'
		OR LOWER(street) LIKE '% ring %'
		OR LOWER(street) LIKE '%gürtel'
		OR LOWER(street) LIKE '%gürtel %'
		OR LOWER(street) LIKE '%promenade'
		OR LOWER(street) LIKE '%promenade %'
		OR LOWER(street) LIKE '%kai'
		OR LOWER(street) LIKE '%kai %'
		OR LOWER(street) LIKE '%allee'
		OR LOWER(street) LIKE '%allee %'
		OR LOWER(street) LIKE '%park'
		OR LOWER(street) LIKE '%park %'
		OR LOWER(street) LIKE '%lände'
		OR LOWER(street) LIKE '%lände %'
		OR LOWER(street) LIKE '%passage'
		OR LOWER(street) LIKE '%passage %'
		OR LOWER(street) LIKE '%brücke'
		OR LOWER(street) LIKE '%brücke %'
		OR LOWER(street) LIKE '%siedlung'
		OR LOWER(street) LIKE '%siedlung %'
		OR LOWER(street) LIKE '%platz'
		OR LOWER(street) LIKE '%platz %'
		OR LOWER(street) LIKE '%platzl'
		OR LOWER(street) LIKE '%platzl %'
		OR LOWER(street) LIKE '%tunnel'
		OR LOWER(street) LIKE '%tunnel %'
		OR LOWER(street) LIKE '%blick'
		OR LOWER(street) LIKE '%blick %'
		OR LOWER(street) LIKE '%bühel'
		OR LOWER(street) LIKE '%bühel %'
		OR LOWER(street) LIKE '%wies'
		OR LOWER(street) LIKE '%wies %'
		OR LOWER(street) LIKE '%wiese'
		OR LOWER(street) LIKE '%wiese %'
		OR LOWER(street) LIKE '%steig'
		OR LOWER(street) LIKE '%steig %'
		OR LOWER(street) LIKE '%steg'
		OR LOWER(street) LIKE '%steg %'
		OR LOWER(street) LIKE '%lehen'
		OR LOWER(street) LIKE '%lehen %'
		OR LOWER(street) LIKE '%mahd'
		OR LOWER(street) LIKE '%mahd %'
		OR LOWER(street) LIKE '%rain'
		OR LOWER(street) LIKE '%rain %'
		OR LOWER(street) LIKE '%anger'
		OR LOWER(street) LIKE '%anger %'
		OR LOWER(street) LIKE '%zeile'
		OR LOWER(street) LIKE '%zeile %'
		OR LOWER(street) LIKE '%ried'
		OR LOWER(street) LIKE '%ried %'
		OR LOWER(street) LIKE '%winkel'
		OR LOWER(street) LIKE '%winkel %'
		OR LOWER(street) LIKE '%winkl'
		OR LOWER(street) LIKE '%winkl %'
		OR LOWER(street) LIKE '%breite'
		OR LOWER(street) LIKE '%breite %'
		OR LOWER(street) LIKE '%hang'
		OR LOWER(street) LIKE '%hang %'
		OR LOWER(street) LIKE '%grund'
		OR LOWER(street) LIKE '%grund %'
		OR LOWER(street) LIKE '%leite'
		OR LOWER(street) LIKE '%leite %'
		OR LOWER(street) LIKE '%leiten'
		OR LOWER(street) LIKE '%leiten %'
		OR LOWER(street) LIKE '%leithen'
		OR LOWER(street) LIKE '%leithen %'
		OR LOWER(street) LIKE '%stiege'
		OR LOWER(street) LIKE '%stiege %'
		OR LOWER(street) LIKE '%stätte'
		OR LOWER(street) LIKE '%stätte %'
		OR LOWER(street) LIKE '% au'
		OR LOWER(street) LIKE '% au %'
		OR LOWER(street) LIKE 'bei d%'
		OR LOWER(street) LIKE 'beim %'
		OR LOWER(street) LIKE 'am %'
		OR LOWER(street) LIKE 'an %'
		OR LOWER(street) LIKE 'auf d%'
		OR LOWER(street) LIKE 'im %'
		OR LOWER(street) LIKE 'in %'
		OR LOWER(street) LIKE 'unter d%'
		OR LOWER(street) LIKE 'zu %'
		OR LOWER(street) LIKE 'zum %'
		OR LOWER(street) LIKE 'zur %'
		OR LOWER(street) LIKE 'untere %'
		OR LOWER(street) LIKE 'unterer %'
		OR LOWER(street) LIKE 'unteres %'
		OR LOWER(street) LIKE 'unterm %'
		OR LOWER(street) LIKE 'obere %'
		OR LOWER(street) LIKE 'oberer %'
		OR LOWER(street) LIKE 'oberes %'
		OR LOWER(street) LIKE 'hinter d%'
		OR LOWER(street) LIKE 'ob d%'
		OR LOWER(street) LIKE 'vorm %'
		OR LOWER(street) LIKE 'hinter %'

		-- Special street names that are not recognizable as streets as such just by their name.
		-- Please submit a pull request if you know more examples!
		-- This is especially common in Vorarlberg (see Andelsbuch, for example).
		OR street IN (
		  'Bofel', 'Buxera', 'Gugger Nussbaum', 'Schufla', 'Bola', 'Breite', 'Alberau', 'Gehren', 'Grünegger', 'Binsenfeld',
		  'Blumenau', 'Auf Litschis', 'Polder', 'Bungat', 'Riedle', 'Herrenfeld', 'Riedgarten', 'Liebera', 'Mühlwasen',
		  'Garazerfeld', 'Hasenau', 'Gässli', 'Neugebäude', 'Melans', 'Ranser Feld', 'Winkelgarten', 'Winklfeld', 'Itter',
		  'Grund', 'Grunholz', 'Wirth', 'Ach', 'Ruhmanen', 'Gaß', 'Scheidbuchen', 'Fahl', 'Buchen', 'Hüngen', 'Loch',
		  'Heidegg', 'Bauern', 'Amtsschmiedhöhe', 'Föhrenwald', 'Frauental', 'Fröschlpoint', 'Marienpark',
		  'Graben Amstetten', 'Graben Ulmerfeld', 'Platte', 'Daliebis', 'Bazol', 'Haslat', 'Schüttenacker',
		  'Graf-Rudolf-Wuhrgang', 'Graf-Hugo-Wuhrgang', 'Churer Tor', 'Gempala', 'Motta', 'Gosta', 'Troja', 'Untere Gosta',
		  'Obere Gosta', 'Kilknerwald', 'Bonawinkel', 'Inner Tobel', 'Sprisaloch', 'Zerfall', 'Boda', 'Güatli', 'Floßländ',
		  'Quellenhof', 'Hoher Markt', 'Walchsee', 'Ringmauer', 'Conrad-Lester-Hof', 'Großmühlhäuser', 'Lötz'
		)
	)
	AND
	(
    -- Places that end with "ring" but are not streets for sure.
    street NOT IN (
      'Badhöring', 'Biedring', 'Daring', 'Dobring', 'Ebring', 'Ehring', 'Engljähring', 'Euring',
      'Evangelischer Friedhof Simmering', 'Feistring', 'Felbring', 'Feuerhalle Simmering', 'Feuring', 'Fischering',
      'Fischhamering', 'Födering', 'Gadering', 'Gattring', 'Geigering', 'Gemering', 'Giering', 'Gimpering',
      'Ginshöring', 'Gunsering', 'Guttaring', 'Gössering', 'Habring', 'Hallenbad Simmering', 'Haudering', 'hiering',
      'Hilkering', 'Hintering', 'Hintring', 'Höring', 'Ingering II', 'Innernöring', 'Jauring', 'Kaffring', 'Kellnering',
      'Kleinsemmering', 'Kring', 'Köfering', 'Kühnring', 'Liedering', 'Littring', 'Mahring', 'Mairing', 'Marchtring',
      'Marchtring', 'Mittergafring', 'Mähring', 'Mödring', 'Mühring', 'Niederbairing', 'Oberbairing', 'Obergafring',
      'Oberjahring', 'Oberkansering', 'Oberring', 'Oberrühring', 'Oberschöfring', 'Ochsenharing', 'Olsaring', 'Pehring',
      'Pengering', 'Pesenlittring', 'Pöbring', 'Pühring', 'Rackering', 'Ragering', 'Reichering', 'Reitering', 'Rubring',
      'Rühring', 'Schillering', 'Schnittering', 'Schoppering', 'Seiring', 'Semering', 'Semmering', 'Seyring',
      'Silbering', 'Sindhöring', 'Stamering', 'Steiring', 'Unering', 'Unterkansering', 'Unterpassering', 'Uring',
      'Vordernöring', 'Wahring', 'Waidring', 'Walkering', 'Wassering', 'Wienering', 'Wolfring', 'Wöbring', 'Wögring',
      'Wölzing-Fischering', 'Zintring', 'Zwaring', 'Zwischensimmering', 'Zöbring',

      -- Places that end with "rain" but are not streets for sure.
      'Halbenrain', 'Achrain', 'Draurein', 'Harrain', 'Hochrain', 'Hungerrain', 'Hungerrain', 'Niedermauern-Rain',
      'Podrain', 'Rotrain', 'Sellrain', 'Silberrain', 'Unterkrain', 'Wagrain',

      -- Places that end with "ried" but are not streets for sure.
      'Ritzenried',

      -- Places that end with "winkl" or "winkel" but are not streets for sure.
      'Auwinkl',

      -- Places that end with "hang" but are not streets for sure.
      'Anhang',

      -- Places that end with "grund" but are not streets for sure.
      'Schöngrund', 'Zemmgrund', 'Zillergrund', 'Höllgrund',

      -- Places that end with "leite", leiten" or "leithen" but are not streets for sure.
      'Kohlleiten', 'Hundertleiten', 'Loderleiten',

      -- Places that end with "steg" but are not streets for sure.
      'Hochsteg', 'Hohensteg',

      -- Places where the whole municipality is supposed to have only streets and not localities, with the following exceptions.
      'Madau'

      -- Not sure with these.
      -- 'Bergfried'
		)
	)
--GROUP BY municipality, street ORDER BY municipality, street
;
