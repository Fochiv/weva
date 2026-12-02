PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS schema_migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    version TEXT NOT NULL UNIQUE,
    applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    label_fr TEXT NOT NULL,
    label_en TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    role_id INTEGER NOT NULL,
    email TEXT UNIQUE,
    phone_e164 TEXT UNIQUE,
    password_hash TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'active',
    email_verified_at TEXT,
    phone_verified_at TEXT,
    last_login_at TEXT,
    auth_version INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON UPDATE CASCADE ON DELETE RESTRICT
);
CREATE INDEX IF NOT EXISTS idx_users_role_status ON users(role_id, status);

CREATE TABLE IF NOT EXISTS user_profiles (
    user_id INTEGER PRIMARY KEY,
    first_name TEXT NOT NULL DEFAULT '',
    last_name TEXT NOT NULL DEFAULT '',
    display_name TEXT NOT NULL DEFAULT '',
    biography TEXT NOT NULL DEFAULT '',
    profile_image_path TEXT,
    preferred_language TEXT NOT NULL DEFAULT 'fr',
    whatsapp_number TEXT,
    whatsapp_consent_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS listing_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    label_fr TEXT NOT NULL,
    label_en TEXT NOT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS listing_types (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    code TEXT NOT NULL,
    label_fr TEXT NOT NULL,
    label_en TEXT NOT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (category_id, code),
    FOREIGN KEY (category_id) REFERENCES listing_categories(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS locations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    parent_location_id INTEGER,
    country_code TEXT NOT NULL DEFAULT 'CM',
    country_name TEXT NOT NULL DEFAULT 'Cameroun',
    city TEXT NOT NULL DEFAULT '',
    district TEXT NOT NULL DEFAULT '',
    address_hint TEXT NOT NULL DEFAULT '',
    latitude REAL,
    longitude REAL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_location_id) REFERENCES locations(id) ON UPDATE CASCADE ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_locations_city_district ON locations(city, district);

CREATE TABLE IF NOT EXISTS listings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_user_id INTEGER NOT NULL,
    agent_user_id INTEGER,
    category_id INTEGER NOT NULL,
    listing_type_id INTEGER,
    location_id INTEGER,
    title TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    price_amount INTEGER NOT NULL DEFAULT 0,
    currency TEXT NOT NULL DEFAULT 'XAF',
    price_period TEXT NOT NULL DEFAULT 'month',
    advance_months INTEGER NOT NULL DEFAULT 0,
    deposit_amount INTEGER NOT NULL DEFAULT 0,
    agency_fee_amount INTEGER NOT NULL DEFAULT 0,
    visit_fee_amount INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'draft',
    verification_status TEXT NOT NULL DEFAULT 'unverified',
    availability_status TEXT NOT NULL DEFAULT 'available',
    available_from TEXT,
    bedrooms INTEGER,
    bathrooms INTEGER,
    area_square_meters REAL,
    furnished INTEGER NOT NULL DEFAULT 0,
    view_count INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    published_at TEXT,
    deleted_at TEXT,
    FOREIGN KEY (owner_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (agent_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES listing_categories(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (listing_type_id) REFERENCES listing_types(id) ON UPDATE CASCADE ON DELETE SET NULL,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON UPDATE CASCADE ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_listings_status_category_created ON listings(status, category_id, created_at);
CREATE INDEX IF NOT EXISTS idx_listings_owner_status ON listings(owner_user_id, status);
CREATE INDEX IF NOT EXISTS idx_listings_agent_status ON listings(agent_user_id, status);
CREATE INDEX IF NOT EXISTS idx_listings_price ON listings(price_amount);
CREATE INDEX IF NOT EXISTS idx_listings_verification_status ON listings(verification_status, status);

CREATE TABLE IF NOT EXISTS listing_images (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    listing_id INTEGER NOT NULL,
    file_path TEXT NOT NULL,
    alt_text_fr TEXT NOT NULL DEFAULT '',
    alt_text_en TEXT NOT NULL DEFAULT '',
    mime_type TEXT NOT NULL DEFAULT 'image/jpeg',
    file_size_bytes INTEGER NOT NULL DEFAULT 0,
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_cover INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_listing_images_listing_sort ON listing_images(listing_id, sort_order);

CREATE TABLE IF NOT EXISTS listing_videos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    listing_id INTEGER NOT NULL,
    file_path TEXT NOT NULL,
    title TEXT NOT NULL DEFAULT '',
    mime_type TEXT NOT NULL DEFAULT 'video/mp4',
    file_size_bytes INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_listing_videos_listing ON listing_videos(listing_id);

CREATE TABLE IF NOT EXISTS listing_documents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    listing_id INTEGER NOT NULL,
    document_type TEXT NOT NULL DEFAULT 'supporting',
    file_path TEXT NOT NULL,
    original_name TEXT NOT NULL DEFAULT '',
    mime_type TEXT NOT NULL DEFAULT 'application/octet-stream',
    file_size_bytes INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'pending',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_listing_documents_listing_status ON listing_documents(listing_id, status);

CREATE TABLE IF NOT EXISTS listing_amenities (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    listing_id INTEGER NOT NULL,
    amenity_code TEXT NOT NULL,
    label_fr TEXT NOT NULL,
    label_en TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (listing_id, amenity_code),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS favorites (
    user_id INTEGER NOT NULL,
    listing_id INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, listing_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_favorites_listing ON favorites(listing_id);

CREATE TABLE IF NOT EXISTS comparisons (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    title TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_comparisons_user_updated ON comparisons(user_id, updated_at);

CREATE TABLE IF NOT EXISTS comparison_items (
    comparison_id INTEGER NOT NULL,
    listing_id INTEGER NOT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (comparison_id, listing_id),
    FOREIGN KEY (comparison_id) REFERENCES comparisons(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    listing_id INTEGER NOT NULL,
    requester_user_id INTEGER NOT NULL,
    intent TEXT NOT NULL DEFAULT 'information',
    preferred_visit_period TEXT,
    preferred_visit_note TEXT,
    status TEXT NOT NULL DEFAULT 'pending',
    accepted_at TEXT,
    phone_shared_at TEXT,
    expires_at TEXT,
    cancelled_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (requester_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT
);
CREATE INDEX IF NOT EXISTS idx_requests_listing_status ON requests(listing_id, status, created_at);
CREATE INDEX IF NOT EXISTS idx_requests_requester_status ON requests(requester_user_id, status, created_at);

CREATE TABLE IF NOT EXISTS request_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    request_id INTEGER NOT NULL,
    changed_by_user_id INTEGER,
    previous_status TEXT,
    new_status TEXT NOT NULL,
    note TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (changed_by_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_request_history_request_created ON request_status_history(request_id, created_at);

CREATE TABLE IF NOT EXISTS wallets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE,
    currency TEXT NOT NULL DEFAULT 'XAF',
    balance_amount INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'active',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS wallet_transactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    wallet_id INTEGER NOT NULL,
    request_id INTEGER,
    transaction_type TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'completed',
    amount INTEGER NOT NULL,
    balance_after INTEGER,
    currency TEXT NOT NULL DEFAULT 'XAF',
    idempotency_key TEXT UNIQUE,
    provider_code TEXT,
    description TEXT NOT NULL DEFAULT '',
    metadata_json TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wallet_id) REFERENCES wallets(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON UPDATE CASCADE ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_wallet_transactions_wallet_created ON wallet_transactions(wallet_id, created_at);
CREATE INDEX IF NOT EXISTS idx_wallet_transactions_request_type ON wallet_transactions(request_id, transaction_type);

CREATE TABLE IF NOT EXISTS pricing_rules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    rule_code TEXT NOT NULL UNIQUE,
    label_fr TEXT NOT NULL,
    label_en TEXT NOT NULL,
    min_people INTEGER NOT NULL DEFAULT 1,
    max_people INTEGER,
    amount_per_person INTEGER NOT NULL DEFAULT 0,
    currency TEXT NOT NULL DEFAULT 'XAF',
    is_active INTEGER NOT NULL DEFAULT 1,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS verification_records (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    listing_id INTEGER,
    verification_type TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending',
    submitted_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_by_user_id INTEGER,
    reviewed_at TEXT,
    review_note TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_verifications_user_status ON verification_records(user_id, status);
CREATE INDEX IF NOT EXISTS idx_verifications_listing_status ON verification_records(listing_id, status);

CREATE TABLE IF NOT EXISTS notifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    notification_type TEXT NOT NULL,
    title_fr TEXT NOT NULL,
    title_en TEXT NOT NULL,
    body_fr TEXT NOT NULL DEFAULT '',
    body_en TEXT NOT NULL DEFAULT '',
    payload_json TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_notifications_user_created ON notifications(user_id, created_at);

CREATE TABLE IF NOT EXISTS notification_reads (
    notification_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    read_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (notification_id, user_id),
    FOREIGN KEY (notification_id) REFERENCES notifications(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS admin_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    admin_user_id INTEGER NOT NULL,
    action_code TEXT NOT NULL,
    entity_type TEXT NOT NULL DEFAULT '',
    entity_id INTEGER,
    summary TEXT NOT NULL DEFAULT '',
    metadata_json TEXT,
    ip_address TEXT,
    user_agent TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT
);
CREATE INDEX IF NOT EXISTS idx_admin_logs_admin_created ON admin_logs(admin_user_id, created_at);
CREATE INDEX IF NOT EXISTS idx_admin_logs_entity ON admin_logs(entity_type, entity_id, created_at);

CREATE TABLE IF NOT EXISTS settings (
    setting_key TEXT PRIMARY KEY,
    value_json TEXT NOT NULL,
    value_type TEXT NOT NULL DEFAULT 'string',
    updated_by_user_id INTEGER,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS auth_login_attempts (
    identity_hash TEXT NOT NULL PRIMARY KEY,
    failures INTEGER NOT NULL DEFAULT 0,
    window_started_at TEXT NOT NULL,
    locked_until TEXT,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_password_reset_user_expiry ON password_reset_tokens(user_id, expires_at);

INSERT OR IGNORE INTO roles (code, label_fr, label_en) VALUES
    ('user', 'Utilisateur', 'User'),
    ('owner', 'Propriétaire', 'Owner'),
    ('agent', 'Agent immobilier', 'Real estate agent'),
    ('admin', 'Administrateur', 'Administrator');

INSERT OR IGNORE INTO listing_categories (code, label_fr, label_en, sort_order) VALUES
    ('habiter', 'Habiter', 'Live', 1),
    ('sejourner', 'Séjourner', 'Stay', 2),
    ('travailler', 'Travailler', 'Work', 3),
    ('celebrer', 'Célébrer', 'Celebrate', 4);

INSERT OR IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'house', 'Maison entière', 'Entire house', 1 FROM listing_categories WHERE code = 'habiter';
INSERT OR IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'apartment', 'Appartement', 'Apartment', 2 FROM listing_categories WHERE code = 'habiter';
INSERT OR IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'studio', 'Studio', 'Studio', 3 FROM listing_categories WHERE code = 'habiter';
INSERT OR IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'room', 'Chambre', 'Room', 4 FROM listing_categories WHERE code = 'habiter';
INSERT OR IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'property-sale', 'Bien à vendre', 'Property for sale', 5 FROM listing_categories WHERE code = 'habiter';
INSERT OR IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'furnished-stay', 'Meublé / court séjour', 'Furnished / short stay', 1 FROM listing_categories WHERE code = 'sejourner';
INSERT OR IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'shop', 'Boutique', 'Shop', 1 FROM listing_categories WHERE code = 'travailler';
INSERT OR IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'office', 'Bureau', 'Office', 2 FROM listing_categories WHERE code = 'travailler';
INSERT OR IGNORE INTO listing_types (category_id, code, label_fr, label_en, sort_order)
SELECT id, 'event-space', 'Salle événementielle', 'Event venue', 1 FROM listing_categories WHERE code = 'celebrer';

INSERT OR IGNORE INTO pricing_rules (rule_code, label_fr, label_en, min_people, max_people, amount_per_person, currency, sort_order) VALUES
    ('first_contact_free', 'Premier contact accepté', 'First accepted contact', 1, 1, 0, 'XAF', 1),
    ('individual_contact', 'Contacts individuels suivants', 'Following individual contacts', 2, 4, 300, 'XAF', 2),
    ('group_5_to_9', 'Groupe de 5 à 9 personnes', 'Group of 5 to 9 people', 5, 9, 250, 'XAF', 3),
    ('group_10_plus', 'Groupe de 10 personnes ou plus', 'Group of 10 or more people', 10, NULL, 200, 'XAF', 4);

INSERT OR IGNORE INTO settings (setting_key, value_json, value_type) VALUES
    ('default_language', '"fr"', 'string'),
    ('default_currency', '"XAF"', 'string'),
    ('request_refund_hours', '48', 'integer');

INSERT OR IGNORE INTO schema_migrations (version) VALUES ('001_initial');
