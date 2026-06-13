-- Database Schema & Seeds for Luxury eCommerce Store
CREATE DATABASE IF NOT EXISTS `luxury_store` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `luxury_store`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'customer') DEFAULT 'customer',
  `addresses` TEXT NULL, -- JSON string array of addresses
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seed Users (bcrypt hashed passwords)
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `addresses`) VALUES
(1, 'Charles Dior', 'admin@luxury.com', '$2y$10$yB2cgh6bJ/9e1N5Yn1jJqutw.c.UqH/bZ8wUo4C/B6rE29aB.3Wny', 'admin', '["12 Rue Royale, Paris, France"]'),
(2, 'John Doe', 'user@luxury.com', '$2y$10$zYcK2qE/t7GgZl3vW7jJquS0UqH/bZ8wUo4C/B6rE29aB.3Wny', 'customer', '["Penthouse 4B, 5th Ave, New York, USA"]');

-- 2. Categories Table
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(1, 'Apparel', 'apparel'),
(2, 'Timepieces', 'timepieces'),
(3, 'Fragrance', 'fragrance'),
(4, 'Accessories', 'accessories');

-- 3. Products Table
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `stock` INT DEFAULT 0,
  `rating` DECIMAL(3,2) DEFAULT 5.00,
  `best_seller` TINYINT(1) DEFAULT 0,
  `new_arrival` TINYINT(1) DEFAULT 0,
  `flash_sale` TINYINT(1) DEFAULT 0,
  `discount_price` DECIMAL(10,2) NULL,
  `specifications` TEXT NULL, -- JSON formatted specifications
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO `products` (`id`, `category_id`, `title`, `description`, `price`, `stock`, `rating`, `best_seller`, `new_arrival`, `flash_sale`, `discount_price`, `specifications`) VALUES
(1, 1, 'Aurelia Silk Evening Gown', 'Indulge in pure luxury with the Aurelia Gown. Crafted from 100% premium Mulberry silk, it features a fluid, floor-skimming silhouette, an elegant cowl neckline, and a subtle open-back detail. Perfect for galas and exclusive evening affairs.', 890.00, 7, 4.90, 1, 0, 1, 720.00, '{"Material":"100% Mulberry Silk","Origin":"Florence, Italy","Fit":"Tailored silhouette with fluid skirt","Care":"Dry Clean Only","Color":"Champagne Gold"}'),
(2, 2, 'Chrono Gold Sovereign Watch', 'The Sovereign is a testament to precision and status. Encased in 18-karat yellow gold with a hand-stitched alligator strap, it houses a Swiss-made automatic movement, visible through an exhibition sapphire case back.', 3400.00, 3, 5.00, 1, 1, 0, NULL, '{"Movement":"Swiss Automatic Chronograph","Case Diameter":"40mm","Strap":"Alligator Leather (Black)","Water Resistance":"50 Meters (5 ATM)","Crystal":"Scratch-Resistant Sapphire"}'),
(3, 3, 'D\'Or Imperial Oud Perfume', 'A mysterious blend of warm oud, damask rose, and rich vanilla. Imperial Oud offers an intoxicating, long-lasting trail that exudes power and sophistication. Each bottle is hand-poured in small batches.', 245.00, 15, 4.80, 0, 0, 1, 195.00, '{"Type":"Eau de Parfum","Volume":"100ml / 3.4 fl.oz.","Notes":"Oud Wood, Damask Rose, Amber, Saffron, Vanilla","Longevity":"8 to 12 Hours","Concentration":"20% Essential Oils"}'),
(4, 1, 'Couture Cashmere Overcoat', 'Elevate your outerwear with our tailored double-breasted overcoat. Cut from ultra-soft Mongolian cashmere, it provides exceptional warmth with a lightweight feel. Features structured shoulders, peak lapels, and horn buttons.', 1250.00, 5, 4.90, 0, 1, 0, NULL, '{"Material":"100% Mongolian Cashmere","Lining":"100% Cupro Silk","Fit":"Modern Slim","Buttons":"Genuine Buffalo Horn","Origin":"Ulaanbaatar, Mongolia"}'),
(5, 4, 'Monarch Leather Duffle Bag', 'The ultimate travel companion. Handmade from full-grain vegetable-tanned leather, the Monarch Duffle matures with a beautiful unique patina. Equipped with solid brass hardware, YKK double zippers, and a water-resistant lining.', 495.00, 12, 4.70, 1, 0, 0, NULL, '{"Material":"Full-Grain Vegetable-Tanned Leather","Hardware":"Solid Antique Brass","Dimensions":"22\\" L x 11\\" W x 10\\" H","Volume":"40 Liters","Warranty":"Lifetime Warranty"}'),
(6, 1, 'Iconic Tailored Linen Blazer', 'Perfect for warm climates and casual luxury. Crafted from breathable Italian linen, this half-lined blazer keeps you cool while maintaining sharp structured lines. Finished with patch pockets and mother-of-pearl buttons.', 380.00, 9, 4.60, 0, 1, 1, 320.00, '{"Material":"100% Italian Linen","Lining":"50% Silk, 50% Cotton (Sleeves only)","Fit":"Unstructured Tailored Fit","Origin":"Milan, Italy","Vent":"Double Side Vents"}'),
(7, 4, '18K Gold Signature Signet Ring', 'Make your statement. This solid 18-karat gold signet ring is hand-polished and features an unengraved bezel, providing the option to personalize with initials, family crest, or emblem.', 950.00, 4, 4.90, 0, 0, 0, NULL, '{"Material":"18K Solid Yellow Gold","Average Weight":"12.5 Grams","Bezel Size":"14mm x 12mm Oval","Finish":"High-Polish Mirror Shine","Band Width":"4mm (tapered)"}'),
(8, 2, 'Carbon Phantom Automatic Watch', 'Designed for the modern pioneer. The Carbon Phantom features a matte forged-carbon casing, which is exceptionally light yet tougher than steel. Outfitted with a high-torque mechanical engine, skeleton dials, and an integrated rubber strap.', 2800.00, 6, 4.80, 1, 0, 0, NULL, '{"Case":"Forged Carbon Fiber & Titanium Base","Dial":"Skeleton Dial with Super-LumiNova Hands","Movement":"24-Jewel Custom Mechanical Automatic","Power Reserve":"48 Hours","Strap":"Premium Vulcanized FKM Rubber"}');

