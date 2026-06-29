-- ITP4523M Premium Living — CreateProjectDB.sql
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";

DROP DATABASE IF EXISTS projectDB;
CREATE DATABASE IF NOT EXISTS projectDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE projectDB;

DROP TABLE IF EXISTS FurnitureMaterials;
DROP TABLE IF EXISTS OrderFurnitures;
DROP TABLE IF EXISTS Orders;
DROP TABLE IF EXISTS Staffs;
DROP TABLE IF EXISTS Furnitures;
DROP TABLE IF EXISTS Customers;
DROP TABLE IF EXISTS Materials;

CREATE TABLE Materials (
    mid INT NOT NULL AUTO_INCREMENT,
    mname VARCHAR(255) NOT NULL,
    mqty INT NOT NULL DEFAULT 0,
    munit VARCHAR(50) NOT NULL,
    PRIMARY KEY (mid)
) ENGINE=InnoDB;
INSERT INTO Materials (mname, mqty, munit) VALUES
('Oak Wood Plank', 500, 'pcs'),
('Steel Tube', 200, 'meter'),
('Fabric Cloth', 100, 'meter'),
('High Density Foam', 50, 'block');

CREATE TABLE Customers (
    cid INT NOT NULL AUTO_INCREMENT,
    cname VARCHAR(255) NOT NULL,
    cpassword VARCHAR(255) NOT NULL,
    cfirstname VARCHAR(100) DEFAULT NULL,
    clastname VARCHAR(100) DEFAULT NULL,
    cemail VARCHAR(255) DEFAULT NULL,
    ctel VARCHAR(20) NOT NULL,
    caddr VARCHAR(255) NOT NULL,
    company VARCHAR(255),
    PRIMARY KEY (cid)
) ENGINE=InnoDB;
INSERT INTO Customers (cname, cpassword, cfirstname, clastname, cemail, ctel, caddr, company) VALUES
('taiman', '$2y$10$gCN5qR0obNdo4A9VO9GLXebvVbqoPdKXoI1CX3CJiy1corkRwibpS', 'Tai Man', 'Chan', 'taiman@example.com', '23456789', 'Flat A, 12/F Sunshine Building, Mong Kok, Kowloon', 'ABC Trading Ltd.'),
('siuming', '$2y$10$ql8Q9HruZyKYSql2M4K8Ee4Xj6fP9tR8wlszRPcGTBvflvYWMaAzm', 'Siu', 'Ming', 'siuming@example.com', '98765432', 'Room 8, 3/F Harbour View Court, Tsuen Wan, New Territories', NULL);

CREATE TABLE Furnitures (
    fid INT NOT NULL AUTO_INCREMENT,
    fname VARCHAR(255) NOT NULL,
    fdesc VARCHAR(255) NOT NULL,
    fprice DECIMAL(10, 2) NOT NULL,
    fimage VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (fid)
) ENGINE=InnoDB;
INSERT INTO Furnitures (fname, fdesc, fprice, fimage) VALUES
('Oak Dining Chair', 'Classic style dining chair made of solid oak.', 450.00, 'images/chair.png'),
('Large Dining Table', '6-seater dining table, perfect for families.', 2500.00, 'images/table.png'),
('3-Seater Fabric Sofa', 'Comfortable grey fabric sofa with foam filling.', 3800.00, 'images/sofa.png'),
('Wooden Wardrobe', 'Double door wardrobe with hanging space.', 1800.00, 'images/wardrobe.png'),
('Industrial Bookshelf', 'Modern style bookshelf with steel frame.', 1200.00, 'images/storage_rack.png'),
('Queen Size Bed Frame', 'Sturdy bed frame for queen size mattress.', 2200.00, 'images/bed_frame.png');

CREATE TABLE Staffs (
    sid INT NOT NULL AUTO_INCREMENT,
    spassword VARCHAR(255) NOT NULL,
    sname VARCHAR(255) NOT NULL,
    srole VARCHAR(50) NOT NULL,
    stel VARCHAR(20) NOT NULL,
    PRIMARY KEY (sid)
) ENGINE=InnoDB;
INSERT INTO Staffs (spassword, sname, srole, stel) VALUES
('$2y$10$hd3y0BpKIs/uOFvXn.lY0uwOh.Rv0eRVnAdozNeA8gCjofC2I8WAW', 'Admin', 'Administrator', '12345678');

CREATE TABLE Orders (
    oid INT NOT NULL AUTO_INCREMENT,
    odate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ototalamount DECIMAL(10, 2) NOT NULL,
    cid INT NOT NULL,
    odeliverydate DATETIME DEFAULT NULL,
    oexpecteddeliverydate DATETIME NOT NULL,
    odeliveraddress TEXT NOT NULL,
    odeliveryoption VARCHAR(20) NOT NULL DEFAULT 'free',
    opaymentmethod VARCHAR(20) NOT NULL DEFAULT 'bank',
    ostatus INT DEFAULT 1 NOT NULL,
    PRIMARY KEY (oid),
    FOREIGN KEY (cid) REFERENCES Customers(cid)
) ENGINE=InnoDB;
INSERT INTO Orders (oid, odate, ototalamount, cid, odeliverydate, oexpecteddeliverydate, odeliveraddress, odeliveryoption, opaymentmethod, ostatus) VALUES
(1, '2026-06-20 10:00:00', 480.00, 1, '2026-06-23 14:00:00', '2026-06-23 14:00:00', 'Flat A, 12/F Sunshine Building, Mong Kok, Kowloon', 'standard', 'bank', 2),
(2, '2026-06-18 09:00:00', 2400.00, 1, NULL, '2026-06-19 10:00:00', 'Flat A, 12/F Sunshine Building, Mong Kok, Kowloon', 'express', 'cod', 1);

CREATE TABLE OrderFurnitures (
    oid INT NOT NULL,
    fid INT NOT NULL,
    oqty INT NOT NULL,
    PRIMARY KEY (fid, oid),
    FOREIGN KEY (fid) REFERENCES Furnitures(fid),
    FOREIGN KEY (oid) REFERENCES Orders(oid)
) ENGINE=InnoDB;
INSERT INTO OrderFurnitures (oid, fid, oqty) VALUES
(1, 1, 1),
(2, 6, 1);

CREATE TABLE FurnitureMaterials (
    fid INT NOT NULL,
    mid INT NOT NULL,
    pmqty INT NOT NULL,
    PRIMARY KEY (fid, mid),
    FOREIGN KEY (fid) REFERENCES Furnitures(fid),
    FOREIGN KEY (mid) REFERENCES Materials(mid)
) ENGINE=InnoDB;
INSERT INTO FurnitureMaterials (fid, mid, pmqty) VALUES
(1, 1, 2), (2, 1, 10), (3, 1, 5), (3, 3, 10), (3, 4, 3),
(4, 1, 15), (5, 1, 4), (5, 2, 6), (6, 1, 12);

COMMIT;
