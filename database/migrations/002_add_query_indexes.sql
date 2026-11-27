-- Index alignés sur les requêtes réelles : stock disponible (Server::QUERY), locations d'un utilisateur
-- triées par date (Rental::forUser), code de vérification d'un utilisateur pour un usage (VerificationCode).

-- migrate:up
CREATE INDEX rentals_availability ON rentals (server_id, status, end_date);

CREATE INDEX rentals_user_start ON rentals (user_id, start_date);

CREATE INDEX verification_codes_user_purpose ON verification_codes (user_id, purpose);

-- migrate:down
DROP INDEX rentals_availability;
DROP INDEX rentals_user_start;
DROP INDEX verification_codes_user_purpose;