-- 4. Product Images Table
CREATE TABLE IF NOT EXISTS `product_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) DEFAULT 0,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO `product_images` (`product_id`, `image_path`, `is_primary`) VALUES
(1, 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=80', 1),
(1, 'https://images.unsplash.com/photo-1566174053879-31528523f8ae?auto=format&fit=crop&w=800&q=80', 0),
(1, 'https://images.unsplash.com/photo-1518049360907-33a8b233a010?auto=format&fit=crop&w=800&q=80', 0),
(1, 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?auto=format&fit=crop&w=800&q=80', 0),
(2, 'https://images.unsplash.com/photo-1524592094714-0f0654e20314?auto=format&fit=crop&w=800&q=80', 1),
(2, 'https://images.unsplash.com/photo-1547996160-81dfa63595aa?auto=format&fit=crop&w=800&q=80', 0),
(2, 'https://images.unsplash.com/photo-1614162692292-7ac56d7f7f1e?auto=format&fit=crop&w=800&q=80', 0),
(2, 'https://images.unsplash.com/photo-1522312346375-d1a52e2b99b3?auto=format&fit=crop&w=800&q=80', 0),
(3, 'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=800&q=80', 1),
(3, 'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=800&q=80', 0),
(3, 'https://images.unsplash.com/photo-1523293182086-7651a899d37f?auto=format&fit=crop&w=800&q=80', 0),
(3, 'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=800&q=80', 0),
(4, 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?auto=format&fit=crop&w=800&q=80', 1),
(4, 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=800&q=80', 0),
(4, 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?auto=format&fit=crop&w=800&q=80', 0),
(4, 'https://images.unsplash.com/photo-1507679799987-c73779587ccf?auto=format&fit=crop&w=800&q=80', 0),
(5, 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=800&q=80', 1),
(5, 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?auto=format&fit=crop&w=800&q=80', 0),
(5, 'https://images.unsplash.com/photo-1557438159-51eec7a6c9e8?auto=format&fit=crop&w=800&q=80', 0),
(5, 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=800&q=80', 0),
(6, 'https://images.unsplash.com/photo-1507679799987-c73779587ccf?auto=format&fit=crop&w=800&q=80', 1),
(6, 'https://images.unsplash.com/photo-1594938298603-c8148c4dae35?auto=format&fit=crop&w=800&q=80', 0),
(6, 'https://images.unsplash.com/photo-1505022610485-0249ba5b3675?auto=format&fit=crop&w=800&q=80', 0),
(6, 'https://images.unsplash.com/photo-1598808503742-dd34bd039275?auto=format&fit=crop&w=800&q=80', 0),
(7, 'https://images.unsplash.com/photo-1605100804763-247f67b3557e?auto=format&fit=crop&w=800&q=80', 1),
(7, 'https://images.unsplash.com/photo-1617038260897-41a1f14a8ca0?auto=format&fit=crop&w=800&q=80', 0),
(7, 'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?auto=format&fit=crop&w=800&q=80', 0),
(7, 'https://images.unsplash.com/photo-1603561591411-07134e71a2a9?auto=format&fit=crop&w=800&q=80', 0),
(8, 'https://images.unsplash.com/photo-1522312346375-d1a52e2b99b3?auto=format&fit=crop&w=800&q=80', 1),
(8, 'https://images.unsplash.com/photo-1524805444758-089113d48a6d?auto=format&fit=crop&w=800&q=80', 0),
(8, 'https://images.unsplash.com/photo-1539874754764-5a96559165b0?auto=format&fit=crop&w=800&q=80', 0),
(8, 'https://images.unsplash.com/photo-1509048191080-d2984bad6ae5?auto=format&fit=crop&w=800&q=80', 0);

-- 5. Coupons Table
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `discount_type` ENUM('percent', 'flat') DEFAULT 'percent',
  `discount_value` DECIMAL(10,2) NOT NULL,
  `min_spend` DECIMAL(10,2) DEFAULT 0.00,
  `expiry_date` DATE NOT NULL,
  `status` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO `coupons` (`id`, `code`, `discount_type`, `discount_value`, `min_spend`, `expiry_date`, `status`) VALUES
(1, 'LUXURY20', 'percent', 20.00, 100.00, '2027-12-31', 1),
(2, 'WELCOME10', 'percent', 10.00, 0.00, '2027-12-31', 1),
(3, 'GOLD50', 'flat', 50.00, 500.00, '2027-12-31', 1);

-- 6. Orders Table
CREATE TABLE IF NOT EXISTS `orders` (
  `id` VARCHAR(50) PRIMARY KEY, -- ORD-XXXXX format
  `user_id` INT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_email` VARCHAR(150) NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `discount` DECIMAL(10,2) DEFAULT 0.00,
  `shipping` DECIMAL(10,2) DEFAULT 0.00,
  `total` DECIMAL(10,2) NOT NULL,
  `payment_method` VARCHAR(50) DEFAULT 'COD',
  `shipping_address` TEXT NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `status` ENUM('Pending', 'Paid', 'Shipped', 'Delivered', 'Cancelled') DEFAULT 'Pending',
  `coupon_id` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Seed Orders
INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `customer_email`, `subtotal`, `discount`, `shipping`, `total`, `payment_method`, `shipping_address`, `phone`, `status`, `coupon_id`, `created_at`) VALUES
('ORD-94812', 2, 'John Doe', 'user@luxury.com', 890.00, 89.00, 15.00, 816.00, 'Stripe', 'Penthouse 4B, 5th Ave, New York, USA', '+1 555-019-2831', 'Delivered', 2, '2026-06-05 14:32:00'),
('ORD-18934', 2, 'John Doe', 'user@luxury.com', 490.00, 0.00, 15.00, 505.00, 'Cash on Delivery', 'Penthouse 4B, 5th Ave, New York, USA', '+1 555-019-2831', 'Pending', NULL, '2026-06-08 09:15:00');

-- 7. Order Items Table
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` VARCHAR(50) NOT NULL,
  `product_id` INT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `quantity` INT DEFAULT 1,
  `color` VARCHAR(50) DEFAULT 'Default',
  `size` VARCHAR(50) DEFAULT 'OS',
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO `order_items` (`order_id`, `product_id`, `price`, `quantity`, `color`, `size`) VALUES
('ORD-94812', 1, 890.00, 1, 'Champagne Gold', 'M'),
('ORD-18934', 3, 245.00, 2, 'Default', 'OS');

-- 8. Payments Table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` VARCHAR(50) NOT NULL,
  `payment_gateway` VARCHAR(50) NOT NULL,
  `transaction_id` VARCHAR(100) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `status` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO `payments` (`order_id`, `payment_gateway`, `transaction_id`, `amount`, `status`) VALUES
