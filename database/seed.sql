-- Données d'essai de L'Atelier du Gier (énoncé du TP 3) : 4 catégories, 5 articles.
-- INSERT OR IGNORE avec des id fixes : relancer le seed ne crée pas de doublon.
INSERT OR IGNORE INTO categories (id, nom) VALUES
(1, 'Meuble'),
(2, 'Luminaire'),
(3, 'Objet'),
(4, 'Décoration');

INSERT OR IGNORE INTO articles (id, nom, categorie_id, description, prix, disponible, image, date_creation, model) VALUES
(1, 'Table basse en noyer', 1, 'Table basse en noyer massif, plateau de 3 cm assemblé à la main et pieds fuselés. Finition huile dure, qui fonce doucement avec le temps. 110 × 60 cm.', 389.00, 1, 'table.svg', '2026-09-05 10:00:00', 'table'),
(2, 'Lampe d''appoint en chêne', 2, 'Lampe à poser au pied tourné dans le chêne du Pilat, abat-jour en lin naturel. Câble textile et interrupteur en laiton. Ampoule E27 non fournie.', 120.00, 1, 'lampe.svg', '2026-09-25 10:00:00', 'lampe'),
(3, 'Planche de découpe en hêtre', 3, 'Planche en bois de bout de hêtre, qui ne s''émousse pas et protège vos couteaux. Rainure à jus et patins antidérapants. 40 × 28 cm.', 45.00, 1, NULL, '2026-10-10 10:00:00', 'planche'),
(4, 'Étagère murale en châtaignier', 1, 'Étagère à trois niveaux en châtaignier, consoles assemblées à queue-d''aronde. Se fixe au mur avec deux taquets cachés. 90 × 20 × 70 cm.', 179.00, 1, NULL, '2026-10-28 10:00:00', 'etagere'),
(5, 'Tabouret en chêne massif', 1, 'Tabouret au plateau rond creusé à la main, quatre pieds légèrement écartés et barreaux chevillés. Hauteur d''assise 45 cm.', 95.00, 1, NULL, '2026-11-15 10:00:00', 'tabouret');
