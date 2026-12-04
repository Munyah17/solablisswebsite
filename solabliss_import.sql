-- Solabliss full phpMyAdmin import file
-- Select your cPanel MySQL database in phpMyAdmin, then use Import > Choose File > this file.
-- This file creates all tables and seeds the initial admin user, appliances, projects, products, settings, leads and net metering records.
-- Do NOT import into a database that already has live data unless you intend to add duplicate seed rows.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- Users table
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `role` enum('admin','staff','client') NOT NULL DEFAULT 'client',
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Projects table
CREATE TABLE IF NOT EXISTS `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `client` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `category` enum('Domestic','Commercial','Industrial','Consulting') DEFAULT 'Commercial',
  `capacity_kw` decimal(10,2) DEFAULT NULL,
  `description` text,
  `status` varchar(50) DEFAULT 'Completed',
  `featured` tinyint(1) DEFAULT 0,
  `completed_at` date DEFAULT NULL,
  `town` varchar(100) DEFAULT NULL,
  `site_name` varchar(255) DEFAULT NULL,
  `existing_setup` text,
  `client_need` text,
  `equipment_json` text,
  `price` decimal(10,2) DEFAULT 0,
  `install_date` date DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Appliances table
CREATE TABLE IF NOT EXISTS `appliances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `watts` decimal(10,2) NOT NULL,
  `surge` decimal(10,2) DEFAULT 1.00,
  `category` varchar(50) DEFAULT 'General',
  `default_hours` decimal(10,2) DEFAULT 1.00,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit requests table
CREATE TABLE IF NOT EXISTS `audit_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `property_type` varchar(50) DEFAULT NULL,
  `appliances_json` text,
  `daily_kwh` decimal(10,2) DEFAULT NULL,
  `estimate_json` text,
  `status` varchar(50) DEFAULT 'New',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quotes table
CREATE TABLE IF NOT EXISTS `quotes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ref` varchar(50) DEFAULT NULL,
  `client_id` int(11) DEFAULT NULL,
  `client_name` varchar(255) NOT NULL,
  `client_email` varchar(255) DEFAULT NULL,
  `client_phone` varchar(50) DEFAULT NULL,
  `system_type` varchar(50) DEFAULT NULL,
  `estimate_json` text,
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `vat` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) DEFAULT 0.00,
  `status` enum('Draft','Sent','Accepted','Rejected','Invoiced') DEFAULT 'Draft',
  `notes` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ref` (`ref`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `quotes_client_id_fk` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quote items table
CREATE TABLE IF NOT EXISTS `quote_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quote_id` int(11) NOT NULL,
  `item` varchar(255) NOT NULL,
  `qty` decimal(10,2) DEFAULT 1.00,
  `unit_price` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `quote_id` (`quote_id`),
  CONSTRAINT `quote_items_quote_id_fk` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invoices table
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ref` varchar(50) DEFAULT NULL,
  `quote_id` int(11) DEFAULT NULL,
  `client_name` varchar(255) NOT NULL,
  `client_email` varchar(255) DEFAULT NULL,
  `client_phone` varchar(50) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `vat` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) DEFAULT 0.00,
  `paid` decimal(10,2) DEFAULT 0.00,
  `status` enum('Unpaid','Part-Paid','Paid','Cancelled') DEFAULT 'Unpaid',
  `due_date` date DEFAULT NULL,
  `notes` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ref` (`ref`),
  KEY `quote_id` (`quote_id`),
  CONSTRAINT `invoices_quote_id_fk` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invoice items table
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` int(11) NOT NULL,
  `item` varchar(255) NOT NULL,
  `qty` decimal(10,2) DEFAULT 1.00,
  `unit_price` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`),
  CONSTRAINT `invoice_items_invoice_id_fk` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` varchar(50) DEFAULT NULL,
  `note` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`),
  CONSTRAINT `payments_invoice_id_fk` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages table
CREATE TABLE IF NOT EXISTS `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `body` text,
  `status` varchar(50) DEFAULT 'New',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings table
CREATE TABLE IF NOT EXISTS `settings` (
  `key` varchar(100) NOT NULL,
  `value` text,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Visitors table
CREATE TABLE IF NOT EXISTS `visitors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session` varchar(100) DEFAULT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `ua` varchar(500) DEFAULT NULL,
  `path` varchar(255) DEFAULT NULL,
  `referrer` varchar(500) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Leads table
CREATE TABLE IF NOT EXISTS `leads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `need` varchar(100) DEFAULT 'general inquiry',
  `source` varchar(100) DEFAULT 'website',
  `subscribed` tinyint(1) DEFAULT 1,
  `status` varchar(50) DEFAULT 'New',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Newsletters table