('ORD-94812', 'Stripe', 'ch_1Jp8u3K2h891GfH37aP39dK2', 816.00, 'succeeded');

-- 9. Reviews Table
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `user_id` INT NULL,
  `name` VARCHAR(100) NOT NULL,
  `rating` INT NOT NULL,
  `comment` TEXT NOT NULL,
  `status` ENUM('Pending', 'Approved') DEFAULT 'Approved',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO `reviews` (`product_id`, `user_id`, `name`, `rating`, `comment`, `status`) VALUES
(1, 2, 'Sophia R.', 5, 'Breathtaking dress. The silk feels like water. Absolutely worth every penny.', 'Approved'),
(1, NULL, 'Victoria K.', 5, 'Fitted like a glove. Received countless compliments at the opera gala.', 'Approved'),
(1, NULL, 'Camila M.', 4, 'Beautiful gown, though shipping took an extra day. Highly recommended.', 'Approved'),
(2, NULL, 'Arthur D.', 5, 'Exquisite craftsmanship. A masterpiece on the wrist.', 'Approved'),
(2, NULL, 'Maximilian S.', 5, 'Runs flawlessly. A staple of my collection.', 'Approved'),
(3, NULL, 'Elena P.', 5, 'Deep, warm, and alluring. I get stopped and asked what I\'m wearing daily.', 'Approved'),
(3, NULL, 'Liam G.', 4, 'Very bold and rich. Best suited for cold weather and evenings.', 'Approved');

-- 10. Wishlist Table
CREATE TABLE IF NOT EXISTS `wishlist` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO `wishlist` (`user_id`, `product_id`) VALUES
(2, 2),
(2, 5);

-- 11. Notifications Table
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO `notifications` (`user_id`, `title`, `message`, `is_read`) VALUES
(1, 'System Ready', 'Welcome to the administration dashboard. System is fully online.', 0),
(2, 'VIP Access', 'Enjoy 10% off your first luxury order with code WELCOME10.', 0);

-- 12. Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('store_name', 'Aurelia Atelier'),
('contact_number', '+923477128889'),
('contact_email', 'concierge@aurelia.com'),
('default_shipping_cost', '15.00'),
('analytics_total_visitors', '1428'),
('analytics_unique_visitors', '649');

-- 13. Shipping Tracking Table
CREATE TABLE IF NOT EXISTS `shipping` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` VARCHAR(50) NOT NULL,
  `carrier` VARCHAR(100) NOT NULL,
  `tracking_number` VARCHAR(150) NOT NULL,
  `estimated_delivery` DATE NULL,
  `current_status` ENUM('Label Created','In Transit','Out for Delivery','Delivered','Exception') DEFAULT 'Label Created',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed: Example shipment for delivered order
INSERT INTO `shipping` (`order_id`, `carrier`, `tracking_number`, `estimated_delivery`, `current_status`, `notes`) VALUES
('ORD-94812', 'DHL Express', '1234567890DHL', '2026-06-07', 'Delivered', 'Signature obtained at delivery.');
