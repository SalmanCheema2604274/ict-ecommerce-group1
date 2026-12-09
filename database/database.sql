-- ============================================================================
-- Karigar Loom — Artisanal Hoodies E-Commerce Storefront
-- MySQL Database Schema & Sample Seed Data
-- Course: CS-181 / CS-181L Application of ICT (Fall 2026 Semester Project)
-- Department of Cyber Security, Air University, Sector E-9, Islamabad
-- ============================================================================



SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users Table
CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address TEXT NOT NULL,
  role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Categories Table
CREATE TABLE categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 3. Products Table
CREATE TABLE products (
  product_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10, 2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(255) NOT NULL,
  category_id INT NOT NULL,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  colors VARCHAR(255) NOT NULL DEFAULT '',
  sizes VARCHAR(100) NOT NULL DEFAULT 'S,M,L,XL',
  CONSTRAINT fk_products_category
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. Orders Table
CREATE TABLE orders (
  order_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total_amount DECIMAL(10, 2) NOT NULL,
  address TEXT NOT NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'Pending',
  CONSTRAINT fk_orders_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. Order Items Table
CREATE TABLE order_items (
  item_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10, 2) NOT NULL,
  selected_color VARCHAR(40) NOT NULL DEFAULT '',
  selected_size VARCHAR(10) NOT NULL DEFAULT '',
  CONSTRAINT fk_order_items_order
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_order_items_product
    FOREIGN KEY (product_id) REFERENCES products(product_id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. Posts Table (Editorial Lookbook Blog)
CREATE TABLE posts (
  post_id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description TEXT NOT NULL,
  image VARCHAR(255) NOT NULL,
  post_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 7. Messages Table (Contact Us Submissions)
CREATE TABLE messages (
  message_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  subject VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seed Categories (4 categories)
INSERT INTO categories (category_id, name) VALUES
  (1, 'Heavyweight Fleece'),
  (2, 'Embroidered Heritage'),
  (3, 'Garment-Dyed Oversized'),
  (4, 'Zip & Utility');

-- Seed Users (3 test users: 1 admin, 2 customers; password for all 3 = password)
INSERT INTO users (user_id, name, email, password, phone, address, role, created_at) VALUES
  (1, 'Salman Cheema', 'admin@karigarloom.pk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92 300 5550101', 'Air University, Sector E-9, Islamabad', 'admin', '2026-10-01 09:00:00'),
  (2, 'Ayesha Siddiqui', 'ayesha@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92 321 5550142', 'House 28, Street 19, F-8/2, Islamabad', 'customer', '2026-10-05 14:20:00'),
  (3, 'Hamza Farooq', 'hamza@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92 333 5550188', 'Hostel Block B, Air University E-9, Islamabad', 'customer', '2026-10-12 11:45:00');

-- Seed Products (12 products across 4 categories, 4 featured)
INSERT INTO products (product_id, name, description, price, stock, image, category_id, featured, colors, sizes) VALUES
  (1, 'Indigo 500gsm Flatlock Hoodie', 'Boxy heavyweight organic cotton pullover dyed in natural vat indigo with contrast flatlock seam stitching.', 6400.00, 18, 'assets/images/hoodie-indigo.jpg', 1, 1, 'Indigo,Midnight,Ecru', 'S,M,L,XL,XXL'),
  (2, 'Chalk Botanical Chain-Stitch Hoodie', 'Warm unbleached chalk fleece finished with dense indigo botanical chain-stitch embroidery on the chest.', 7200.00, 14, 'assets/images/hoodie-chalk.jpg', 2, 1, 'Chalk,Ecru', 'S,M,L,XL'),
  (3, 'Washed Slate Boxy Drop-Shoulder Hoodie', 'Oversized 480gsm French terry pullover enzyme-washed for a sun-faded charcoal patina and thick ribbed cuffs.', 5900.00, 20, 'assets/images/hoodie-slate.jpg', 3, 1, 'Slate,Charcoal', 'S,M,L,XL,XXL'),
  (4, 'Midnight Canvas-Pocket Zip Hoodie', 'Structured dark indigo full-zip utility hoodie featuring brushed gunmetal two-way hardware and reinforced canvas pockets.', 7800.00, 12, 'assets/images/hoodie-zip.jpg', 4, 1, 'Midnight,Charcoal', 'S,M,L,XL'),
  (5, 'Raw Ecru Loopback Pullover', 'Undyed 520gsm loopback cotton fleece milled in small batches with double-lined storm hood.', 5600.00, 22, 'assets/images/ecru-loopback.jpg', 1, 0, 'Ecru,Chalk', 'S,M,L,XL,XXL'),
  (6, 'Basalt Brushed Raglan Hoodie', 'Combed cotton raglan hoodie brushed internally for winter warmth around Margalla foothills.', 5800.00, 16, 'assets/images/basalt-raglan.jpg', 1, 0, 'Basalt,Indigo', 'S,M,L,XL'),
  (7, 'Swat Crest Embroidered Fleece', 'Deep charcoal fleece pullover detailed with geometric highland wool-thread embroidery along the sleeve.', 6900.00, 11, 'assets/images/swat-crest.jpg', 2, 0, 'Indigo,Charcoal', 'S,M,L,XL'),
  (8, 'Kashi Studio Capsule Edition Hoodie', 'Heavy cotton fleece from our studio capsule dyed in small-batch mineral chalk, slate, and vat indigo tones.', 7100.00, 15, 'assets/images/hero-hoodie.jpg', 2, 0, 'Chalk,Slate,Indigo', 'S,M,L,XL'),
  (9, 'Mineral Sage Sun-Faded Hoodie', 'Relaxed dropped-shoulder silhouette garment-dyed in muted alpine sage with soft vintage handfeel.', 6100.00, 19, 'assets/images/sage-oversized.jpg', 3, 0, 'Sage,Sand', 'S,M,L,XL'),
  (10, 'Terracotta Clay Pigment Hoodie', 'Pigment-dyed heavyweight cotton fleece in warm baked terracotta with zero-twist kangaroo pocket.', 6200.00, 13, 'assets/images/terracotta-pigment.jpg', 3, 0, 'Terracotta,Sand', 'S,M,L,XL'),
  (11, 'Atelier Stitched Fleece Pullover', 'Workshop-finished deep indigo fleece featuring chain-stitch back lettering and brushed interior loopback.', 7400.00, 10, 'assets/images/atelier-craft.jpg', 4, 0, 'Indigo,Charcoal', 'S,M,L,XL'),
  (12, 'Studio Cargo-Sleeve Anorak Hoodie', 'Half-zip technical cotton fleece anorak with snap-flap chest pocket and adjustable hem drawcord.', 8100.00, 9, 'assets/images/cargo-anorak.jpg', 4, 0, 'Navy,Sand,Charcoal', 'S,M,L,XL');

-- Seed Posts (6 Lookbook Blog stories)
INSERT INTO posts (post_id, title, description, image, post_date) VALUES
  (1, 'Inside Our 500gsm Loopback French Terry Milling', 'Every Karigar Loom hoodie starts at the knitting mill with high-twist ring-spun cotton yarns knitted into 500gsm loopback French terry. Unlike synthetic-blend fleece that pills after a single semester, pure combed cotton holds crisp architectural structure along the hood and shoulder drop while breathing cleanly indoors.', 'assets/images/atelier-craft.jpg', '2026-11-04 10:00:00'),
  (2, 'Botanical Chain-Stitch: Craft Motifs on Heavy Fleece', 'Our Embroidered Heritage series replaces plastisol graphics with slow-fed indigo chain-stitching. Artisans tension unbleached chalk fleece in wooden hoops so every botanical leaf curves cleanly without puckering the heavy cotton face.', 'assets/images/hoodie-chalk.jpg', '2026-11-11 11:30:00'),
  (3, 'Vat Indigo Dye Baths & Contrast Flatlock Seams', 'Rather than cutting pre-dyed fabric, our Heavyweight Indigo pullovers are sewn raw with ecru core-spun thread and immersed in multi-dip vat dye baths. Four-needle flatlock seams sit flat against the skin while highlighting each raglan panel.', 'assets/images/hoodie-indigo.jpg', '2026-11-18 15:00:00'),
  (4, 'Enzyme Stone-Washing for Sun-Faded Slate Patina', 'Our Garment-Dyed Oversized block goes through a gentle organic enzyme tumble after pigment dyeing. The process lifts pigment slightly along the double-stitched hood crest and kangaroo pocket edges, giving each slate hoodie subtle tonal character straight out of the box.', 'assets/images/hoodie-slate.jpg', '2026-11-24 09:15:00'),
  (5, 'Air University E-9 Winter Lookbook Pop-Up', 'Stop by our studio desk near Air University, Sector E-9, Islamabad to inspect full 500gsm fabric bolts, compare boxy vs. raglan fits in person, and reserve small-batch embroidered hoodies ahead of December finals.', 'assets/images/hero-hoodie.jpg', '2026-11-29 16:45:00'),
  (6, 'Two-Way Hardware & Canvas Pocket Reinforcement', 'Zip hoodies often fail at the lower welt or warp around the zipper tape. We pair pre-shrunk fleece with heavy cotton canvas pocket panels, bar-tack stress points, and two-way brushed gunmetal teeth that move effortlessly whether walking across campus or layering over tees.', 'assets/images/hoodie-zip.jpg', '2026-12-02 12:00:00');

-- Seed Sample Orders & Messages
INSERT INTO orders (order_id, user_id, order_date, total_amount, address, status) VALUES
  (1, 2, '2026-11-26 15:30:00', 13600.00, 'House 28, Street 19, F-8/2, Islamabad', 'Delivered'),
  (2, 3, '2026-12-01 18:10:00', 6250.00, 'Hostel Block B, Air University E-9, Islamabad', 'Processing');

INSERT INTO order_items (item_id, order_id, product_id, quantity, price, selected_color, selected_size) VALUES
  (1, 1, 1, 1, 6400.00, 'Indigo', 'M'),
  (2, 1, 2, 1, 7200.00, 'Chalk', 'L'),
  (3, 2, 3, 1, 5900.00, 'Slate', 'M');

INSERT INTO messages (message_id, name, email, phone, subject, message, sent_at) VALUES
  (1, 'Tariq Mahmood', 'tariq.m@example.com', '+92 301 4429100', 'Bulk Society Hoodie Inquiry', 'Assalam-o-Alaikum, we would like to order 25 custom chain-stitch hoodies for the Cyber Security Society winter event at Air University E-9.', '2026-11-28 11:20:00'),
  (2, 'Zainab Raza', 'zainab.r@example.com', '+92 332 8810492', 'Sizing Question on Indigo 500gsm', 'Does the Indigo 500gsm Flatlock Hoodie fit true to size or should I size down for a regular shoulder drop?', '2026-12-03 14:05:00');
