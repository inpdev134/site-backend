SELECT {SELECT_STRING}
FROM cars c
INNER JOIN cars c1 ON c1.car_id = {CAR_ID}
WHERE c.type = 'virtual'
AND c.model_version_key = c1.model_version_key
AND c.car_id IN (
    SELECT excludedeq.car_id
    FROM (
             SELECT MIN(cars.price) AS price, cars.equipment_set, MIN(cars.car_id) AS car_id
             FROM cars
             WHERE cars.equipment_set NOT IN ( #
                 {SUB_QUERY_EQ_EXCLUDED}
             ) #
               AND cars.model_version_key = c.model_version_key
               AND cars.type = 'virtual'
             GROUP BY cars.equipment_set

         ) AS excludedeq
    ORDER BY excludedeq.price
)