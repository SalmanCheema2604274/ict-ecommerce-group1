# Karigar Loom — Artisanal Hoodies E-Commerce Storefront (Group 1)

Five-page full-stack e-commerce web application built with **HTML5, CSS3, Vanilla JavaScript, PHP, and MySQL** for **CS-181 / CS-181L Application of ICT (Fall 2026 Semester Project)**, Department of Cyber Security, **Air University, Sector E-9, Islamabad**.

- **GitHub Repository:** `ict-ecommerce-group1`
- **Local Deployment URL:** `http://localhost/ict-ecommerce-group1`
- **MySQL Database:** `group1_store`

## Group 1 Members & Roles

1. **Salman Cheema** — Project Lead and DevOps
2. **Dua Fatima** — UI/UX Designer
3. **Abeer Fatima** — Front-end Developer
4. **Hashim Manzoor** — JavaScript Developer
5. **Zaki Faiz** — Back-end Developer (PHP)
6. **Adil Bin Fazal** — Database Administrator
7. **Mehmood Ul Hassan** — Content and QA Lead

## Website Pages & Features

- **Home (`index.php`)**: Interactive JavaScript hero banner slider, brand story introduction, 4 featured hoodies dynamically loaded from the `products` table, and direct Shop call-to-action buttons.
- **About Us (`about.php`)**: Static storefront story, mission and vision cards, and all 7 team members with portrait cards, names, roles, and project responsibilities.
- **Shop (`shop.php` + `checkout.php`)**: Responsive grid of 12 artisanal hoodies across 4 categories (`Heavyweight Fleece`, `Embroidered Heritage`, `Garment-Dyed Oversized`, `Zip & Utility`), live category filter pills, real-time keyword search, price sorting, slide-over & inline JavaScript shopping bag with quantity adjustments and totals, PHP session login-gated checkout saving to `orders` and `order_items`, and logged-in customer order history.
- **Editorial Lookbook Blog (`journal.php`)**: 6 lookbook stories read from the `posts` table with an interactive JavaScript detail lightbox reader.
- **Contact Us (`contact.php`)**: Client-side JavaScript and server-side PHP validated inquiry form saving to `messages`, embedded Google Map centered on Air University E-9 Campus, Islamabad, campus studio address, and opening hours.
- **Authentication & Admin Console (`login.php`, `register.php`, `logout.php`, `admin.php`)**: Customer registration and PHP session login/logout with JS validation, plus a role-protected Admin Console to add, edit, and delete products, update customer order statuses, and review contact inquiries.

## Local XAMPP Setup Steps

1. Copy the `ict-ecommerce-group1` folder into your XAMPP `htdocs` directory (e.g., `C:\xampp\htdocs\ict-ecommerce-group1`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, select **Import**, choose `database/database.sql`, and click **Import** to create the `group1_store` database and seed data.
4. Verify database credentials in `includes/db_connect.php` (default XAMPP: host `localhost`, user `root`, empty password `""`, database `group1_store`).
5. Open `http://localhost/ict-ecommerce-group1` in your browser.

## Seeded Demo Accounts

- **Admin Account:** `admin@karigarloom.pk` / Password: `password`
- **Customer Account 1:** `ayesha@example.com` / Password: `password`
- **Customer Account 2:** `hamza@example.com` / Password: `password`

## Screenshots

*(Add screenshots of Home, About Us, Shop & Cart, Editorial Lookbook Blog, Contact Us, and Admin Console here before final GCR submission.)*
