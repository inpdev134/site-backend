SELECT {SELECT_STRING}
FROM cars c
INNER JOIN cars c1 ON c1.car_id = {CAR_ID}
WHERE c.class = c1.class
  AND c.body = c1.body
  AND c.price BETWEEN c1.price * 0.8 AND c1.price * 1.2
  AND c.model_version_key != c1.model_version_key
  AND c.brand = c1.brand
  AND c.type != 'virtual'