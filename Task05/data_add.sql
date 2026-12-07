PRAGMA foreign_keys = ON;

-- 1. Профессия для новых пользователей (добавляем при необходимости)
INSERT OR IGNORE INTO occupations (name) VALUES ('student');

-- 2. Пять новых пользователей (вы + 4 соседа по списку группы)
-- Замените ФИО и email на реальные (свой email должен совпадать в блоке отзывов ниже)
INSERT INTO users (name, email, gender, register_date, occupation_id)
SELECT 'Кудряшов А.А.', 'artem060805@mail.ru', 'male', date('now'), o.id
FROM occupations o WHERE o.name = 'student'
UNION ALL
SELECT 'Чукмарёв Т.И.', 'Timur@mail.ru', 'male', date('now'), o.id
FROM occupations o WHERE o.name = 'student'
UNION ALL
SELECT 'Артамонов А.А.', 'Sasha@mail.ru', 'male', date('now'), o.id
FROM occupations o WHERE o.name = 'student'
UNION ALL
SELECT 'Плеханова А.А.', 'Arina@mail.ru', 'female', date('now'), o.id
FROM occupations o WHERE o.name = 'student'
UNION ALL
SELECT 'Харитонова Д.А.', 'Dasha@mail.ru', 'female', date('now'), o.id
FROM occupations o WHERE o.name = 'student';

-- 3. Три новых фильма разных жанров
INSERT INTO movies (title, release_year, rating) VALUES
    ('Новый фильм Драма (2025)', 2025, 0.0),
    ('Новый фильм Комедия (2024)', 2024, 0.0),
    ('Новый фильм Фантастика (2023)', 2023, 0.0);

-- Жанры (добавляем при отсутствии)
INSERT OR IGNORE INTO genres (name) VALUES ('Drama'), ('Comedy'), ('Sci-Fi');

-- Связь новых фильмов с жанрами без привязки к id
INSERT OR IGNORE INTO movie_genres (movie_id, genre_id)
SELECT m.id, g.id
FROM movies m
JOIN genres g ON g.name = 'Drama'
WHERE m.title = 'Новый фильм Драма (2025)';

INSERT OR IGNORE INTO movie_genres (movie_id, genre_id)
SELECT m.id, g.id
FROM movies m
JOIN genres g ON g.name = 'Comedy'
WHERE m.title = 'Новый фильм Комедия (2024)';

INSERT OR IGNORE INTO movie_genres (movie_id, genre_id)
SELECT m.id, g.id
FROM movies m
JOIN genres g ON g.name = 'Sci-Fi'
WHERE m.title = 'Новый фильм Фантастика (2023)';

-- 4. Три новых отзыва о добавленных фильмах от себя (по email)
INSERT INTO ratings (user_id, movie_id, rating, timestamp)
SELECT u.id, m.id, 5.0, CAST(strftime('%s', 'now') AS INTEGER)
FROM users u
JOIN movies m ON m.title = 'Новый фильм Драма (2025)'
WHERE u.email = 'artem060805@mail.ru'
UNION ALL
SELECT u.id, m.id, 4.0, CAST(strftime('%s', 'now') AS INTEGER)
FROM users u
JOIN movies m ON m.title = 'Новый фильм Комедия (2024)'
WHERE u.email = 'artem060805@mail.ru'
UNION ALL
SELECT u.id, m.id, 4.5, CAST(strftime('%s', 'now') AS INTEGER)
FROM users u
JOIN movies m ON m.title = 'Новый фильм Фантастика (2023)'
WHERE u.email = 'artem060805@mail.ru';

-- Пересчёт среднего рейтинга у добавленных фильмов
UPDATE movies
SET rating = COALESCE(
    (SELECT ROUND(AVG(r.rating), 2) FROM ratings r WHERE r.movie_id = movies.id),
    rating
)
WHERE title IN (
    'Новый фильм Драма (2025)',
    'Новый фильм Комедия (2024)',
    'Новый фильм Фантастика (2023)'
);
