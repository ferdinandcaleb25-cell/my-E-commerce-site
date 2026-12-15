-- MySQL 8 / MariaDB 10.4+. Money is in kobo (N1 = 100 kobo). Times are UTC.
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'customer' CHECK (role IN ('customer','super_admin','administrator','product_manager','support')),
  verified_at DATETIME NULL,
  ref_code VARCHAR(16) NULL UNIQUE,
  referred_by INT NULL,
  created_at DATETIME NOT NULL
);
CREATE TABLE tokens (
  token_hash CHAR(64) PRIMARY KEY,
  user_id INT NOT NULL,
  purpose VARCHAR(10) NOT NULL,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  image VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0
);
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NULL,
  type VARCHAR(10) NOT NULL CHECK (type IN ('physical','digital')),
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(190) NOT NULL UNIQUE,
  author VARCHAR(150) NULL,
  description TEXT NULL,
  keywords VARCHAR(500) NULL,
  price INT NOT NULL CHECK (price > 0),
  sale_price INT NULL,
  stock INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
  image VARCHAR(255) NULL,
  preview VARCHAR(255) NULL,
  is_bundle TINYINT NOT NULL DEFAULT 0,
  seller_id INT NULL,
  level VARCHAR(30) NULL,
  cost INT NOT NULL DEFAULT 0,
  is_service TINYINT NOT NULL DEFAULT 0,
  gift_value INT NOT NULL DEFAULT 0,
  is_published TINYINT NOT NULL DEFAULT 0,
  is_featured TINYINT NOT NULL DEFAULT 0,
  is_bestseller TINYINT NOT NULL DEFAULT 0,
  sales_count INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);
CREATE TABLE product_files (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  label VARCHAR(100) NOT NULL,
  filename VARCHAR(100) NOT NULL,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);
CREATE TABLE shipping_zones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  state VARCHAR(60) NOT NULL,
  method VARCHAR(60) NOT NULL,
  fee INT NOT NULL CHECK (fee >= 0),
  is_active TINYINT NOT NULL DEFAULT 1,
  UNIQUE (state, method)
);
CREATE TABLE coupons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  percent_off INT NOT NULL CHECK (percent_off BETWEEN 1 AND 90),
  max_uses INT NULL,
  owner_id INT NULL,
  is_active TINYINT NOT NULL DEFAULT 1
);
CREATE TABLE orders (
  points_used INT NOT NULL DEFAULT 0,
  gift_code VARCHAR(20) NULL,
  gift_used INT NOT NULL DEFAULT 0,
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','paid','processing','shipped','delivered','cancelled','refunded')),
  subtotal INT NOT NULL,
  discount INT NOT NULL DEFAULT 0,
  shipping INT NOT NULL DEFAULT 0,
  total INT NOT NULL,
  coupon_id INT NULL,
  ship_to VARCHAR(600) NULL,
  tracking VARCHAR(150) NULL,
  attention VARCHAR(300) NULL,
  created_at DATETIME NOT NULL,
  paid_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL
);
CREATE TABLE order_items (
  unit_cost INT NOT NULL DEFAULT 0,
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  type VARCHAR(10) NOT NULL,
  unit_price INT NOT NULL,
  quantity INT NOT NULL,
  seller_id INT NULL,
  commission INT NOT NULL DEFAULT 0,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
);
CREATE TABLE payments (
  reference VARCHAR(80) PRIMARY KEY,
  order_id INT NOT NULL,
  amount INT NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'initialized',
  created_at DATETIME NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id)
);
CREATE TABLE product_access (
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  order_id INT NOT NULL,
  PRIMARY KEY (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
);
CREATE TABLE downloads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  file_id INT NOT NULL,
  created_at DATETIME NOT NULL
);
CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  body VARCHAR(2000) NULL,
  is_approved TINYINT NOT NULL DEFAULT 0,
  UNIQUE (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);
