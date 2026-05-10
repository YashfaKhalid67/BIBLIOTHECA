-- Library Management System Database Setup
-- Run this SQL in your MySQL client or phpMyAdmin

CREATE DATABASE IF NOT EXISTS library_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_db;

-- Users table (admins and clients)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'client') DEFAULT 'client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Books table
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(150) NOT NULL,
    isbn VARCHAR(20) UNIQUE,
    genre VARCHAR(100),
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    published_year INT,
    description TEXT,
    cover_color VARCHAR(7) DEFAULT '#4a6741',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Borrowing records
CREATE TABLE IF NOT EXISTS borrowings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM('borrowed', 'returned', 'overdue') DEFAULT 'borrowed',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
);

-- Insert default admin account (password: admin123)
INSERT INTO users (name, email, password, role) VALUES 
('Admin User', 'admin@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin')
ON DUPLICATE KEY UPDATE id=id;

-- Insert sample client (password: client123)
INSERT INTO users (name, email, password, role) VALUES 
('John Reader', 'john@example.com', '$2y$10$TKh8H1.PfunDNwJZxGAtKO.nqzlLsqJzKmUgjUBYVfEfAtv/nCvHS', 'client')
ON DUPLICATE KEY UPDATE id=id;

-- Insert sample books
INSERT INTO books (title, author, isbn, genre, total_copies, available_copies, published_year, description, cover_color) VALUES
('The Great Gatsby', 'F. Scott Fitzgerald', '978-0-7432-7356-5', 'Classic Fiction', 3, 3, 1925, 'A story of the mysteriously wealthy Jay Gatsby and his love for Daisy Buchanan.', '#8B4513'),
('To Kill a Mockingbird', 'Harper Lee', '978-0-06-112008-4', 'Classic Fiction', 2, 2, 1960, 'The story of racial injustice and the loss of innocence in the American South.', '#2E4057'),
('1984', 'George Orwell', '978-0-45-228285-3', 'Dystopian', 4, 4, 1949, 'A dystopian novel set in a totalitarian society ruled by Big Brother.', '#4a1942'),
('Pride and Prejudice', 'Jane Austen', '978-0-14-143951-8', 'Romance', 2, 2, 1813, 'A romantic novel about the Bennet family daughters and their marriages.', '#5c4827'),
('The Alchemist', 'Paulo Coelho', '978-0-06-231609-7', 'Philosophy', 5, 5, 1988, 'A philosophical novel about following your dreams and listening to your heart.', '#1a5276'),
('Harry Potter and the Sorcerer''s Stone', 'J.K. Rowling', '978-0-439-70818-8', 'Fantasy', 6, 6, 1997, 'A young boy discovers he is a wizard and begins his education at Hogwarts.', '#922b21'),
('The Hobbit', 'J.R.R. Tolkien', '978-0-547-92822-7', 'Fantasy', 3, 3, 1937, 'A fantasy novel about the journey of Bilbo Baggins to win a share of treasure.', '#1e8449'),
('Brave New World', 'Aldous Huxley', '978-0-06-085052-4', 'Dystopian', 2, 2, 1932, 'A dystopian novel set in a futuristic world state where citizens are conditioned.', '#7d6608'),
('The Catcher in the Rye', 'J.D. Salinger', '978-0-31-676948-0', 'Coming-of-age', 3, 3, 1951, 'A story of teenage alienation and loss of innocence in post-war America.', '#6c3483'),
('Moby Dick', 'Herman Melville', '978-0-14-243723-9', 'Adventure', 2, 2, 1851, 'The story of Captain Ahab''s obsessive quest to hunt the white whale.', '#1a252f')
ON DUPLICATE KEY UPDATE id=id;