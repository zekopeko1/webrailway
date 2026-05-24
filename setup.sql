CREATE DATABASE IF NOT EXISTS glazba_db;
USE glazba_db;

CREATE TABLE korisnici (
    id INT AUTO_INCREMENT PRIMARY KEY,
    korisnicko_ime VARCHAR(50) UNIQUE,
    lozinka VARCHAR(255)
);

CREATE TABLE pjesme (
    id INT AUTO_INCREMENT PRIMARY KEY,
    naziv VARCHAR(100),
    izvodjac VARCHAR(100),
    zanr VARCHAR(50),
    godina_izdanja INT,
    raspolozenje VARCHAR(50)
);

CREATE TABLE playliste (
    id INT AUTO_INCREMENT PRIMARY KEY,
    korisnik_id INT,
    pjesma_id INT,
    FOREIGN KEY (korisnik_id) REFERENCES korisnici(id),
    FOREIGN KEY (pjesma_id) REFERENCES pjesme(id)
);