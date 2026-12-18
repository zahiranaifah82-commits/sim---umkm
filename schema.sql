CREATE DATABASE IF NOT EXISTS sim_umkm
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE sim_umkm;

CREATE TABLE IF NOT EXISTS tenants (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL,
    owner_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(190) NOT NULL,
    subscription_status ENUM('trial', 'active', 'suspended', 'expired') NOT NULL DEFAULT 'trial',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tenants_slug (slug),
    UNIQUE KEY uq_tenants_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'tenant_admin', 'staff', 'courier', 'customer') NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_id_tenant (id, tenant_id),
    KEY idx_users_tenant_role (tenant_id, role, status),
    CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS districts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    district_name VARCHAR(100) NOT NULL,
    subdistrict_name VARCHAR(100) NOT NULL,
    postal_code VARCHAR(10) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_district_subdistrict (district_name, subdistrict_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS merchant_locations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    district_id BIGINT UNSIGNED NOT NULL,
    address_detail VARCHAR(255) NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_locations_id_tenant (id, tenant_id),
    KEY idx_locations_tenant_active (tenant_id, is_active),
    CONSTRAINT fk_locations_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_locations_district FOREIGN KEY (district_id) REFERENCES districts (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_id_tenant (id, tenant_id),
    UNIQUE KEY uq_categories_tenant_name (tenant_id, name),
    CONSTRAINT fk_categories_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(12, 2) NOT NULL,
    image_url VARCHAR(500) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_products_id_tenant (id, tenant_id),
    KEY idx_products_tenant_available (tenant_id, is_available),
    CONSTRAINT fk_products_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id, tenant_id) REFERENCES categories (id, tenant_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_addons (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    additional_price DECIMAL(12, 2) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_addons_id_tenant (id, tenant_id),
    KEY idx_addons_product_tenant (product_id, tenant_id),
    CONSTRAINT fk_addons_product FOREIGN KEY (product_id, tenant_id) REFERENCES products (id, tenant_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inventories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inventories_product (tenant_id, product_id),
    CONSTRAINT fk_inventories_product FOREIGN KEY (product_id, tenant_id) REFERENCES products (id, tenant_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    courier_id BIGINT UNSIGNED NULL,
    invoice_number VARCHAR(50) NOT NULL,
    order_status ENUM('pending', 'confirmed', 'cooking', 'ready_for_pickup', 'on_delivery', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    subtotal_price DECIMAL(12, 2) NOT NULL,
    delivery_fee DECIMAL(12, 2) NOT NULL,
    total_price DECIMAL(12, 2) NOT NULL,
    delivery_address VARCHAR(500) NOT NULL,
    delivery_district_id BIGINT UNSIGNED NULL,
    delivery_latitude DECIMAL(10, 7) NOT NULL,
    delivery_longitude DECIMAL(10, 7) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_invoice (invoice_number),
    UNIQUE KEY uq_orders_id_tenant (id, tenant_id),
    KEY idx_orders_tenant_status_date (tenant_id, order_status, created_at),
    KEY idx_orders_customer_date (customer_id, created_at),
    KEY idx_orders_courier_status (courier_id, order_status),
    CONSTRAINT fk_orders_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users (id),
    CONSTRAINT fk_orders_courier FOREIGN KEY (courier_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_district FOREIGN KEY (delivery_district_id) REFERENCES districts (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(12, 2) NOT NULL,
    notes VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_order_items_id_tenant (id, tenant_id),
    KEY idx_order_items_order_tenant (order_id, tenant_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id, tenant_id) REFERENCES orders (id, tenant_id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id, tenant_id) REFERENCES products (id, tenant_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_item_addons (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    order_item_id BIGINT UNSIGNED NOT NULL,
    addon_id BIGINT UNSIGNED NULL,
    addon_name VARCHAR(120) NOT NULL,
    additional_price DECIMAL(12, 2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_item_addons_item (order_item_id, tenant_id),
    CONSTRAINT fk_order_item_addons_item FOREIGN KEY (order_item_id, tenant_id) REFERENCES order_items (id, tenant_id) ON DELETE CASCADE,
    CONSTRAINT fk_order_item_addons_source FOREIGN KEY (addon_id, tenant_id) REFERENCES product_addons (id, tenant_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transactions_ledger (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    description VARCHAR(255) NOT NULL,
    reference_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ledger_order_income (tenant_id, type, reference_id),
    KEY idx_ledger_tenant_date (tenant_id, created_at),
    CONSTRAINT fk_ledger_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    payment_gateway VARCHAR(80) NOT NULL DEFAULT 'Manual',
    gateway_transaction_id VARCHAR(150) NULL,
    amount DECIMAL(12, 2) NOT NULL,
    payment_method ENUM('qris', 'virtual_account', 'ewallet', 'cash', 'manual_transfer') NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed', 'expired', 'refunded') NOT NULL DEFAULT 'pending',
    paid_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payments_order (order_id),
    KEY idx_payments_tenant_status (tenant_id, payment_status),
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id, tenant_id) REFERENCES orders (id, tenant_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO districts (district_name, subdistrict_name, postal_code) VALUES
('Bumi Waras', 'Sukaraja', '35225'),
('Enggal', 'Pelita', '35111'),
('Kedamaian', 'Tanjung Agung Raya', '35122'),
('Kedaton', 'Kedaton', '35141'),
('Kemiling', 'Sumber Rejo', '35153'),
('Labuhan Ratu', 'Kampung Baru', '35142'),
('Langkapura', 'Langkapura', '35154'),
('Panjang', 'Karang Maritim', '35241'),
('Rajabasa', 'Rajabasa', '35144'),
('Sukabumi', 'Sukabumi', '35134'),
('Sukarame', 'Sukarame', '35131'),
('Tanjung Karang Barat', 'Sukadanaham', '35157'),
('Tanjung Karang Pusat', 'Palapa', '35116'),
('Tanjung Karang Timur', 'Kota Baru', '35121'),
('Tanjung Senang', 'Way Kandis', '35141'),
('Teluk Betung Barat', 'Kuripan', '35231'),
('Teluk Betung Selatan', 'Teluk Betung', '35221'),
('Teluk Betung Timur', 'Kota Karang', '35236'),
('Teluk Betung Utara', 'Gunung Mas', '35211'),
('Way Halim', 'Way Halim Permai', '35135');