CREATE TABLE wishlists (
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  PRIMARY KEY (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);
CREATE TABLE banners (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(5) NOT NULL CHECK (kind IN ('hero','promo')),
  heading VARCHAR(200) NOT NULL,
  description VARCHAR(500) NULL,
  discount_text VARCHAR(80) NULL,
  button_text VARCHAR(60) NULL,
  button_link VARCHAR(255) NULL,
  image VARCHAR(255) NULL,
  mobile_image VARCHAR(255) NULL,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  is_published TINYINT NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0
);
CREATE TABLE sections (
  skey VARCHAR(30) PRIMARY KEY,
  title VARCHAR(100) NOT NULL,
  is_enabled TINYINT NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0
);
CREATE TABLE settings (skey VARCHAR(40) PRIMARY KEY, value VARCHAR(500) NOT NULL);
CREATE TABLE testimonials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  quote VARCHAR(500) NOT NULL,
  is_published TINYINT NOT NULL DEFAULT 0
);
CREATE TABLE subscribers (last_campaign VARCHAR(20) NULL, email VARCHAR(190) PRIMARY KEY, created_at DATETIME NOT NULL);
CREATE TABLE tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  subject VARCHAR(150) NOT NULL,
  message VARCHAR(2000) NOT NULL,
  reply VARCHAR(2000) NULL,
  status VARCHAR(8) NOT NULL DEFAULT 'open',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE rate_limits (skey VARCHAR(120) NOT NULL, created_at INT NOT NULL);
CREATE INDEX rate_limits_key ON rate_limits (skey, created_at);
CREATE INDEX products_listing ON products (is_published, created_at);
CREATE INDEX orders_status ON orders (status, created_at);

INSERT INTO categories (name, slug, sort_order) VALUES
 ('Books','books',1),('JAMB and WAEC','jamb-waec',2),('University Resources','university',3),
 ('Programming','programming',4),('Technology','technology',5),('Career Development','career',6),
 ('Business Resources','business',7),('Stationery','stationery',8),('Digital Learning','learning',9),
 ('Student Essentials','essentials',10);
INSERT INTO sections (skey, title, sort_order) VALUES
 ('promos','Current offers',1),('categories','Shop by category',2),('featured','Featured products',3),
 ('bestsellers','Best sellers',4),('deals','Student deals',5),('new','New arrivals',6),
 ('why','Why shop with us',7),('testimonials','What customers say',8),
 ('newsletter','Get new deals by email',9),('faq','Frequently asked questions',10);
INSERT INTO settings (skey, value) VALUES
 ('gradient_from','#03245A'),('gradient_to','#0047AB'),('animations','1'),('whatsapp_number',''),
 ('whatsapp_message','Hello, I have a question.');

CREATE TABLE product_images (id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, filename VARCHAR(100) NOT NULL,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE);
CREATE TABLE bundle_items (bundle_id INT NOT NULL, product_id INT NOT NULL, PRIMARY KEY (bundle_id, product_id),
  FOREIGN KEY (bundle_id) REFERENCES products(id) ON DELETE CASCADE, FOREIGN KEY (product_id) REFERENCES products(id));
CREATE TABLE lessons (id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, title VARCHAR(200) NOT NULL,
  video_url VARCHAR(255) NULL, notes TEXT NULL, sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE);
