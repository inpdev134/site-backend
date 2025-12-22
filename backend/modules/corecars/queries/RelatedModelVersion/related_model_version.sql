#   fresh: всё по model_version_key
SELECT c.*, 0 AS r
FROM cars c
WHERE c.model_version_key = {MODEL_VERSION_KEY}
  AND c.type != 'virtual'
  AND c.run <= {RUN}
  AND c.year >= {YEAR}

#   virtual: то, что недостаёт во фреш по комплектации
UNION
SELECT c.*, 1 AS r
FROM cars c
WHERE c.model_version_key = {MODEL_VERSION_KEY}
  AND c.type = 'virtual'
  AND c.car_id IN (
    SELECT excludedeq.car_id
    FROM (
             SELECT MIN(cars.price) AS price, cars.equipment_set, MIN(cars.car_id) AS car_id
             FROM cars
             WHERE cars.equipment_set NOT IN ( #
                 SELECT c.equipment_set
                 FROM cars c
                 WHERE c.model_version_key = {MODEL_VERSION_KEY}
                   AND c.type != 'virtual'
                   AND c.run <= {RUN}
                   AND c.year >= {YEAR}
             ) #
               AND cars.model_version_key = {MODEL_VERSION_KEY}
               AND cars.type = 'virtual'
             GROUP BY cars.equipment_set

         ) AS excludedeq
    ORDER BY excludedeq.price
)

#   fresh: по цене
UNION
SELECT c.*, 2 AS r
FROM cars                      c
         INNER JOIN virtual_view v ON v.model_version_key = {MODEL_VERSION_KEY}
WHERE c.type != 'virtual'
  AND c.run <= {RUN}
  AND c.year >= {YEAR}
  AND c.price BETWEEN v.price * 0.8 AND v.price * 1.2

#  спецпредложения: по model_version_key
UNION
SELECT c.*, 3 AS r
FROM cars                      c
WHERE c.type != 'virtual'
  AND c.hot_offer = 1
  AND c.model_version_key = {MODEL_VERSION_KEY}