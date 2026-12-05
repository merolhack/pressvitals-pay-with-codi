CREATE DATABASE IF NOT EXISTS wp_previous;
CREATE DATABASE IF NOT EXISTS wp_woo;
GRANT ALL ON wp_latest.* TO 'wp'@'%';
GRANT ALL ON wp_previous.* TO 'wp'@'%';
GRANT ALL ON wp_woo.* TO 'wp'@'%';