CREATE TABLE lesson_progress (user_id INT NOT NULL, lesson_id INT NOT NULL, PRIMARY KEY (user_id, lesson_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE);
CREATE TABLE pages (slug VARCHAR(30) PRIMARY KEY, title VARCHAR(100) NOT NULL, body TEXT NULL, is_published TINYINT NOT NULL DEFAULT 0);
CREATE TABLE freebies (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, description VARCHAR(500) NULL,
  filename VARCHAR(100) NOT NULL, is_published TINYINT NOT NULL DEFAULT 0);
CREATE TABLE quizzes (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, subject VARCHAR(80) NOT NULL,
  minutes INT NOT NULL DEFAULT 20, is_published TINYINT NOT NULL DEFAULT 0);
CREATE TABLE questions (id INT AUTO_INCREMENT PRIMARY KEY, quiz_id INT NOT NULL, question VARCHAR(1000) NOT NULL,
  option_a VARCHAR(300) NOT NULL, option_b VARCHAR(300) NOT NULL, option_c VARCHAR(300) NOT NULL, option_d VARCHAR(300) NOT NULL,
  answer CHAR(1) NOT NULL CHECK (answer IN ('a','b','c','d')), explanation VARCHAR(1000) NULL,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE);
CREATE TABLE attempts (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, quiz_id INT NOT NULL, score INT NOT NULL,
  total INT NOT NULL, created_at DATETIME NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE);
CREATE TABLE opportunities (id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(12) NOT NULL, title VARCHAR(200) NOT NULL,
  organisation VARCHAR(150) NULL, summary VARCHAR(1000) NULL, link VARCHAR(255) NOT NULL, deadline DATE NULL,
  is_published TINYINT NOT NULL DEFAULT 0);
CREATE TABLE requests (kind VARCHAR(8) NOT NULL DEFAULT 'book', id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(190) NOT NULL,
  details VARCHAR(1000) NOT NULL, is_done TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL);
CREATE TABLE sellers (user_id INT PRIMARY KEY, shop_name VARCHAR(100) NOT NULL, about VARCHAR(1000) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending', commission INT NOT NULL DEFAULT 20 CHECK (commission BETWEEN 0 AND 90),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE payouts (id INT AUTO_INCREMENT PRIMARY KEY, seller_id INT NOT NULL, amount INT NOT NULL CHECK (amount > 0),
  note VARCHAR(200) NULL, created_at DATETIME NOT NULL, FOREIGN KEY (seller_id) REFERENCES users(id));
INSERT INTO settings (skey, value) VALUES ('referral_percent','10'),('countdown_label',''),('countdown_date',''),('countdown_link','/practice');
INSERT INTO sections (skey, title, sort_order) VALUES ('countdown','Exam countdown',0),('free','Free for students',7);
INSERT INTO pages (slug, title, body) VALUES ('about','About us','We help students and learners find books, study materials and practical tools.
 
[Say who runs the business, where you are and why you started.]');
INSERT INTO pages (slug, title, body) VALUES ('contact','Contact us','Have a question about a product, payment or delivery? Use the details below or send a support request from your account.');
INSERT INTO pages (slug, title, body) VALUES ('privacy','Privacy policy','DRAFT - have this checked before publishing.
 
We collect your name, email, phone and delivery address to run your account and deliver orders. Payments are processed by Paystack. We do not see or store your card details. We use email providers to send messages. We do not sell your information. To see, correct or delete your data, contact us.
 
[Add how long you keep records and your contact email.]');
INSERT INTO pages (slug, title, body) VALUES ('terms','Terms of use','DRAFT - have this checked before publishing.
 
Digital products are for your personal study and may not be copied or resold. Prices are in naira. Orders are confirmed only after payment is verified.
 
[Add your business name, address and governing law.]');
INSERT INTO pages (slug, title, body) VALUES ('refunds','Refund and delivery policy','DRAFT - decide your own rules, then publish.
 
[When can a buyer get a refund for a physical item?]
[When can a buyer get a refund for a digital item that is faulty or not as described?]
[How long does delivery take in each area?]');
CREATE TABLE visits (day DATE NOT NULL, path VARCHAR(100) NOT NULL, hits INT NOT NULL DEFAULT 1, PRIMARY KEY (day, path));
CREATE TABLE stock_alerts (product_id INT NOT NULL, email VARCHAR(190) NOT NULL, PRIMARY KEY (product_id, email),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE);
CREATE TABLE addresses (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, full_name VARCHAR(100) NOT NULL, phone VARCHAR(30) NOT NULL,
  street VARCHAR(200) NOT NULL, city VARCHAR(80) NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE articles (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(200) NOT NULL, slug VARCHAR(190) NOT NULL UNIQUE, body TEXT NULL,
  is_published TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL);
CREATE TABLE points (order_id INT PRIMARY KEY, user_id INT NOT NULL, points INT NOT NULL, FOREIGN KEY (order_id) REFERENCES orders(id));
CREATE TABLE gift_cards (code VARCHAR(20) PRIMARY KEY, order_id INT NOT NULL, amount INT NOT NULL, is_active TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (order_id) REFERENCES orders(id));
CREATE TABLE plans (user_id INT PRIMARY KEY, exam_date DATE NOT NULL, subjects VARCHAR(500) NOT NULL, hours INT NOT NULL, done VARCHAR(400) NOT NULL DEFAULT '',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE);
INSERT INTO settings (skey, value) VALUES ('points_per_100','1');
