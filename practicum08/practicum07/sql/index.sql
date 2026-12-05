USE practicum4;

EXPLAIN SELECT * FROM plants WHERE watering_interval_days = 7;

CREATE INDEX idx_plants_watering_interval ON plants (watering_interval_days);

EXPLAIN SELECT * FROM plants WHERE watering_interval_days = 7;
