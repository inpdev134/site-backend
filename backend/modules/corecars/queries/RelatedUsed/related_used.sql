SELECT c.*, 0 as r FROM cars c
INNER JOIN cars c1 ON c1.car_id = {CAR_ID}
WHERE c.model_version_key = c1.model_version_key
  AND c.modification = c1.modification
  AND c.year BETWEEN c1.year - 1 AND c1.year + 1
  AND c.run BETWEEN c1.run * 0.1 AND c1.run
  AND c.car_id != c1.car_id
  AND c.color = c1.color

UNION
SELECT c.*, 1 as r FROM cars c
INNER JOIN cars c1 ON c1.car_id = {CAR_ID}
WHERE c.model_version_key = c1.model_version_key
  AND c.modification = c1.modification
  AND c.year BETWEEN c1.year - 1 AND c1.year + 1
  AND c.run BETWEEN c1.run * 0.1 AND c1.run
  AND c.car_id != c1.car_id
  AND c.color != c1.color

########## 2

UNION
SELECT c.*, 2 as r FROM cars c
INNER JOIN cars c1 ON c1.car_id = {CAR_ID}
WHERE c.model_version_key = c1.model_version_key
  AND c.year BETWEEN c1.year - 1 AND c1.year + 1
  AND c.car_id != c1.car_id
  AND c.color = c1.color

UNION
SELECT c.*, 3 as r FROM cars c
INNER JOIN cars c1 ON c1.car_id = {CAR_ID}
WHERE c.model_version_key = c1.model_version_key
  AND c.year BETWEEN c1.year - 1 AND c1.year + 1
  AND c.car_id != c1.car_id
  AND c.color != c1.color

########## 3

UNION
SELECT c.*, 4 as r FROM cars c
INNER JOIN cars c1 ON c1.car_id = {CAR_ID}
WHERE c.class = c1.class
  AND c.body = c1.body
  AND c.price BETWEEN c1.price * 0.8 AND c1.price * 1.2
  AND c.model_version_key != c1.model_version_key