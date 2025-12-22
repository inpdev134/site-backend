DROP VIEW IF EXISTS cars_view;
CREATE VIEW cars_view AS
SELECT LOWER(HEX(CRC32(CONCAT(c.source_name, c.source_id)))) AS `car_id`,
       b.`key`                                               AS brand,
       b.name                                                AS brand_name,
       m.`key`                                               AS model,
       m.name                                                AS model_name,
       g.`key`                                               AS generation,
       g.name                                                AS generation_name,
       mo.`key`                                              AS modification,
       eq.`key`                                              AS equipment_set,
       eq.name                                               AS equipment_set_name,
       c.model_version_key,
       bod.`key`                                             AS body,
       bod.name                                              AS body_name,
       c.price                                               AS price,
       c.base_price                                          AS base_price,
       c.source_name                                         AS source_name,
       c.source_id                                           AS source_id,
       c.is_used,
       c.availability,
       mv.edition,
       mv.doors,
       mv.offers_price_average,
       mv.seats,
       m.class,
       mv.width,
       mv.height,
       mv.front_track_width,
       mv.back_track_width,
       mo.volume,
       mo.volume_litres,
       mo.engine_type,
       mo.drive,
       mo.transmission,
       mo.gear_value,
       mo.horse_power,
       mo.kvt_power,
       mo.feeding,
       mo.engine_feeding,
       mo.cylinders_order,
       mo.engine_order,
       mo.cylinders_value,
       mo.valves,
       mo.diametr,
       mo.piston_stroke,
       mo.compression,
       mo.moment,
       mo.moment_rpm,
       mo.max_speed,
       mo.time_to_100,
       mo.consumption_mixed,
       mo.consumption_hiway,
       mo.consumption_city,
       mo.petrol_type,
       mo.emission_euro_class,
       mo.fuel_emission,
       mo.weight,
       mo.full_weight,
       mo.trunks_min_capacity,
       mo.trunks_max_capacity,
       mo.wheel_base,
       mo.clearance,
       mo.wheel_size,
       mo.back_brake,
       mo.front_brake,
       mo.front_suspension,
       mo.back_suspension,
       g.year_start,
       g.year_end,
       cu.vin,
       cu.year,
       cu.color,
       cu.owners,
       cu.run,
       cu.images
FROM cars c
         INNER JOIN autodb.versions v
                    ON c.model_version_key = v.model_version_key AND c.modification_key = v.modification_key AND
                       c.equipment_set_key = v.equipment_set_key
         INNER JOIN autodb.modifications mo
                    ON mo.`key` = v.modification_key AND mo.model_version_key = v.model_version_key
         INNER JOIN autodb.equipment_sets eq
                    ON c.model_version_key = eq.model_version_key AND c.equipment_set_key = eq.`key`
         INNER JOIN autodb.model_versions mv ON mv.`key` = v.model_version_key
         INNER JOIN autodb.bodies bod ON mv.body_key = bod.`key`
         INNER JOIN autodb.generations g
                    ON mv.model_key = g.model_key AND mv.brand_key = g.brand_key AND mv.generation_key = g.`key`
         INNER JOIN autodb.brands b ON mv.brand_key = b.`key`
         INNER JOIN autodb.models m ON mv.brand_key = m.brand_key AND mv.model_key = m.`key`
         LEFT JOIN cars_used cu ON c.id = cu.car_id;

DROP PROCEDURE IF EXISTS fill_aggregate_equipment_set;
CREATE PROCEDURE fill_aggregate_equipment_set()
BEGIN
    TRUNCATE aggregate_equipments_set;
    INSERT INTO aggregate_equipments_set (model_version_key, equipment_set_key, equipment_items)
    SELECT eq.model_version_key,
           eq.equipment_set_key,
           JSON_ARRAYAGG(JSON_OBJECT('key', eq.key, 'name', eq.name, 'price', eq.price)) AS eq_items_names
    FROM (SELECT *
          FROM autodb.equipments_set_items esi
                   LEFT JOIN autodb.equipments_items ei ON esi.equipment_item_key = ei.`key`) AS eq
    GROUP BY eq.model_version_key, eq.equipment_set_key;
END;