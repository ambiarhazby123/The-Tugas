CREATE DATABASE IF NOT EXISTS monolith_archive
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE monolith_archive;

CREATE TABLE IF NOT EXISTS multimedia (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(100) NOT NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_multimedia_path (file_path),
    KEY idx_multimedia_recent (uploaded_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE multimedia
SET title = 'Mobile Legends: Bang Bang',
    description = 'Logo Mobile Legends: Bang Bang.',
    file_path = 'uploads/monolith/508945005cbb151a7c7a709c241b6d3d.jpg',
    file_type = 'image/jpeg'
WHERE file_path = 'uploads/monolith/bebbd486908ead1fadcbeb3d512111e9.webp';

INSERT INTO multimedia (title, description, file_path, file_type)
SELECT 'Mobile Legends: Bang Bang',
       'Logo Mobile Legends: Bang Bang.',
       'uploads/monolith/508945005cbb151a7c7a709c241b6d3d.jpg',
       'image/jpeg'
WHERE NOT EXISTS (
    SELECT 1
    FROM multimedia
    WHERE file_path = 'uploads/monolith/508945005cbb151a7c7a709c241b6d3d.jpg'
);

UPDATE multimedia
SET title = 'Video 0724',
    description = 'Video hasil magang.',
    file_type = 'video/mp4'
WHERE file_path = 'uploads/monolith/2ec18af5e8a3970d3bc597c5eeb41373.mp4';

INSERT INTO multimedia (title, description, file_path, file_type)
SELECT 'Video 0724',
       'Video hasil magang.',
       'uploads/monolith/2ec18af5e8a3970d3bc597c5eeb41373.mp4',
       'video/mp4'
WHERE NOT EXISTS (
    SELECT 1
    FROM multimedia
    WHERE file_path = 'uploads/monolith/2ec18af5e8a3970d3bc597c5eeb41373.mp4'
);

DELETE FROM multimedia WHERE file_type = 'application/pdf';
