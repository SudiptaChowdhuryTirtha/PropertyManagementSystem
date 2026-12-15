CREATE DATABASE property_management;
USE property_management;

CREATE TABLE properties (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    title    VARCHAR(150) NOT NULL,
    location VARCHAR(150) NOT NULL,
    type     VARCHAR(50)  NOT NULL,
    price    INT          NOT NULL,
    beds     INT          NOT NULL,
    baths    INT          NOT NULL,
    area     INT          NOT NULL
);

INSERT INTO properties (id, title, location, type, price, beds, baths, area) VALUES
    (1, 'Modern Family Apartment', 'Dhanmondi, Dhaka', 'apartment', 35000, 3, 2, 1430),
    (2, 'Luxury Duplex House',     'Gulshan, Dhaka',   'house',     86000, 5, 4, 2600),
    (3, 'Cozy Studio Flat',        'Dhanmondi, Dhaka', 'apartment', 35000, 3, 2, 1430),
    (4, 'Green View Apartment',    'Dhanmondi, Dhaka', 'apartment', 35000, 3, 2, 1430),
    (5, 'Spacious Corner House',   'Dhanmondi, Dhaka', 'house',     86000, 5, 4, 2600),
    (6, 'Modern Family Apartment', 'Dhanmondi, Dhaka', 'apartment', 35000, 3, 2, 1430),
    (7, 'Modern Family Apartment', 'Dhanmondi, Dhaka', 'apartment', 35000, 3, 2, 1430),
    (8, 'Modern Family Apartment', 'Dhanmondi, Dhaka', 'apartment', 35000, 3, 2, 1430);

CREATE TABLE appointments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    renter      VARCHAR(100) NOT NULL,
    property_id INT          NOT NULL,
    property    VARCHAR(150) NOT NULL,
    date        DATE         NOT NULL,
    time        VARCHAR(10)  NOT NULL,
    note        VARCHAR(100) NOT NULL,
    status      VARCHAR(10)  NOT NULL DEFAULT 'Pending'
);

CREATE TABLE favorites (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    renter      VARCHAR(100) NOT NULL,
    property_id INT          NOT NULL
);
