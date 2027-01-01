#create database:
    1.CREATE DATABASE udc;

#verify database:
    2.SHOW DATABASES;
#create a dedicated udc user
    3.CREATE USER 'udc_user'@'localhost' IDENTIFIED BY 'YourStrongPassword';

#Grant database permission:
    4.GRANT SELECT, INSERT, UPDATE, DELETE ON udc.* TO 'udc_user'@'localhost';

#Create user table:
    5.USE udc;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    age INT,
    country VARCHAR(100)
);

#verify users permission
    SHOW GRANTS FOR 'udc_user'@'localhost';