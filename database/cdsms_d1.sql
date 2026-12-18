-- CDSMS Clean Production SQL Dump for Cloudflare D1 (SQLite)

-- --------------------------------------------------------
-- Table structure for table `package_list`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `package_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `training_duration` TEXT NOT NULL,
  `cost` REAL NOT NULL DEFAULT 0,
  `status` INTEGER NOT NULL DEFAULT 1,
  `date_created` TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO `package_list` (`id`, `name`, `description`, `training_duration`, `cost`, `status`, `date_created`) VALUES
(1, 'Automatic Car Training', 'This package is a sample car training package for automatic transmission.', '30 Days', 5200, 1, '2021-12-03 09:37:17'),
(2, 'Manual Car Training', 'This is a sample car driving training package for manual transmission.', '30 Days', 5200, 1, '2021-12-03 09:41:21')
ON CONFLICT(`id`) DO NOTHING;

-- --------------------------------------------------------
-- Table structure for table `enrollee_list`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `enrollee_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `reg_no` TEXT NOT NULL,
  `package_id` INTEGER NOT NULL,
  `cost` REAL NOT NULL DEFAULT 0,
  `firstname` TEXT NOT NULL,
  `middlename` TEXT DEFAULT NULL,
  `lastname` TEXT NOT NULL,
  `gender` TEXT NOT NULL,
  `dob` TEXT NOT NULL,
  `email` TEXT NOT NULL,
  `contact` TEXT NOT NULL,
  `address` TEXT NOT NULL,
  `start_date` TEXT NOT NULL,
  `time` TEXT NOT NULL,
  `status` INTEGER NOT NULL DEFAULT 0,
  `date_created` TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` TEXT DEFAULT NULL
);

CREATE INDEX IF NOT EXISTS `idx_enrollee_package_id` ON `enrollee_list` (`package_id`);

INSERT INTO `enrollee_list` (`id`, `reg_no`, `package_id`, `cost`, `firstname`, `middlename`, `lastname`, `gender`, `dob`, `email`, `contact`, `address`, `start_date`, `time`, `status`, `date_created`, `date_updated`) VALUES
(1, '2021120001', 1, 5200, 'John', 'D', 'Smith', 'Male', '1997-06-23', 'jsmith@sample.com', '0912456789', 'Here Street, There City, Anywhere, 2306', '2021-12-06', '10:00 AM - 11:30 AM', 3, '2021-12-03 13:43:46', '2021-12-03 15:00:39'),
(2, '2021120002', 2, 5200, 'Claire', 'C', 'Blake', 'Female', '1997-10-14', 'cblake@sample.com', '09123456789', 'Sample Address only', '2021-12-08', '08:00 AM - 09:30 AM', 0, '2021-12-03 13:45:25', '2021-12-03 13:45:40'),
(3, '2021120003', 1, 5200, 'Mike', 'Z', 'Williams', 'Male', '1997-07-15', 'mwilliams@sample.com', '097894565412', 'Sample Address', '2021-12-06', '10:00 AM - 11:30 AM', 2, '2021-12-03 13:46:32', '2021-12-03 15:32:25'),
(5, '2021120004', 2, 5200, 'George', 'C', 'Wilson', 'Male', '1988-10-07', 'gwilson@sample.com', '0987986654', 'Sample address23', '2021-12-04', '02:00 PM - 03:30 PM', 1, '2021-12-03 13:53:04', '2021-12-03 15:31:54'),
(6, '2021120005', 2, 5200, 'James', 'C', 'Miller', 'Male', '1997-06-23', 'jmiller@sample.com', '09123456789', 'Here St., There City, Anywhere, 2306', '2021-12-06', '12:00 PM - 01:30 PM', 0, '2021-12-03 15:52:05', NULL)
ON CONFLICT(`id`) DO NOTHING;

-- --------------------------------------------------------
-- Table structure for table `payment_list`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payment_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `enrollee_id` INTEGER NOT NULL,
  `amount` REAL NOT NULL DEFAULT 0,
  `remarks` TEXT DEFAULT NULL,
  `date_created` TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO `payment_list` (`id`, `enrollee_id`, `amount`, `remarks`, `date_created`) VALUES
(1, 1, 1200, 'First Payment', '2021-12-03 14:47:31'),
(3, 1, 1000, 'Sample', '2021-12-03 15:00:33'),
(4, 1, 3000, 'Sample Completed Payment', '2021-12-03 15:00:52'),
(6, 5, 1500, 'Sample', '2021-12-03 15:32:16'),
(7, 3, 1200, 'Test', '2021-12-03 15:32:32'),
(8, 3, 800, 'Test123', '2021-12-03 15:32:43')
ON CONFLICT(`id`) DO NOTHING;

-- --------------------------------------------------------
-- Table structure for table `system_info`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `system_info` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `meta_field` TEXT NOT NULL,
  `meta_value` TEXT NOT NULL
);

INSERT INTO `system_info` (`id`, `meta_field`, `meta_value`) VALUES
(1, 'name', 'Car Driving School Management System - PHP'),
(6, 'short_name', 'CDSMS - PHP'),
(11, 'logo', 'uploads/car-logo.jpg'),
(13, 'user_avatar', 'uploads/avatar-1.png'),
(14, 'cover', 'uploads/car-cover.jpg'),
(15, 'content', 'Array'),
(16, 'email', 'info@mensalon.com'),
(17, 'contact', '09854698789 / 78945632'),
(18, 'from_time', '11:00'),
(19, 'to_time', '21:30'),
(20, 'address', 'Under the Tree, Here Street, There City, Anywhere 1014')
ON CONFLICT(`id`) DO NOTHING;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `firstname` TEXT NOT NULL,
  `middlename` TEXT DEFAULT NULL,
  `lastname` TEXT NOT NULL,
  `username` TEXT NOT NULL,
  `password` TEXT NOT NULL,
  `avatar` TEXT DEFAULT NULL,
  `last_login` TEXT DEFAULT NULL,
  `type` INTEGER NOT NULL DEFAULT 0,
  `status` INTEGER NOT NULL DEFAULT 1,
  `date_added` TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` TEXT DEFAULT NULL
);

INSERT INTO `users` (`id`, `firstname`, `middlename`, `lastname`, `username`, `password`, `avatar`, `last_login`, `type`, `status`, `date_added`, `date_updated`) VALUES
(1, 'Administrator', NULL, 'Admin', 'admin', '0192023a7bbd73250516f069df18b500', 'uploads/avatar-1.png?v=1635556826', NULL, 1, 1, '2021-01-20 14:02:37', '2021-11-27 13:39:11')
ON CONFLICT(`id`) DO UPDATE SET `username` = 'admin', `password` = '0192023a7bbd73250516f069df18b500', `status` = 1, `type` = 1;
