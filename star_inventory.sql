-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 18, 2026 at 07:41 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `star_inventory`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_add_part` (IN `p_name` VARCHAR(100), IN `p_type` VARCHAR(50), IN `p_manu` VARCHAR(100), IN `p_qty` INT, IN `p_price` DECIMAL(10,2))   BEGIN
    INSERT INTO computer_parts (part_name, part_type, manufacturer, quantity, price)
    VALUES (p_name, p_type, p_manu, p_qty, p_price);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bulk_update_price` (IN `p_updates` JSON)   BEGIN
    DECLARE i INT DEFAULT 0;
    DECLARE v_id INT;
    DECLARE v_price DECIMAL(10,2);
    DECLARE v_len INT;
    SET v_len = JSON_LENGTH(p_updates);
    WHILE i < v_len DO
        SET v_id = JSON_UNQUOTE(JSON_EXTRACT(p_updates, CONCAT('$[', i, '].id')));
        SET v_price = JSON_UNQUOTE(JSON_EXTRACT(p_updates, CONCAT('$[', i, '].price')));
        UPDATE computer_parts SET price = v_price WHERE id = v_id;
        SET i = i + 1;
    END WHILE;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bulk_update_quantity` (IN `p_updates` JSON)   BEGIN
    DECLARE i INT DEFAULT 0;
    DECLARE v_id INT;
    DECLARE v_qty INT;
    DECLARE v_len INT;
    SET v_len = JSON_LENGTH(p_updates);
    WHILE i < v_len DO
        SET v_id = JSON_UNQUOTE(JSON_EXTRACT(p_updates, CONCAT('$[', i, '].id')));
        SET v_qty = JSON_UNQUOTE(JSON_EXTRACT(p_updates, CONCAT('$[', i, '].quantity')));
        UPDATE computer_parts SET quantity = v_qty WHERE id = v_id;
        SET i = i + 1;
    END WHILE;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_delete_part` (IN `p_id` INT)   BEGIN
    DELETE FROM computer_parts WHERE id = p_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_get_all_stock_history` (IN `p_limit` INT)   BEGIN
    SELECT t.*, p.part_name
    FROM stock_transactions t
    JOIN computer_parts p ON t.part_id = p.id
    ORDER BY t.created_at DESC
    LIMIT p_limit;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_get_low_stock` (IN `p_threshold` INT)   BEGIN
    SELECT * FROM computer_parts WHERE quantity <= p_threshold ORDER BY quantity ASC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_get_part_by_id` (IN `p_id` INT)   BEGIN
    SELECT * FROM computer_parts WHERE id = p_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_get_total_value` (OUT `p_total` DECIMAL(15,2))   BEGIN
    SELECT IFNULL(SUM(quantity * price), 0) INTO p_total FROM computer_parts;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_stock_in` (IN `p_part_id` INT, IN `p_qty` INT, IN `p_reason` VARCHAR(255), IN `p_user` VARCHAR(100))   BEGIN
    UPDATE computer_parts SET quantity = quantity + p_qty WHERE id = p_part_id;
    INSERT INTO stock_transactions (part_id, type, quantity, reason, created_by)
    VALUES (p_part_id, 'in', p_qty, p_reason, p_user);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_stock_out` (IN `p_part_id` INT, IN `p_qty` INT, IN `p_reason` VARCHAR(255), IN `p_user` VARCHAR(100))   BEGIN
    DECLARE curr_qty INT;
    SELECT quantity INTO curr_qty FROM computer_parts WHERE id = p_part_id;
    IF curr_qty >= p_qty THEN
        UPDATE computer_parts SET quantity = quantity - p_qty WHERE id = p_part_id;
        INSERT INTO stock_transactions (part_id, type, quantity, reason, created_by)
        VALUES (p_part_id, 'out', p_qty, p_reason, p_user);
    ELSE
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient stock';
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_update_part` (IN `p_id` INT, IN `p_name` VARCHAR(100), IN `p_type` VARCHAR(50), IN `p_manu` VARCHAR(100), IN `p_qty` INT, IN `p_price` DECIMAL(10,2))   BEGIN
    UPDATE computer_parts
    SET part_name = p_name,
        part_type = p_type,
        manufacturer = p_manu,
        quantity = p_qty,
        price = p_price
    WHERE id = p_id;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `computer_parts`
--

CREATE TABLE `computer_parts` (
  `id` int(11) NOT NULL,
  `part_name` varchar(100) NOT NULL,
  `part_type` varchar(50) NOT NULL,
  `manufacturer` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `date_added` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `computer_parts`
--

INSERT INTO `computer_parts` (`id`, `part_name`, `part_type`, `manufacturer`, `quantity`, `price`, `date_added`) VALUES
(1, 'Intel Core i9-13900K', 'CPU', 'Intel', 10, 24500.00, '2026-05-18 05:37:41'),
(2, 'AMD Ryzen 9 7950X', 'CPU', 'AMD', 5, 23500.00, '2026-05-18 05:37:41'),
(3, 'Corsair Vengeance 32GB DDR5', 'RAM', 'Corsair', 15, 7500.00, '2026-05-18 05:37:41'),
(4, 'NVIDIA RTX 4090', 'GPU', 'NVIDIA', 3, 95000.00, '2026-05-18 05:37:41'),
(5, 'Samsung 980 Pro 1TB', 'Storage', 'Samsung', 8, 6500.00, '2026-05-18 05:37:41');

-- --------------------------------------------------------

--
-- Table structure for table `login_history`
--

CREATE TABLE `login_history` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `login_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_history`
--

INSERT INTO `login_history` (`id`, `username`, `login_time`, `ip_address`, `user_agent`) VALUES
(1, 'admin', '2026-05-18 05:40:18', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36'),
(2, 'staff', '2026-05-18 05:40:50', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- Table structure for table `stock_transactions`
--

CREATE TABLE `stock_transactions` (
  `id` int(11) NOT NULL,
  `part_id` int(11) NOT NULL,
  `type` enum('in','out') NOT NULL,
  `quantity` int(11) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `created_by` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('staff','admin') DEFAULT 'staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2026-05-18 05:37:41'),
(2, 'staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', '2026-05-18 05:37:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `computer_parts`
--
ALTER TABLE `computer_parts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_history`
--
ALTER TABLE `login_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `part_id` (`part_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `computer_parts`
--
ALTER TABLE `computer_parts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `login_history`
--
ALTER TABLE `login_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD CONSTRAINT `stock_transactions_ibfk_1` FOREIGN KEY (`part_id`) REFERENCES `computer_parts` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
