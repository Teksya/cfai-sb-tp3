-- Modèle 3D affiché pour chaque article (dessiné par public/assets/js/wood.js). Sans modèle, l'image sert de secours.

-- migrate:up
ALTER TABLE articles ADD COLUMN model TEXT NULL CHECK (model IN ('table', 'chaise', 'buffet', 'lampe', 'suspension', 'coupe', 'planche'));

UPDATE articles SET model = CASE id
    WHEN 1 THEN 'table'
    WHEN 2 THEN 'chaise'
    WHEN 3 THEN 'buffet'
    WHEN 4 THEN 'lampe'
    WHEN 5 THEN 'suspension'
    WHEN 6 THEN 'lampe'
    WHEN 7 THEN 'coupe'
    WHEN 8 THEN 'planche'
END;

-- migrate:down
ALTER TABLE articles DROP COLUMN model;
