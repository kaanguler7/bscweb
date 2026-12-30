-- One anonymous daily count per event and product. Product 0 is for cart/search events.
-- No foreign key: no-results and cart events are independent of any product.
CREATE TABLE IF NOT EXISTS daily_shop_metrics (
  metric_date DATE NOT NULL,
  event_name ENUM('view_item', 'no_results', 'add_to_cart', 'whatsapp_click', 'begin_checkout') NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  event_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (metric_date, event_name, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
