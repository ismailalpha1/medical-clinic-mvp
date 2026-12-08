-- SQL equivalent of AdminRoleSeeder.php for TiDB.
-- Run after the schema has been created.
-- Safe to run again; existing role/permission rows and grants are retained.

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
    ('sales-targets.manage', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `roles` (`name`, `guard_name`, `created_at`, `updated_at`) VALUES
    ('super-admin', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('admin', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('cold-caller', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('sales-manager', 'web', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT `permissions`.`id`, `roles`.`id`
FROM `permissions`
CROSS JOIN `roles`
WHERE `roles`.`guard_name` = 'web'
  AND `permissions`.`guard_name` = 'web'
  AND (
        `roles`.`name` = 'super-admin'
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
        )
  )
ON DUPLICATE KEY UPDATE `role_id` = VALUES(`role_id`);