CREATE TABLE IF NOT EXISTS `newsletters` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject` varchar(255) DEFAULT NULL,
  `body` text,
  `audience` varchar(50) DEFAULT NULL,
  `sent_count` int(11) DEFAULT 0,
  `recipients_json` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SMS log table
CREATE TABLE IF NOT EXISTS `sms_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone` varchar(50) DEFAULT NULL,
  `message` text,
  `status` varchar(50) DEFAULT 'queued',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Net metering table
CREATE TABLE IF NOT EXISTS `net_metering` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `site_name` varchar(255) DEFAULT NULL,
  `client` varchar(255) DEFAULT NULL,
  `period` varchar(50) DEFAULT NULL,
  `imported_kwh` decimal(10,2) DEFAULT 0.00,
  `exported_kwh` decimal(10,2) DEFAULT 0.00,
  `rate_import` decimal(10,2) DEFAULT 0.12,
  `rate_export` decimal(10,2) DEFAULT 0.09,
  `notes` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Assessments table
CREATE TABLE IF NOT EXISTS `assessments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `roof_type` varchar(100) DEFAULT NULL,
  `roof_area` varchar(100) DEFAULT NULL,
  `shading` varchar(100) DEFAULT NULL,
  `phase` varchar(50) DEFAULT NULL,
  `existing_system` text,
  `access_notes` text,
  `findings` text,
  `recommendation` text,
  `assessor` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Draft',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Products table
CREATE TABLE IF NOT EXISTS `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` enum('panel','inverter','battery','controller','other') NOT NULL,
  `brand` varchar(255) NOT NULL,
  `model` varchar(255) NOT NULL,
  `spec` varchar(255) DEFAULT NULL,
  `capacity_w` decimal(10,2) DEFAULT 0.00,
  `capacity_kwh` decimal(10,2) DEFAULT 0.00,
  `price` decimal(10,2) DEFAULT 0.00,
  `preferred` tinyint(1) DEFAULT 0,
  `active` tinyint(1) DEFAULT 1,
  `warranty_years` decimal(10,2) DEFAULT 0.00,
  `efficiency` decimal(10,2) DEFAULT 0.00,
  `dimensions` varchar(100) DEFAULT NULL,
  `weight_kg` decimal(10,2) DEFAULT 0.00,
  `tech_specs_json` text,
  `supplier_ref` varchar(100) DEFAULT NULL,
  `price_updated_at` date DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed data
INSERT INTO `users` (`name`, `email`, `phone`, `role`, `password_hash`, `created_at`) VALUES
('Solabliss Admin', 'admin@solablisszimbabwe.co.zw', '+263770000000', 'admin', '$2y$10$cl2BvtIgYDZ9UHbgEWZX2eC25WUX1QPX3LnxhrZimK4YfwlWnDVDu', NOW());

INSERT INTO `appliances` (`name`, `watts`, `surge`, `category`, `default_hours`) VALUES
('LED Light (10W)', 10, 1, 'Lighting', 5),
('Ceiling Fan', 75, 1, 'Cooling', 6),
('Fridge (Medium)', 150, 2.5, 'Kitchen', 8),
('Deep Freezer', 200, 2.5, 'Kitchen', 8),
('TV 42"', 120, 1, 'Entertainment', 4),
('Decoder / Wi-Fi Router', 25, 1, 'Entertainment', 12),
('Laptop', 65, 1, 'Office', 5),
('Desktop PC', 250, 1, 'Office', 6),
('Washing Machine', 500, 2, 'Laundry', 1),
('Iron', 1200, 1, 'Laundry', 0.5),
('Microwave', 1000, 1.8, 'Kitchen', 0.3),
('Kettle', 1800, 1, 'Kitchen', 0.3),
('Electric Stove (2 plates)', 2000, 1, 'Kitchen', 1),
('Borehole Pump (0.75HP)', 560, 4, 'Pumping', 1.5),
('Borehole Pump (1.5HP)', 1100, 4, 'Pumping', 1.5),
('Geyser Element (2kW)', 2000, 1, 'Heating', 2),
('Air Conditioner (12000BTU)', 1200, 3, 'Cooling', 5),
('Security Lights', 60, 1, 'Lighting', 10),
('Gate Motor', 350, 3, 'Security', 0.2),
('CCTV System', 80, 1, 'Security', 24),
('Welding Machine', 3000, 5, 'Industrial', 1),
('Cold Room Compressor', 1500, 3.5, 'Industrial', 10),
('Water Heater / Urn', 2500, 1, 'Kitchen', 1),
('Phone Charging (x5)', 50, 1, 'General', 3),
('Printer / Copier', 400, 2, 'Office', 1);

