-- Create system_settings table for advance configuration
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL UNIQUE,
  `setting_value` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default values for contact settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('contact_number', ''),
('contact_gmail', ''),
('contact_gpass', ''),
('contact_time', 'Mon-Fri 9AM-5PM'),
('chatgpt_key', ''),
('chatgpt_status', 'disabled'),
('chatgpt_model', 'gpt-3.5-turbo'),
('azure_key', ''),
('azure_endpoint', ''),
('azure_status', 'disabled'),
('azure_region', ''),
('azure_language', 'en')
ON DUPLICATE KEY UPDATE setting_key=setting_key;
