CREATE TABLE IF NOT EXISTS schema_migrations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    version VARCHAR(100) NOT NULL UNIQUE,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(24) NOT NULL UNIQUE,
    label_fr VARCHAR(100) NOT NULL,
    label_en VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    role_id SMALLINT UNSIGNED NOT NULL,
    email VARCHAR(191) UNIQUE,
    phone_e164 VARCHAR(32) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'active',
    email_verified_at DATETIME NULL,
    phone_verified_at DATETIME NULL,
    last_login_at DATETIME NULL,
    auth_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_users_role_status (role_id, status)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_profiles (
    user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL DEFAULT '',
    last_name VARCHAR(100) NOT NULL DEFAULT '',
    display_name VARCHAR(160) NOT NULL DEFAULT '',
    biography TEXT NOT NULL,
    profile_image_path VARCHAR(1024) NULL,
    preferred_language VARCHAR(5) NOT NULL DEFAULT 'fr',
    whatsapp_number VARCHAR(32) NULL,
    whatsapp_consent_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listing_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    label_fr VARCHAR(100) NOT NULL,
    label_en VARCHAR(100) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listing_types (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(48) NOT NULL,
    label_fr VARCHAR(120) NOT NULL,
    label_en VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_listing_type_category_code (category_id, code),
    CONSTRAINT fk_listing_types_category FOREIGN KEY (category_id) REFERENCES listing_categories(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS locations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    parent_location_id BIGINT UNSIGNED NULL,
    country_code CHAR(2) NOT NULL DEFAULT 'CM',
    country_name VARCHAR(100) NOT NULL DEFAULT 'Cameroun',
    city VARCHAR(120) NOT NULL DEFAULT '',
    district VARCHAR(120) NOT NULL DEFAULT '',
    address_hint VARCHAR(255) NOT NULL DEFAULT '',
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_locations_parent FOREIGN KEY (parent_location_id) REFERENCES locations(id) ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_locations_city_district (city, district)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    owner_user_id BIGINT UNSIGNED NOT NULL,
    agent_user_id BIGINT UNSIGNED NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    listing_type_id BIGINT UNSIGNED NULL,
    location_id BIGINT UNSIGNED NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    price_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
    currency CHAR(3) NOT NULL DEFAULT 'XAF',
    price_period VARCHAR(24) NOT NULL DEFAULT 'month',
    advance_months SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    deposit_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
    agency_fee_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
    visit_fee_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(24) NOT NULL DEFAULT 'draft',
    verification_status VARCHAR(24) NOT NULL DEFAULT 'unverified',
    availability_status VARCHAR(24) NOT NULL DEFAULT 'available',
    available_from DATE NULL,
    bedrooms SMALLINT UNSIGNED NULL,
    bathrooms SMALLINT UNSIGNED NULL,
    area_square_meters DECIMAL(10,2) NULL,
    furnished TINYINT(1) NOT NULL DEFAULT 0,
    view_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    published_at DATETIME NULL,
    deleted_at DATETIME NULL,
    CONSTRAINT fk_listings_owner FOREIGN KEY (owner_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_listings_agent FOREIGN KEY (agent_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_listings_category FOREIGN KEY (category_id) REFERENCES listing_categories(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_listings_type FOREIGN KEY (listing_type_id) REFERENCES listing_types(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_listings_location FOREIGN KEY (location_id) REFERENCES locations(id) ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_listings_status_category_created (status, category_id, created_at),
    KEY idx_listings_owner_status (owner_user_id, status),
    KEY idx_listings_agent_status (agent_user_id, status),
    KEY idx_listings_price (price_amount),
    KEY idx_listings_verification_status (verification_status, status)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listing_images (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    listing_id BIGINT UNSIGNED NOT NULL,
    file_path VARCHAR(1024) NOT NULL,
    alt_text_fr VARCHAR(255) NOT NULL DEFAULT '',
    alt_text_en VARCHAR(255) NOT NULL DEFAULT '',
    mime_type VARCHAR(100) NOT NULL DEFAULT 'image/jpeg',
    file_size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    is_cover TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_listing_images_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_listing_images_listing_sort (listing_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listing_videos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    listing_id BIGINT UNSIGNED NOT NULL,
    file_path VARCHAR(1024) NOT NULL,
    title VARCHAR(200) NOT NULL DEFAULT '',
    mime_type VARCHAR(100) NOT NULL DEFAULT 'video/mp4',
    file_size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_listing_videos_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_listing_videos_listing (listing_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listing_documents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    listing_id BIGINT UNSIGNED NOT NULL,
    document_type VARCHAR(48) NOT NULL DEFAULT 'supporting',
    file_path VARCHAR(1024) NOT NULL,
    original_name VARCHAR(255) NOT NULL DEFAULT '',
    mime_type VARCHAR(100) NOT NULL DEFAULT 'application/octet-stream',
    file_size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(24) NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_listing_documents_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_listing_documents_listing_status (listing_id, status)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listing_amenities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    listing_id BIGINT UNSIGNED NOT NULL,
    amenity_code VARCHAR(64) NOT NULL,
    label_fr VARCHAR(160) NOT NULL,
    label_en VARCHAR(160) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_listing_amenity (listing_id, amenity_code),
    CONSTRAINT fk_listing_amenities_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favorites (
    user_id BIGINT UNSIGNED NOT NULL,
    listing_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, listing_id),
    CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_favorites_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_favorites_listing (listing_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comparisons (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(160) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comparisons_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_comparisons_user_updated (user_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comparison_items (
    comparison_id BIGINT UNSIGNED NOT NULL,
    listing_id BIGINT UNSIGNED NOT NULL,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (comparison_id, listing_id),
    CONSTRAINT fk_comparison_items_comparison FOREIGN KEY (comparison_id) REFERENCES comparisons(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_comparison_items_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    listing_id BIGINT UNSIGNED NOT NULL,
    requester_user_id BIGINT UNSIGNED NOT NULL,
    intent VARCHAR(24) NOT NULL DEFAULT 'information',
    preferred_visit_period VARCHAR(48) NULL,
    preferred_visit_note VARCHAR(255) NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'pending',
    accepted_at DATETIME NULL,
    phone_shared_at DATETIME NULL,
    expires_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_requests_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_requests_requester FOREIGN KEY (requester_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_requests_listing_status (listing_id, status, created_at),
    KEY idx_requests_requester_status (requester_user_id, status, created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS request_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_id BIGINT UNSIGNED NOT NULL,
    changed_by_user_id BIGINT UNSIGNED NULL,
    previous_status VARCHAR(24) NULL,
    new_status VARCHAR(24) NOT NULL,
    note VARCHAR(500) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_request_history_request FOREIGN KEY (request_id) REFERENCES requests(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_request_history_user FOREIGN KEY (changed_by_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_request_history_request_created (request_id, created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    currency CHAR(3) NOT NULL DEFAULT 'XAF',
    balance_amount BIGINT NOT NULL DEFAULT 0,
    status VARCHAR(24) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_wallets_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallet_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    wallet_id BIGINT UNSIGNED NOT NULL,
    request_id BIGINT UNSIGNED NULL,
    transaction_type VARCHAR(24) NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'completed',
    amount BIGINT NOT NULL,
    balance_after BIGINT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'XAF',
    idempotency_key VARCHAR(120) UNIQUE,
    provider_code VARCHAR(64) NULL,
    description VARCHAR(500) NOT NULL DEFAULT '',
    metadata_json LONGTEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_wallet_transactions_wallet FOREIGN KEY (wallet_id) REFERENCES wallets(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_wallet_transactions_request FOREIGN KEY (request_id) REFERENCES requests(id) ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_wallet_transactions_wallet_created (wallet_id, created_at),
    KEY idx_wallet_transactions_request_type (request_id, transaction_type)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pricing_rules (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    rule_code VARCHAR(64) NOT NULL UNIQUE,
    label_fr VARCHAR(160) NOT NULL,
    label_en VARCHAR(160) NOT NULL,
    min_people SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    max_people SMALLINT UNSIGNED NULL,
    amount_per_person BIGINT UNSIGNED NOT NULL DEFAULT 0,
    currency CHAR(3) NOT NULL DEFAULT 'XAF',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS verification_records (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    listing_id BIGINT UNSIGNED NULL,
    verification_type VARCHAR(48) NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'pending',
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_by_user_id BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    review_note VARCHAR(1000) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_verifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_verifications_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_verifications_reviewer FOREIGN KEY (reviewed_by_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_verifications_user_status (user_id, status),
    KEY idx_verifications_listing_status (listing_id, status)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    notification_type VARCHAR(64) NOT NULL,
    title_fr VARCHAR(200) NOT NULL,
    title_en VARCHAR(200) NOT NULL,
    body_fr TEXT NOT NULL,
    body_en TEXT NOT NULL,
    payload_json LONGTEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_notifications_user_created (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_reads (
    notification_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (notification_id, user_id),
    CONSTRAINT fk_notification_reads_notification FOREIGN KEY (notification_id) REFERENCES notifications(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_notification_reads_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    admin_user_id BIGINT UNSIGNED NOT NULL,
    action_code VARCHAR(64) NOT NULL,
    entity_type VARCHAR(64) NOT NULL DEFAULT '',
    entity_id BIGINT UNSIGNED NULL,
    summary VARCHAR(500) NOT NULL DEFAULT '',
    metadata_json LONGTEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(512) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_admin_logs_user FOREIGN KEY (admin_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_admin_logs_admin_created (admin_user_id, created_at),
    KEY idx_admin_logs_entity (entity_type, entity_id, created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    value_json LONGTEXT NOT NULL,
    value_type VARCHAR(24) NOT NULL DEFAULT 'string',
    updated_by_user_id BIGINT UNSIGNED NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_settings_user FOREIGN KEY (updated_by_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_login_attempts (
    identity_hash CHAR(64) NOT NULL PRIMARY KEY,
    failures SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL,
    locked_until DATETIME NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_password_reset_user_expiry (user_id, expires_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles (code, label_fr, label_en) VALUES
    ('user', 'Utilisateur', 'User'),
    ('owner', 'Propriétaire', 'Owner'),
    ('agent', 'Agent immobilier', 'Real estate agent'),
    ('admin', 'Administrateur', 'Administrator');

INSERT IGNORE INTO listing_categories (code, label_fr, label_en, sort_order) VALUES
    ('habiter', 'Habiter', 'Live', 1),
    ('sejourner', 'Séjourner', 'Stay', 2),
    ('travailler', 'Travailler', 'Work', 3),
    ('celebrer', 'Célébrer', 'Celebrate', 4);

INSERT IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'house', 'Maison entière', 'Entire house', 1 FROM listing_categories WHERE code = 'habiter';
INSERT IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'apartment', 'Appartement', 'Apartment', 2 FROM listing_categories WHERE code = 'habiter';
INSERT IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'studio', 'Studio', 'Studio', 3 FROM listing_categories WHERE code = 'habiter';
INSERT IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'room', 'Chambre', 'Room', 4 FROM listing_categories WHERE code = 'habiter';
INSERT IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'property-sale', 'Bien à vendre', 'Property for sale', 5 FROM listing_categories WHERE code = 'habiter';
INSERT IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'furnished-stay', 'Meublé / court séjour', 'Furnished / short stay', 1 FROM listing_categories WHERE code = 'sejourner';
INSERT IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'shop', 'Boutique', 'Shop', 1 FROM listing_categories WHERE code = 'travailler';
INSERT IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'office', 'Bureau', 'Office', 2 FROM listing_categories WHERE code = 'travailler';
INSERT IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'event-space', 'Salle événementielle', 'Event venue', 1 FROM listing_categories WHERE code = 'celebrer';

INSERT IGNORE INTO pricing_rules (rule_code, label_fr, label_en, min_people, max_people, amount_per_person, currency, sort_order) VALUES
    ('first_contact_free', 'Premier contact accepté', 'First accepted contact', 1, 1, 0, 'XAF', 1),
    ('individual_contact', 'Contacts individuels suivants', 'Following individual contacts', 2, 4, 300, 'XAF', 2),
    ('group_5_to_9', 'Groupe de 5 à 9 personnes', 'Group of 5 to 9 people', 5, 9, 250, 'XAF', 3),
    ('group_10_plus', 'Groupe de 10 personnes ou plus', 'Group of 10 or more people', 10, NULL, 200, 'XAF', 4);

INSERT IGNORE INTO settings (setting_key, value_json, value_type) VALUES
    ('default_language', '"fr"', 'string'),
    ('default_currency', '"XAF"', 'string'),
    ('request_refund_hours', '48', 'integer');

INSERT IGNORE INTO schema_migrations (version) VALUES ('001_initial');