INSERT INTO `projects` (`title`, `client`, `location`, `category`, `capacity_kw`, `description`, `status`, `featured`, `completed_at`, `town`, `site_name`, `existing_setup`, `client_need`, `equipment_json`, `price`, `install_date`) VALUES
('12kVA Residential Hybrid System', 'Private Residence', 'Borrowdale, Harare', 'Domestic', 9.9, 'Hybrid solar system with 18x550W panels, 12kVA inverter and 20kWh lithium storage — full home backup including borehole pump and security.', 'Completed', 1, '2025-11-02', 'Harare', 'Borrowdale Residence', 'Grid only, 8-12h daily outages', 'Whole-home backup incl. borehole pump, security and fridge', '[{"item":"550W Mono Panel","qty":18},{"item":"12kVA Hybrid Inverter","qty":1},{"item":"5.12kWh LiFePO4 Battery","qty":4},{"item":"DB + surge protection","qty":1}]', 14500, '2025-11-02'),
('30kW Commercial Rooftop Array', 'Retail Distribution Centre', 'Msasa, Harare', 'Commercial', 30, 'Grid-tied 30kW system offsetting 60% of daytime load; remote monitoring and net metering consultation.', 'Completed', 1, '2025-08-19', 'Harare', 'Msasa Distribution Centre', 'Grid + 100kVA diesel genset', 'Reduce daytime consumption and genset runtime', '[{"item":"550W Mono Panel","qty":54},{"item":"30kW Grid-Tied Inverter","qty":1},{"item":"Remote monitoring","qty":1}]', 22000, '2025-08-19'),
('Borehole Solar Pumping — Farm Estate', 'Agri Client', 'Mazowe', 'Industrial', 7.5, 'Solar-powered 3HP borehole pumping with elevated tank storage, irrigation timers and surge protection.', 'Completed', 1, '2026-01-27', 'Mazowe', 'Farm Estate Borehole', 'Manual borehole, no grid power', 'Reliable irrigation water supply', '[{"item":"3HP Solar Pump","qty":1},{"item":"550W Mono Panel","qty":12},{"item":"VSD Pump Controller","qty":1},{"item":"Tank level sensors","qty":2}]', 6800, '2026-01-27'),
('Factory Load Audit & 50kW Design', 'Manufacturing Plant', 'Bulawayo', 'Consulting', 50, 'Full energy audit, load profiling and engineered design for phased 50kW industrial solar rollout.', 'Completed', 0, '2026-03-14', 'Bulawayo', 'Manufacturing Plant', 'Grid + 200kVA genset', 'Energy audit and phased solar design', '[{"item":"Energy audit & load profiling","qty":1},{"item":"50kW system design pack","qty":1}]', 3500, '2026-03-14'),
('Office Block Backup Power Upgrade', 'Corporate Offices', 'CBD, Harare', 'Commercial', 15, 'Inverter + lithium upgrade for server room and critical loads; seamless changeover under 10ms.', 'Completed', 1, '2026-05-30', 'Harare', 'CBD Office Block', 'Ageing UPS units, frequent failures', 'Seamless server-room and critical-load backup', '[{"item":"15kVA Inverter","qty":1},{"item":"5kWh Lithium Modules","qty":5},{"item":"ATS <10ms","qty":1}]', 11800, '2026-05-30'),
('5kVA Starter Home System', 'Private Residence', 'Ruwa', 'Domestic', 2.75, 'Entry-level backup: lighting, entertainment, refrigeration and Wi-Fi — expandable design.', 'Completed', 0, '2026-07-11', 'Ruwa', 'Ruwa Residence', 'Grid only', 'Lights, TV, fridge and Wi-Fi backup', '[{"item":"550W Mono Panel","qty":5},{"item":"5kVA Hybrid Inverter","qty":1},{"item":"5kWh Lithium","qty":1}]', 3900, '2026-07-11'),
('20kW Safari Lodge Hybrid', 'Guest Lodge', 'Victoria Falls', 'Commercial', 20, 'Off-grid lodge power: guest rooms, kitchen and cold storage with generator interlock.', 'Completed', 1, '2025-12-08', 'Victoria Falls', 'Safari Lodge', 'Diesel genset only, high fuel cost', 'Cut diesel usage 80%, quiet nights for guests', '[{"item":"550W Mono Panel","qty":36},{"item":"20kVA Hybrid Inverter","qty":1},{"item":"10kWh Lithium","qty":3},{"item":"Genset interlock ATS","qty":1}]', 26500, '2025-12-08'),
('School Solar + Computer Lab', 'Private School', 'Mutare', 'Commercial', 8, 'Solar for admin block and 30-seat computer lab with surge-protected circuits.', 'Completed', 0, '2026-02-20', 'Mutare', 'School Campus', 'Grid only, lab unusable during outages', 'Keep computer lab and admin powered all day', '[{"item":"550W Mono Panel","qty":15},{"item":"8kVA Hybrid Inverter","qty":1},{"item":"5.12kWh LiFePO4","qty":2}]', 9200, '2026-02-20');

