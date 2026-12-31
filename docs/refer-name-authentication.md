# Refer Name authentication

Refer Name applications and account activation are handled by the Laravel Filament admin panel. The React frontend does not submit Refer Name signup requests, and there are no Refer Name signup, invitation-acceptance, or activation API routes.

## Applicant flow

1. Applicants open `/admin/register` and submit their name, email, and phone.
2. The submission is stored as a pending Refer Name application. No `users` row or login session is created.
3. An administrator reviews the application in **Admin → Refer Name Management → Refer Name Applications**.
4. Approval emails an activation link to `/admin/register?activation_token=...`.
5. The applicant follows the link, chooses a password, and activates their account.
6. The active Refer Name account signs in through the existing Filament `/admin/login` page.

An invitation is created from the application list's **Invite Refer Name** action. Its email link returns to the same Filament registration page with an invitation token. Invitation expiry can be set between 1 and 30 days, defaulting to 7.

## Permissions and mail

The Super Admin receives the feature permissions through the existing RBAC permission sync. Assign `refer_name_applications.view`, `refer_name_applications.approve`, `refer_name_applications.reject`, `refer_name_applications.request_changes`, and `refer_name_invitations.manage` to the appropriate administrator role.

Run the normal RBAC seeder/sync after deployment and configure Laravel mail delivery so invitation and activation links can be sent.

