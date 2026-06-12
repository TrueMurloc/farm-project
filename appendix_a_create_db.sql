-- appendix_a_create_db.sql
-- Створення БД та таблиць для інформаційної системи ОСББ

CREATE DATABASE IF NOT EXISTS osbb_db
CHARACTER SET = utf8mb4
COLLATE = utf8mb4_general_ci;
USE osbb_db;

-- Таблиця Building
CREATE TABLE IF NOT EXISTS Building (
  BuildingID INT AUTO_INCREMENT PRIMARY KEY,
  Address VARCHAR(255) NOT NULL,
  Entrances INT NOT NULL,
  TotalArea DECIMAL(10,2) DEFAULT 0.00
) ENGINE=InnoDB;

-- Таблиця Owners (співвласники)
CREATE TABLE IF NOT EXISTS Owners (
  OwnerID INT AUTO_INCREMENT PRIMARY KEY,
  FullName VARCHAR(150) NOT NULL,
  Phone VARCHAR(30),
  Email VARCHAR(100)
) ENGINE=InnoDB;

-- Таблиця Apartments (квартири)
CREATE TABLE IF NOT EXISTS Apartments (
  ApartmentID INT AUTO_INCREMENT PRIMARY KEY,
  BuildingID INT NOT NULL,
  Number VARCHAR(20) NOT NULL,
  Area DECIMAL(7,2) NOT NULL,
  Rooms TINYINT NOT NULL,
  OwnerID INT,
  Tariff DECIMAL(10,2) NOT NULL COMMENT 'тариф за 1 м2',
  CONSTRAINT fk_apartment_building FOREIGN KEY (BuildingID) REFERENCES Building(BuildingID) ON DELETE CASCADE,
  CONSTRAINT fk_apartment_owner FOREIGN KEY (OwnerID) REFERENCES Owners(OwnerID) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Таблиця Accruals (нарахування)
CREATE TABLE IF NOT EXISTS Accruals (
  AccrualID INT AUTO_INCREMENT PRIMARY KEY,
  ApartmentID INT NOT NULL,
  AccrualType VARCHAR(50) NOT NULL,
  Amount DECIMAL(10,2) NOT NULL,
  DateAccrued DATE NOT NULL,
  CONSTRAINT fk_accrual_apartment FOREIGN KEY (ApartmentID) REFERENCES Apartments(ApartmentID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Таблиця Payments (платежі)
CREATE TABLE IF NOT EXISTS Payments (
  PaymentID INT AUTO_INCREMENT PRIMARY KEY,
  ApartmentID INT NOT NULL,
  PaymentDate DATE NOT NULL,
  Amount DECIMAL(10,2) NOT NULL,
  PaymentType VARCHAR(50) NOT NULL,
  Comment VARCHAR(255),
  CONSTRAINT fk_payment_apartment FOREIGN KEY (ApartmentID) REFERENCES Apartments(ApartmentID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Таблиця Requests (заявки мешканців)
CREATE TABLE IF NOT EXISTS Requests (
  RequestID INT AUTO_INCREMENT PRIMARY KEY,
  ApartmentID INT NOT NULL,
  Description TEXT NOT NULL,
  Status ENUM('new','in_progress','done') DEFAULT 'new',
  RequestDate DATE NOT NULL,
  Executor VARCHAR(120),
  CONSTRAINT fk_request_apartment FOREIGN KEY (ApartmentID) REFERENCES Apartments(ApartmentID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Індекси
CREATE INDEX IF NOT EXISTS idx_owner_fullname ON Owners(FullName);
CREATE INDEX IF NOT EXISTS idx_apartment_number ON Apartments(Number);
CREATE INDEX IF NOT EXISTS idx_accrual_date ON Accruals(DateAccrued);
CREATE INDEX IF NOT EXISTS idx_payment_date ON Payments(PaymentDate);
CREATE INDEX IF NOT EXISTS idx_request_status ON Requests(Status);

-- Тестові дані
INSERT INTO Building (Address, Entrances, TotalArea) VALUES
('вул. Шевченка 10, м. Львів', 3, 2500.00);

INSERT INTO Owners (FullName, Phone, Email) VALUES
('Іваненко Іван Іванович','+380671112233','ivan@example.com'),
('Петренко Олена Петрівна','+380671223344','olena.p@example.com'),
('Коваль Андрій Сергійович','+380671334455','andr.k@example.com'),
('Шевчук Марія Олегівна','+380671445566','maria.s@example.com'),
('Бондаренко Олексій Віталійович','+380671556677','olex@example.com'),
('Гнатюк Катерина Ігорівна','+380671667788','katia.g@example.com');

INSERT INTO Apartments (BuildingID, Number, Area, Rooms, OwnerID, Tariff) VALUES
(1, '1A', 45.50, 2, 1, 6.50),
(1, '1B', 58.20, 3, 2, 6.50),
(1, '2A', 72.00, 3, 3, 6.50),
(1, '2B', 35.75, 1, 4, 6.50),
(1, '3A', 90.30, 4, 5, 6.50),
(1, '3B', 48.00, 2, 6, 6.50);

INSERT INTO Accruals (ApartmentID, AccrualType, Amount, DateAccrued) VALUES
(1,'kvarplata', ROUND(45.50 * 6.50,2), '2025-11-01'),
(2,'kvarplata', ROUND(58.20 * 6.50,2), '2025-11-01'),
(3,'kvarplata', ROUND(72.00 * 6.50,2), '2025-11-01'),
(4,'kvarplata', ROUND(35.75 * 6.50,2), '2025-11-01'),
(5,'kvarplata', ROUND(90.30 * 6.50,2), '2025-11-01'),
(6,'kvarplata', ROUND(48.00 * 6.50,2), '2025-11-01'),
(1,'remont', 100.00, '2025-11-02'),
(3,'remont', 200.00, '2025-10-20'),
(5,'other', 50.00, '2025-09-15');

INSERT INTO Payments (ApartmentID, PaymentDate, Amount, PaymentType, Comment) VALUES
(1,'2025-11-05', 295.75, 'kvarplata', 'Оплата частково'),
(2,'2025-11-03', 378.30, 'kvarplata', 'Оплата повністю'),
(3,'2025-10-25', 100.00, 'remont', 'Аванс'),
(5,'2025-11-10', 587.00, 'kvarplata', 'Оплата'),
(6,'2025-11-12', 312.00, 'kvarplata', 'Оплата частково'),
(1,'2025-11-15', 100.00, 'remont', 'Оплата ремонту');

INSERT INTO Requests (ApartmentID, Description, Status, RequestDate, Executor) VALUES
(4,'Протікає труба у ванній','new','2025-11-02',''),
(2,'Поганий тиск гарячої води','in_progress','2025-10-28','Технік ПП "Водоканал"'),
(5,'Тріснув підлогу у коридорі','new','2025-11-05',''),
(3,'Не працює освітлення у під’їзді','done','2025-10-20','Електрик С.В.'),
(1,'Проблема з дверима під’їзду','in_progress','2025-11-08','Слюсар О.');
