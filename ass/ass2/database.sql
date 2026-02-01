CREATE DATABASE IF NOT EXISTS web1220211_db;
USE web1220211_db;


CREATE TABLE trips (
    trip_id INT PRIMARY KEY AUTO_INCREMENT,
    trip_name VARCHAR(200) NOT NULL,
    destination VARCHAR(200) NOT NULL,
    duration_days INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    available_seats INT NOT NULL,
    description TEXT,
    itinerary TEXT,
    inclusions TEXT,
    exclusions TEXT,
    requirements TEXT,
    image_url VARCHAR(255)
);

CREATE TABLE bookings (
    booking_id INT PRIMARY KEY AUTO_INCREMENT,
    trip_id INT NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    num_travelers INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50),
    card_number VARCHAR(20),
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    special_requests TEXT,
    FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE
);

INSERT INTO trips (trip_name, destination, duration_days, price, start_date, end_date, available_seats, description, itinerary, inclusions, exclusions, requirements, image_url) VALUES
('Jerusalem Historical Tour', 'Jerusalem', 3, 450.00, '2025-03-10', '2025-03-12', 25, 'A guided historical and religious tour in Jerusalem covering major landmarks.', 'Day 1: Old City tour|Day 2: Al-Aqsa Mosque and Dome of the Rock|Day 3: Mount of Olives and departure', '2 nights hotel|Daily breakfast|Professional tour guide|Transportation', 'Lunch meals|Personal expenses|Optional activities', 'Valid passport|Comfortable walking shoes|Moderate fitness level', 'images/jerusalem.jpg'),
('Comprehensive Palestine Tour', 'Multiple Cities', 10, 1800.00, '2025-12-10', '2025-12-19', 8, 'Complete tour covering all major Palestinian cities and sites.', 'Day 1: Jerusalem|Day 2: Bethlehem|Day 3: Hebron|Day 4: Dead Sea|Day 5: Jericho|Day 6: Ramallah|Day 7: Nablus|Day 8: Jenin|Day 9: Nazareth|Day 10: Departure', '9 nights hotels|Breakfast and dinner|Professional guide|All transport|Entrance fees|Travel insurance', 'International flights|Lunch|Personal expenses|Optional activities', 'Valid passport (6+ months)|Travel insurance|Good fitness level|Comfortable walking shoes', 'images/akka.jpg');