INSERT INTO `products` (`category`, `brand`, `model`, `spec`, `capacity_w`, `capacity_kwh`, `price`, `preferred`) VALUES
('panel', 'Longi', 'Hi-MO 6 LR5-72HPH-555M', '555W Mono PERC', 555, 0, 178, 0),
('panel', 'Jinko Solar', 'Tiger Neo N-type', '575W N-type Mono', 575, 0, 172, 1),
('panel', 'Canadian Solar', 'TOPHiKu6', '580W TOPCon', 580, 0, 185, 0),
('panel', 'JA Solar', 'DeepBlue 4.0', '550W Mono PERC', 550, 0, 158, 0),
('inverter', 'Growatt', 'SPF 5000 ES', '5kVA 48V off-grid/hybrid', 5000, 0, 650, 1),
('inverter', 'Deye', 'SUN-8K-SG04LP3', '8kW 48V hybrid', 8000, 0, 1650, 1),
('battery', 'Svolt', '5.12kWh', '51.2V 100Ah LiFePO4', 0, 5.12, 980, 1),
('battery', 'Dyness', 'A48100', '4.8kWh 48V rack', 0, 4.8, 1050, 1),
('battery', 'Pylontech', 'US5000', '4.8kWh 48V rack', 0, 4.8, 1580, 0),
('controller', 'Victron', 'SmartSolar MPPT 100/50', '50A MPPT', 0, 0, 380, 1);

INSERT INTO `settings` (`key`, `value`) VALUES
('company_name', 'Solabliss'),
('legal_name', 'Solabliss Zimbabwe Pvt Ltd'),
('tagline', 'Engineered Renewable Energy Solutions'),
('email', 'sales@solablisszimbabwe.co.zw'),
('phone', '+263 788 684 425'),
('phone_alt', '+263779200260'),
('whatsapp', '263788684425'),
('address', '24 Midlothian Avenue, Eastlea, Harare'),
('tax_reg', '2001833427 : 24919A0212025'),
('currency', 'USD'),
('vat_rate', '15.5'),
('quote_validity_days', '5'),
('payment_terms', 'Preferably we accept once off payment but not limited to installments after a deposit.\nWe don''t do Cash ON Delivery services.'),
('quote_note', 'Please note that all quotations from Solabliss are valid for 5 days from the day of issuance in that period we wish to hear from you for confirmation and way forward. Our combo packages comes with a workmanship warranty of 12 months and after sale support of a lifetime.'),
('price_panel_per_w', '0.32'),
('panel_unit_w', '550'),
('price_battery_kwh', '280'),
('price_inverter_per_w', '0.22'),
('price_controller', '180'),
('price_bos_pct', '12'),
('price_install_pct', '15'),
('price_margin_pct', '10'),
('default_sun_hours', '5.2'),
('labour_base', '150');

INSERT INTO `leads` (`name`, `phone`, `email`, `address`, `need`, `source`, `subscribed`, `status`) VALUES
('T. Mukono', '0772 111 222', 'tmukono@example.com', '12 Greendale Ave, Harare', 'new installation', 'website', 1, 'New'),
('Chisipite School', '0242 555 010', 'admin@chisipite.example', 'Chisipite, Harare', 'consulting', 'referral', 1, 'New'),
('Farm Co-op Rusape', '0778 900 300', '', 'Rusape', 'sizing', 'sizing wizard', 1, 'New');

INSERT INTO `net_metering` (`site_name`, `client`, `period`, `imported_kwh`, `exported_kwh`, `rate_import`, `rate_export`, `notes`) VALUES
('Msasa Distribution Centre', 'Retail Distribution Centre', '2026-08', 12400, 3890, 0.14, 0.10, 'First full month of export metering'),
('Msasa Distribution Centre', 'Retail Distribution Centre', '2026-09', 11820, 4120, 0.14, 0.10, ''),
('CBD Office Block', 'Corporate Offices', '2026-09', 3100, 640, 0.14, 0.10, 'Weekend export only');
