-- Add one verified ISBN-10 sample title for each category in libra_desk_db.
-- Safe to rerun: existing ISBNs, titles, and generated book codes are skipped.
-- This script only inserts into books and uses a temporary seed table.
-- ISBN metadata was checked against Open Library's ISBN records.
-- Cover URLs use Open Library's ISBN cover endpoint.

SET NAMES utf8mb4;

DROP TEMPORARY TABLE IF EXISTS `seed_books`;
CREATE TEMPORARY TABLE `seed_books` (
    `category_id` BIGINT UNSIGNED NOT NULL,
    `category_name` VARCHAR(255) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `author` VARCHAR(255) NOT NULL,
    `isbn` VARCHAR(11) NOT NULL,
    `publication_year` INT NOT NULL,
    `description` TEXT NOT NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `seed_books`
    (`category_id`, `category_name`, `title`, `author`, `isbn`, `publication_year`, `description`)
VALUES
    (1, 'Information Technology', 'The C Programming Language',
     'Brian W. Kernighan and Dennis M. Ritchie', '0131103628', 1988,
     'The classic guide to the C programming language and its standard library.'),
    (2, 'Science', 'A Brief History of Time', 'Stephen Hawking',
     '0553380168', 1998,
     'An accessible introduction to cosmology, black holes, and the nature of time.'),
    (3, 'Mathematics', 'Calculus', 'James Stewart',
     '0538497815', 2012,
     'A calculus textbook covering differential and integral calculus.'),
    (4, 'Literature', 'Pride and Prejudice', 'Jane Austen',
     '0141439513', 2003,
     'A novel about Elizabeth Bennet, Mr. Darcy, and the risks of first impressions.'),
    (5, 'History', 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari',
     '0062316117', 2018,
     'A broad history of humankind, from early humans to the modern era.'),
    (6, 'Business', 'The Lean Startup', 'Eric Ries',
     '0307887898', 2011,
     'A method for developing businesses and products through validated learning.'),
    (7, 'Education', 'Pedagogy of the Oppressed', 'Paulo Freire',
     '0826412769', 2000,
     'A foundational work on education, dialogue, and critical pedagogy.'),
    (8, 'General Reference', 'Merriam-Webster''s Collegiate Dictionary',
     'Merriam-Webster, Inc.', '0877798095', 2003,
     'An English-language collegiate dictionary with definitions and usage guidance.');

INSERT INTO `books`
    (`category_id`, `title`, `author`, `isbn`, `description`, `publication_year`,
     `total_copies`, `available_copies`, `cover_image`, `created_at`, `updated_at`,
     `damaged_copies`, `destroyed_copies`, `replacement_cost`, `book_code`, `lost_copies`)
SELECT
    c.`id`,
    s.`title`,
    s.`author`,
    s.`isbn`,
    s.`description`,
    s.`publication_year`,
    5,
    5,
    CONCAT('https://covers.openlibrary.org/b/isbn/', s.`isbn`, '-L.jpg'),
    NOW(),
    NOW(),
    0,
    0,
    500.00,
    CONCAT('LD-BK-', UPPER(MD5(CONCAT(s.`category_id`, ':', s.`isbn`)))),
    0
FROM `seed_books` AS s
JOIN `categories` AS c
    ON c.`id` = s.`category_id`
   AND LOWER(CONVERT(c.`name` USING utf8mb4)) COLLATE utf8mb4_general_ci
       = LOWER(CONVERT(s.`category_name` USING utf8mb4)) COLLATE utf8mb4_general_ci
WHERE NOT EXISTS (
    SELECT 1
    FROM `books` AS b
    WHERE CONVERT(REPLACE(COALESCE(b.`isbn`, ''), '-', '') USING utf8mb4) COLLATE utf8mb4_general_ci
              = CONVERT(s.`isbn` USING utf8mb4) COLLATE utf8mb4_general_ci
       OR LOWER(CONVERT(TRIM(b.`title`) USING utf8mb4)) COLLATE utf8mb4_general_ci
              = LOWER(CONVERT(TRIM(s.`title`) USING utf8mb4)) COLLATE utf8mb4_general_ci
       OR BINARY b.`book_code`
              = BINARY CONCAT('LD-BK-', UPPER(MD5(CONCAT(s.`category_id`, ':', s.`isbn`))))
);

SELECT ROW_COUNT() AS `books_inserted_this_run`;

-- Categories that still have no books at all.
SELECT c.`id`, c.`name`
FROM `categories` AS c
LEFT JOIN `books` AS b ON b.`category_id` = c.`id`
WHERE b.`id` IS NULL
ORDER BY c.`id`;

-- Planned sample books that were not found in their intended category.
SELECT s.`category_id`, s.`category_name`, s.`title` AS `sample_not_added`
FROM `seed_books` AS s
WHERE NOT EXISTS (
    SELECT 1
    FROM `books` AS b
    WHERE b.`category_id` = s.`category_id`
      AND (
          CONVERT(REPLACE(COALESCE(b.`isbn`, ''), '-', '') USING utf8mb4) COLLATE utf8mb4_general_ci
              = CONVERT(s.`isbn` USING utf8mb4) COLLATE utf8mb4_general_ci
          OR LOWER(CONVERT(TRIM(b.`title`) USING utf8mb4)) COLLATE utf8mb4_general_ci
              = LOWER(CONVERT(TRIM(s.`title`) USING utf8mb4)) COLLATE utf8mb4_general_ci
          OR BINARY b.`book_code`
              = BINARY CONCAT('LD-BK-', UPPER(MD5(CONCAT(s.`category_id`, ':', s.`isbn`))))
      )
)
ORDER BY s.`category_id`;

DROP TEMPORARY TABLE `seed_books`;
