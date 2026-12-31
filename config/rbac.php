<?php

return [
    'guard' => 'web',
    'super_admin_role' => 'Super Admin',
    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'name' => env('ADMIN_NAME', 'Administrator'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'permissions' => [
        'admin.access',

        'users.view',
        'users.create',
        'users.update',
        'users.delete',
        'users.assign_roles',
        'users.manage_permissions',

        'roles.view',
        'roles.create',
        'roles.update',
        'roles.delete',

        'permissions.view',
        'permissions.manage',

        'patients.view',
        'patients.view_all',
        'patients.view_assigned',
        'patients.create',
        'patients.update',
        'patients.delete',
        'patients.export',

        'disease_types.view',
        'disease_types.create',
        'disease_types.update',
        'disease_types.delete',

        'doctors.view',
        'doctors.create',
        'doctors.update',
        'doctors.delete',

        'treatment_cases.view',
        'treatment_cases.create',
        'treatment_cases.update',
        'treatment_cases.delete',
        'treatment_cases.publish',
        'treatment_cases.approve_publication',
        'treatment_cases.manage_consent',
        'treatment_cases.generate_pdf',

        'sections.view',
        'sections.create',
        'sections.update',
        'sections.delete',

        'media.manage',
        'website_content.publish',

        'donations.view',
        'donations.create',
        'donations.update',
        'donations.delete',
        'donations.manage',

        'finance.reports.view',
        'audit_logs.view',

        'settings.view',
        'settings.update',

        'refer_name_applications.view',
        'refer_name_applications.review',
        'refer_name_applications.approve',
        'refer_name_applications.reject',
        'refer_name_applications.request_changes',
        'refer_name_applications.enable_reapplication',
        'refer_name_invitations.manage',
        'refer_names.view',
        'refer_names.create',
        'refer_names.update',
        'refer_names.suspend',
        'refer_names.reactivate',
        'refer_names.revoke',
        'patient_assignments.manage',
        'referrals.manage',
        'referral_reports.view',
        'referral_reports.export',
        'dynamic_fields.manage',
        'dynamic_field_categories.manage',
        'dynamic_field_groups.manage',
        'dynamic_field_history.view',
    ],

];
