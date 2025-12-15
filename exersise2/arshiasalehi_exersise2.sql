CREATE DATABASE IF NOT EXISTS arshiasalehi_Exercise2DB;
USE arshiasalehi_Exercise2DB;

CREATE TABLE IF NOT EXISTS supplies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory (
    supply_id INT NOT NULL,
    quarter VARCHAR(10) NOT NULL,
    quantity INT NOT NULL,
    PRIMARY KEY (supply_id, quarter),
    CONSTRAINT fk_inventory_supply FOREIGN KEY (supply_id) REFERENCES supplies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO supplies (name) VALUES
('Notebooks'), ('Pens'), ('Calculators'), ('Pencils')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO inventory (supply_id, quarter, quantity)
SELECT s.id, v.q, v.qty
FROM supplies s
JOIN (
    SELECT 'Notebooks' AS name, 'Q1' AS q, 250 AS qty UNION ALL
    SELECT 'Notebooks', 'Q2', 180 UNION ALL
    SELECT 'Notebooks', 'Q3', 220 UNION ALL
    SELECT 'Notebooks', 'Q4', 200 UNION ALL
    SELECT 'Pens', 'Q1', 500 UNION ALL
    SELECT 'Pens', 'Q2', 450 UNION ALL
    SELECT 'Pens', 'Q3', 480 UNION ALL
    SELECT 'Pens', 'Q4', 470 UNION ALL
    SELECT 'Calculators', 'Q1', 80 UNION ALL
    SELECT 'Calculators', 'Q2', 65 UNION ALL
    SELECT 'Calculators', 'Q3', 75 UNION ALL
    SELECT 'Calculators', 'Q4', 90 UNION ALL
    SELECT 'Pencils', 'Q1', 300 UNION ALL
    SELECT 'Pencils', 'Q2', 280 UNION ALL
    SELECT 'Pencils', 'Q3', 310 UNION ALL
    SELECT 'Pencils', 'Q4', 290
) AS v ON v.name = s.name
ON DUPLICATE KEY UPDATE quantity = VALUES(quantity);
