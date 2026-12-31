-- Group Elite – Payment Management Module (Member 6: Yitbarek Zeleke, 3364/17)
-- Matches the existing `payments` table in database/food_ordering_system_master.sql.
-- Do NOT drop or alter the team table; this file is safe if run after the master SQL.
--
-- Mapping notes:
--   - Customer owner is resolved via JOIN orders ON payments.order_id = orders.id (orders.customer_id).
--   - Food subtotal is orders.food_total; delivery fee is orders.delivery_fee.
--   - orders.total_amount is the final payable amount (food_total + delivery_fee).
--   - Delivery zones live in `delivery_zones` (Near 30, Middle 60, Far 100 ETB; free >= 1000 ETB).
--   - Online payments are simulated transactions (no real banking credentials collected).
--   - Payment reference formats stored in transaction_reference:
--       COD-YYYYMMDD-XXXXXXXX
--       ONL-TELEBIRR-YYYYMMDD-XXXXXXXX
--       ONL-CBE-YYYYMMDD-XXXXXXXX
--       ONL-CARD-YYYYMMDD-XXXXXXXX
--   - Duplicate active payments (pending/completed) are blocked inside a transaction
--     using SELECT ... FOR UPDATE on the parent orders row.

CREATE TABLE IF NOT EXISTS `payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `payment_method` enum('cash_on_delivery','online') COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_status` enum('pending','completed','failed') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `amount` decimal(10,2) NOT NULL,
  `transaction_reference` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_payments_order` (`order_id`),
  CONSTRAINT `fk_payments_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
