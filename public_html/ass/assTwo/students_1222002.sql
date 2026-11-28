CREATE TABLE `users` (
    `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `generated_user_id` VARCHAR(10) NOT NULL UNIQUE,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `mobile_number` VARCHAR(30) NOT NULL,
    `date_of_birth` DATE NOT NULL,
    `flat_unit_no` VARCHAR(50) DEFAULT NULL,
    `street_name_no` VARCHAR(200) NOT NULL,
    `city` VARCHAR(100) NOT NULL,
    `country` VARCHAR(100) NOT NULL,
    `postal_code` CHAR(6) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('customer','employee') NOT NULL DEFAULT 'customer',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`)
);

CREATE TABLE `products` (
    `product_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_name` VARCHAR(200) NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `description` TEXT NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 0,
    `rating` DECIMAL(3,1) NOT NULL DEFAULT 0.0,
    `photo1` VARCHAR(255) NOT NULL,
    `photo2` VARCHAR(255) NOT NULL,
    `photo3` VARCHAR(255) NOT NULL,
    `default_photo` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`product_id`)
);

CREATE TABLE `orders` (
    `order_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `generated_order_id` VARCHAR(10) NOT NULL UNIQUE,
    `user_id` INT UNSIGNED NOT NULL,
    `order_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `total_amount` DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`order_id`),
    CONSTRAINT `fk_orders_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `order_items` (
    `order_item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL,
    `unit_price` DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`order_item_id`),
    CONSTRAINT `fk_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_items_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

INSERT INTO `users`
(
    `generated_user_id`,
    `first_name`,
    `last_name`,
    `email`,
    `mobile_number`,
    `date_of_birth`,
    `flat_unit_no`,
    `street_name_no`,
    `city`,
    `country`,
    `postal_code`,
    `password_hash`,
    `role`
)
VALUES
(
    '3847291056',
    'Rania',
    'Khalil',
    'customer1@test.com',
    '+970592111222',
    '1995-04-15',
    'Apt 3',
    '14 Al-Quds Street',
    'Ramallah',
    'Palestine',
    '100200',
    'e10adc3949ba59abbe56e057f20f883e',
    'customer'
),
(
    '7261038492',
    'Yusuf',
    'Mansour',
    'customer2@test.com',
    '+970595333444',
    '1988-11-22',
    NULL,
    '7 Bab Al-Amoud Road',
    'Nablus',
    'Palestine',
    '100300',
    'e10adc3949ba59abbe56e057f20f883e',
    'customer'
),
(
    '5192837465',
    'Shayma',
    'Barakat',
    'employee1@test.com',
    '+970598555666',
    '1985-07-09',
    NULL,
    '12 Al-Makhfiyeh Street',
    'Nablus',
    'Palestine',
    '440001',
    'e10adc3949ba59abbe56e057f20f883e',
    'employee'
);

INSERT INTO `products`
    (`product_name`, `category`, `description`, `price`, `quantity`, `rating`,
     `photo1`, `photo2`, `photo3`, `default_photo`)
VALUES
    ('Tatreez Embroidered Cushion Cover',
     'Cushions',
     'A beautifully hand-embroidered cushion cover featuring traditional Palestinian tatreez cross-stitch patterns in vibrant red and black threads on natural white linen fabric. Each piece is uniquely crafted by artisans in Nablus. Size: 45cm x 45cm.',
     35.00, 20, 4.8,
     '1_1.jpeg', '1_2.jpeg', '1_3.jpeg', '1_1.jpeg'),

    ('Traditional Tatreez Wall Art Panel',
     'Wall Art',
     'A stunning large-format wall panel showcasing intricate Palestinian tatreez embroidery. Features the iconic cypress tree motif surrounded by traditional geometric borders. Mounted on a wooden frame. Size: 60cm x 40cm. Perfect as a cultural statement piece for any room.',
     120.00, 8, 5.0,
     '2_1.jpeg', '2_2.jpeg', '2_3.jpeg', '2_1.jpeg'),

    ('Palestinian Thobe Embroidered Dress',
     'Clothing',
     'A traditional Palestinian thobe dress featuring full tatreez embroidery across the chest, sleeves, and hem. Made from high-quality black fabric with red and gold cross-stitch patterns. Available in one size fits most. Hand-embroidered by skilled artisans from Nablus.',
     280.00, 5, 4.9,
     '3_1.jpeg', '3_2.jpeg', '3_3.jpeg', '3_1.jpeg'),

    ('Tatreez Embroidered Tote Bag',
     'Bags',
     'A practical and stylish hand-embroidered tote bag made from sturdy natural canvas with traditional Palestinian tatreez embroidery on the front panel. Features strong cotton handles and a large main compartment. Dimensions: 35cm x 40cm x 10cm.',
     55.00, 15, 4.7,
     '4_1.jpeg', '4_2.jpeg', '4_3.jpeg', '4_1.jpeg'),

    ('Embroidered Table Runner',
     'Tableware',
     'Elevate your dining table with this elegant hand-embroidered table runner featuring repeating tatreez geometric motifs in traditional Palestinian colours. Made from white linen with red thread embroidery. Length: 150cm, Width: 35cm. Suitable for formal and everyday use.',
     65.00, 12, 4.6,
     '5_1.jpeg', '5_2.jpeg', '5_3.jpeg', '5_1.jpeg'),

    ('Tatreez Embroidered Passport Holder',
     'Accessories',
     'A beautifully embroidered passport holder featuring miniature tatreez cross-stitch patterns on the front cover. Made from genuine leather with internal card slots and document pockets. A perfect gift for travellers who want to carry a piece of Palestinian heritage with them.',
     28.00, 30, 4.5,
     '6_1.jpeg', '6_2.jpeg', '6_3.jpeg', '6_1.jpeg'),

    ('Large Tatreez Wall Hanging',
     'Wall Art',
     'A substantial hand-embroidered wall hanging featuring a complete Palestinian village scene rendered in traditional tatreez style. Shows olive trees, doves, and geometric borders. Comes with a decorative wooden rod and hanging cord. Size: 80cm x 60cm.',
     195.00, 4, 4.9,
     '7_1.jpeg', '7_2.jpeg', '7_3.jpeg', '7_1.jpeg'),

    ('Tatreez Embroidered Scarf',
     'Clothing',
     'A lightweight and elegant scarf featuring tatreez embroidery along both ends. Made from fine Palestinian cotton in ivory white with hand-stitched red and green embroidery patterns. Length: 180cm, Width: 50cm. Can be worn as a scarf or used as a decorative head covering.',
     45.00, 18, 4.4,
     '8_1.jpeg', '8_2.jpeg', '8_3.jpeg', '8_1.jpeg'),

    ('Embroidered Jewellery Box',
     'Home Decor',
     'A charming wooden jewellery box covered in hand-stitched tatreez embroidery fabric on the lid and sides. Features a velvet-lined interior with mirror, ring cushion, and multiple compartments. A wonderful keepsake and gift item. Dimensions: 20cm x 15cm x 10cm.',
     75.00, 10, 4.8,
     '9_1.jpeg', '9_2.jpeg', '9_3.jpeg', '9_1.jpeg'),

    ('Palestinian Tatreez Embroidery Kit',
     'Embroidery',
     'Learn the art of Palestinian tatreez with this comprehensive embroidery kit. Includes 30cm x 30cm aida cross-stitch fabric, 12 coloured thread skeins in traditional Palestinian colours, two embroidery needles, a pattern booklet with 5 authentic tatreez designs, and an illustrated instruction guide in English and Arabic.',
     40.00, 25, 4.7,
     '10_1.jpeg', '10_2.jpeg', '10_3.jpeg', '10_1.jpeg'),

    ('Tatreez Mini Cushion Set (3 pieces)',
     'Cushions',
     'A charming set of three small decorative cushions each featuring a different traditional Palestinian tatreez pattern. Includes the Tree of Life, the Cypress, and the Eight-Pointed Star motifs. Each cushion measures 25cm x 25cm and is filled with polyester padding.',
     85.00, 7, 4.6,
     '11_1.jpeg', '11_2.jpeg', '11_3.jpeg', '11_1.jpeg'),

    ('Embroidered Ceramic Coffee Mug',
     'Tableware',
     'A unique ceramic coffee mug wrapped with a hand-embroidered tatreez fabric sleeve. The sleeve is removable for washing and features traditional Palestinian geometric embroidery in red, green, and black on white cotton. Holds 350ml. A perfect gift for coffee and tea lovers.',
     22.00, 35, 4.3,
     '12_1.jpeg', '12_2.jpeg', '12_3.jpeg', '12_1.jpeg');



INSERT INTO `orders`
    (`generated_order_id`, `user_id`, `order_date`, `total_amount`)
VALUES
    ('6281047593', 1, '2025-12-10 14:30:00', 113.00);

INSERT INTO `order_items`
    (`order_id`, `product_id`, `quantity`, `unit_price`)
VALUES
    (1, 1, 1, 35.00),
    (1, 6, 2, 28.00),
    (1, 12, 1, 22.00);
