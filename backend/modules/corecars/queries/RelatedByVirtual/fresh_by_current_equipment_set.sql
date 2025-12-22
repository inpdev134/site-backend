SELECT {SELECT_STRING}
FROM cars c
INNER JOIN cars c1 ON c1.car_id = {CAR_ID}
WHERE c.model_version_key = c1.model_version_key
  AND c.equipment_set = c1.equipment_set
  AND c.type != 'virtual'
  AND c.car_id != c1.car_id
  AND c.run <= {RUN}
  AND c.year >= {YEAR}
  AND c.car_id NOT IN (
    SELECT c.car_id
    FROM cars c
             INNER JOIN cars c1 ON c1.car_id = {CAR_ID}
    WHERE c.model_version_key = c1.model_version_key
      AND c.modification = c1.modification
      AND c.equipment_set = c1.equipment_set
      AND c.type != 'virtual'
      AND c.car_id != c1.car_id
      AND c.run <= {RUN}
      AND c.year >= {YEAR}

    UNION

    SELECT c.car_id
    FROM cars c
             INNER JOIN cars c1 ON c1.car_id = {CAR_ID}
    WHERE c.model_version_key = c1.model_version_key
      AND c.modification = c1.modification
      AND c.type != 'virtual'
      AND c.car_id != c1.car_id
      AND c.run <= {RUN}
      AND c.year >= {YEAR}
    )