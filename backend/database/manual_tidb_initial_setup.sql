-- Initial schema for a fresh TiDB database.
-- Select the target database in TiDB Cloud before running this script.
-- Do not run this against a database that already contains application tables.

CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `remember_token` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
    `commission_rate_basis_points` SMALLINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
    `email` VARCHAR(255) NOT NULL,
    `token` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
    `id` VARCHAR(255) NOT NULL,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` TEXT NULL,
    `payload` LONGTEXT NOT NULL,
    `last_activity` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `sessions_user_id_index` (`user_id`),
    KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
    `key` VARCHAR(255) NOT NULL,
    `value` MEDIUMTEXT NOT NULL,
    `expiration` BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
    `key` VARCHAR(255) NOT NULL,
    `owner` VARCHAR(255) NOT NULL,
    `expiration` BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `attempts` SMALLINT UNSIGNED NOT NULL,
    `reserved_at` INT UNSIGNED NULL DEFAULT NULL,
    `available_at` INT UNSIGNED NOT NULL,
    `created_at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
    `id` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `total_jobs` INT NOT NULL,
    `pending_jobs` INT NOT NULL,
    `failed_jobs` INT NOT NULL,
    `failed_job_ids` LONGTEXT NOT NULL,
    `options` MEDIUMTEXT NULL,
    `cancelled_at` INT NULL DEFAULT NULL,
    `created_at` INT NOT NULL,
    `finished_at` INT NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uuid` VARCHAR(255) NOT NULL,
    `connection` VARCHAR(255) NOT NULL,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `exception` LONGTEXT NOT NULL,
    `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
    KEY `failed_jobs_connection_queue_failed_at_index` (`connection`, `queue`, `failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `clinic_submissions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `clinic_name` VARCHAR(180) NOT NULL,
    `contact_person` VARCHAR(160) NOT NULL,
    `email` VARCHAR(180) NOT NULL,
    `phone` VARCHAR(40) NOT NULL,
    `website` VARCHAR(255) NULL DEFAULT NULL,
    `country` VARCHAR(100) NOT NULL,
    `city` VARCHAR(100) NOT NULL,
    `postal_code` VARCHAR(20) NULL DEFAULT NULL,
    `address` VARCHAR(255) NULL DEFAULT NULL,
    `clinic_type` VARCHAR(120) NOT NULL,
    `specialties` JSON NULL,
    `services` TEXT NULL,
    `number_of_doctors` VARCHAR(50) NULL DEFAULT NULL,
    `number_of_locations` VARCHAR(50) NULL DEFAULT NULL,
    `year_established` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `description` TEXT NULL,
    `goals` JSON NULL,
    `preferred_contact_method` VARCHAR(30) NOT NULL,
    `preferred_language` VARCHAR(2) NOT NULL DEFAULT 'en',
    `consent` TINYINT(1) NOT NULL DEFAULT 0,
    `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `clinic_submissions_country_city_index` (`country`, `city`),
    KEY `clinic_submissions_created_at_index` (`created_at`),
    KEY `clinic_submissions_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `contact_inquiries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(160) NOT NULL,
    `email` VARCHAR(180) NULL DEFAULT NULL,
    `phone` VARCHAR(40) NULL DEFAULT NULL,
    `subject` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `consent` TINYINT(1) NOT NULL DEFAULT 0,
    `visit_reason` VARCHAR(300) NULL DEFAULT NULL,
    `calendar_event_id` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `contact_inquiries_created_at_index` (`created_at`),
    UNIQUE KEY `contact_inquiries_calendar_event_id_unique` (`calendar_event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `guard_name` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `permissions_name_guard_name_unique` (`name`, `guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `guard_name` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `roles_name_guard_name_unique` (`name`, `guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_permissions` (
    `permission_id` BIGINT UNSIGNED NOT NULL,
    `model_type` VARCHAR(255) NOT NULL,
    `model_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`permission_id`, `model_id`, `model_type`),
    KEY `model_has_permissions_model_id_model_type_index` (`model_id`, `model_type`),
    CONSTRAINT `model_has_permissions_permission_id_foreign`
        FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_roles` (
    `role_id` BIGINT UNSIGNED NOT NULL,
    `model_type` VARCHAR(255) NOT NULL,
    `model_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `model_id`, `model_type`),
    KEY `model_has_roles_model_id_model_type_index` (`model_id`, `model_type`),
    CONSTRAINT `model_has_roles_role_id_foreign`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_has_permissions` (
    `permission_id` BIGINT UNSIGNED NOT NULL,
    `role_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`permission_id`, `role_id`),
    CONSTRAINT `role_has_permissions_permission_id_foreign`
        FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `role_has_permissions_role_id_foreign`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `outbound_leads` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `owner_id` BIGINT UNSIGNED NOT NULL,
    `contact_name` VARCHAR(160) NOT NULL,
    `organization` VARCHAR(180) NOT NULL,
    `phone` VARCHAR(40) NOT NULL,
    `email` VARCHAR(180) NULL DEFAULT NULL,
    `country` VARCHAR(100) NULL DEFAULT NULL,
    `city` VARCHAR(100) NULL DEFAULT NULL,
    `call_notes` TEXT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'new',
    `source` VARCHAR(80) NULL DEFAULT NULL,
    `duplicate_of_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `follow_up_at` TIMESTAMP NULL DEFAULT NULL,
    `qualified_at` TIMESTAMP NULL DEFAULT NULL,
    `last_activity_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `outbound_leads_owner_id_status_index` (`owner_id`, `status`),
    KEY `outbound_leads_created_at_index` (`created_at`),
    KEY `outbound_leads_follow_up_at_index` (`follow_up_at`),
    KEY `outbound_leads_last_activity_at_index` (`last_activity_at`),
    CONSTRAINT `outbound_leads_owner_id_foreign`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `outbound_leads_duplicate_of_id_foreign`
        FOREIGN KEY (`duplicate_of_id`) REFERENCES `outbound_leads` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `outbound_lead_identifiers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_id` BIGINT UNSIGNED NOT NULL,
    `type` VARCHAR(10) NOT NULL,
    `value_hash` CHAR(64) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `outbound_lead_identifiers_value_hash_unique` (`value_hash`),
    KEY `outbound_lead_identifiers_lead_id_type_index` (`lead_id`, `type`),
    CONSTRAINT `outbound_lead_identifiers_lead_id_foreign`
        FOREIGN KEY (`lead_id`) REFERENCES `outbound_leads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `outbound_lead_activities` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `follow_up_owner_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `completed_by_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `type` VARCHAR(20) NOT NULL,
    `outcome` VARCHAR(30) NULL DEFAULT NULL,
    `notes` TEXT NULL,
    `duration_seconds` INT UNSIGNED NULL DEFAULT NULL,
    `occurred_at` TIMESTAMP NOT NULL,
    `follow_up_due_at` TIMESTAMP NULL DEFAULT NULL,
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    `cancelled_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `outbound_lead_activities_occurred_at_index` (`occurred_at`),
    KEY `outbound_lead_activities_follow_up_due_at_index` (`follow_up_due_at`),
    KEY `outbound_lead_activities_lead_id_occurred_at_index` (`lead_id`, `occurred_at`),
    KEY `outbound_lead_activities_user_id_type_occurred_at_index` (`user_id`, `type`, `occurred_at`),
    CONSTRAINT `outbound_lead_activities_lead_id_foreign`
        FOREIGN KEY (`lead_id`) REFERENCES `outbound_leads` (`id`) ON DELETE CASCADE,
    CONSTRAINT `outbound_lead_activities_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `outbound_lead_activities_follow_up_owner_id_foreign`
        FOREIGN KEY (`follow_up_owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `outbound_lead_activities_completed_by_id_foreign`
        FOREIGN KEY (`completed_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `outbound_lead_assignments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_id` BIGINT UNSIGNED NOT NULL,
    `assigned_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `from_owner_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `to_owner_id` BIGINT UNSIGNED NOT NULL,
    `reason` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `outbound_lead_assignments_to_owner_id_created_at_index` (`to_owner_id`, `created_at`),
    CONSTRAINT `outbound_lead_assignments_lead_id_foreign`
        FOREIGN KEY (`lead_id`) REFERENCES `outbound_leads` (`id`) ON DELETE CASCADE,
    CONSTRAINT `outbound_lead_assignments_assigned_by_foreign`
        FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `outbound_lead_assignments_from_owner_id_foreign`
        FOREIGN KEY (`from_owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `outbound_lead_assignments_to_owner_id_foreign`
        FOREIGN KEY (`to_owner_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `outbound_sales` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_id` BIGINT UNSIGNED NOT NULL,
    `seller_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(180) NOT NULL,
    `contract_value_cents` BIGINT UNSIGNED NOT NULL,
    `direct_cost_cents` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `status` VARCHAR(20) NOT NULL DEFAULT 'open',
    `commission_rate_basis_points` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `closed_at` TIMESTAMP NULL DEFAULT NULL,
    `cancelled_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `outbound_sales_seller_id_status_closed_at_index` (`seller_id`, `status`, `closed_at`),
    KEY `outbound_sales_lead_id_status_index` (`lead_id`, `status`),
    CONSTRAINT `outbound_sales_lead_id_foreign`
        FOREIGN KEY (`lead_id`) REFERENCES `outbound_leads` (`id`) ON DELETE CASCADE,
    CONSTRAINT `outbound_sales_seller_id_foreign`
        FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `outbound_sale_transactions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sale_id` BIGINT UNSIGNED NOT NULL,
    `entered_by` BIGINT UNSIGNED NOT NULL,
    `type` VARCHAR(10) NOT NULL,
    `amount_cents` BIGINT UNSIGNED NOT NULL,
    `transaction_date` DATE NOT NULL,
    `reference` VARCHAR(120) NULL DEFAULT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `outbound_sale_transactions_sale_id_transaction_date_index` (`sale_id`, `transaction_date`),
    CONSTRAINT `outbound_sale_transactions_sale_id_foreign`
        FOREIGN KEY (`sale_id`) REFERENCES `outbound_sales` (`id`) ON DELETE CASCADE,
    CONSTRAINT `outbound_sale_transactions_entered_by_foreign`
        FOREIGN KEY (`entered_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seller_monthly_targets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `seller_id` BIGINT UNSIGNED NOT NULL,
    `month` DATE NOT NULL,
    `calls_target` INT UNSIGNED NOT NULL DEFAULT 0,
    `connections_target` INT UNSIGNED NOT NULL DEFAULT 0,
    `qualified_target` INT UNSIGNED NOT NULL DEFAULT 0,
    `sales_target` INT UNSIGNED NOT NULL DEFAULT 0,
    `net_revenue_target_cents` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `follow_up_target_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `weight_sales` TINYINT UNSIGNED NOT NULL DEFAULT 40,
    `weight_revenue` TINYINT UNSIGNED NOT NULL DEFAULT 40,
    `weight_qualified` TINYINT UNSIGNED NOT NULL DEFAULT 15,
    `weight_follow_up` TINYINT UNSIGNED NOT NULL DEFAULT 5,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `seller_monthly_targets_seller_id_month_unique` (`seller_id`, `month`),
    CONSTRAINT `seller_monthly_targets_seller_id_foreign`
        FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(255) NOT NULL,
    `batch` INT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`) VALUES
    ('admin.access', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('clinic-submissions.view', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('clinic-submissions.create', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('clinic-submissions.update', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('clinic-submissions.delete', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('contact-inquiries.view', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('contact-inquiries.create', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('contact-inquiries.update', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('contact-inquiries.delete', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('admin-users.manage', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-leads.view', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-leads.create', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-leads.update', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-leads.assign', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-leads.delete', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-activities.view', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-activities.create', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-sales.view', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-sales.create', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-sales.update', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('outbound-sales.transactions', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('sales-reports.view', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('sales-targets.manage', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO `roles` (`name`, `guard_name`, `created_at`, `updated_at`) VALUES
    ('super-admin', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('admin', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('cold-caller', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('sales-manager', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT `permissions`.`id`, `roles`.`id`
FROM `permissions`
CROSS JOIN `roles`
WHERE `roles`.`name` = 'super-admin'
   OR (
        `roles`.`name` = 'admin'
        AND `permissions`.`name` IN (
            'admin.access',
            'clinic-submissions.view',
            'clinic-submissions.create',
            'clinic-submissions.update',
            'contact-inquiries.view',
            'contact-inquiries.create',
            'contact-inquiries.update'
        )
   )
   OR (
        `roles`.`name` = 'cold-caller'
        AND `permissions`.`name` IN (
            'outbound-leads.view',
            'outbound-leads.create',
            'outbound-leads.update',
            'outbound-activities.view',
            'outbound-activities.create',
            'outbound-sales.view',
            'outbound-sales.create',
            'outbound-sales.update',
            'sales-reports.view'
        )
   )
   OR (
        `roles`.`name` = 'sales-manager'
        AND (
            (`permissions`.`name` LIKE 'outbound-%' AND `permissions`.`name` <> 'outbound-leads.delete')
            OR `permissions`.`name` LIKE 'sales-%'
        )
   );

INSERT INTO `migrations` (`migration`, `batch`) VALUES
    ('0001_01_01_000000_create_users_table', 1),
    ('0001_01_01_000001_create_cache_table', 1),
    ('0001_01_01_000002_create_jobs_table', 1),
    ('2026_11_19_000001_create_clinic_submissions_table', 1),
    ('2026_11_19_000002_create_contact_inquiries_table', 1),
    ('2026_11_19_000003_add_chatbot_fields_to_contact_inquiries_table', 1),
    ('2026_11_19_000004_add_calendar_event_id_to_contact_inquiries_table', 1),
    ('2026_11_20_000001_add_postal_code_and_preferred_language_to_clinic_submissions', 1),
    ('2026_11_20_165403_create_permission_tables', 1),
    ('2026_11_21_000001_add_admin_account_status_to_users_table', 1),
    ('2026_11_25_000001_add_status_to_clinic_submissions_table', 1),
    ('2026_12_04_000001_create_outbound_leads_table', 1),
    ('2026_12_06_000001_expand_outbound_sales_crm', 1);
