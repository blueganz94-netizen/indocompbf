CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS players (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    legacy_id VARCHAR(20) NULL,

    name VARCHAR(100) NOT NULL,

    tier ENUM(
        'HT1',
        'LT1',
        'HT2',
        'LT2',
        'HT3',
        'LT3',
        'HT4',
        'LT4',
        'HT5',
        'LT5'
    ) NOT NULL,

    country VARCHAR(100) NOT NULL DEFAULT 'Indonesia',

    image VARCHAR(255) NULL,

    fruit ENUM(
        'Kitsune',
        'Portal',
        'Dough',
        'Control',
        'Sound',
        'Gas',
        'Ghost',
        'Diamond',
        'Flame'
    ) NULL,

    discord VARCHAR(255) NULL,
    youtube VARCHAR(255) NULL,
    tiktok VARCHAR(255) NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_players_legacy_id (legacy_id),

    KEY idx_players_name (name),
    KEY idx_players_tier (tier),
    KEY idx_players_fruit (fruit)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    admin_id INT UNSIGNED NOT NULL,

    action VARCHAR(50) NOT NULL,

    target_type VARCHAR(50) NOT NULL DEFAULT 'player',

    target_id INT UNSIGNED NULL,

    old_data JSON NULL,

    new_data JSON NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    KEY idx_audit_admin (admin_id),
    KEY idx_audit_target (target_type, target_id),

    CONSTRAINT fk_audit_admin
        FOREIGN KEY (admin_id)
        REFERENCES admins(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;