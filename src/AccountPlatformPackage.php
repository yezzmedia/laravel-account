<?php

declare(strict_types=1);

namespace YezzMedia\Account;

use YezzMedia\Account\Doctor\AccountConfigPublishedCheck;
use YezzMedia\Account\Doctor\AccountSchemaReadyCheck;
use YezzMedia\Account\Doctor\AccountViewsPublishedCheck;
use YezzMedia\Account\Install\EnsureAccountSchemaReadyInstallStep;
use YezzMedia\Account\Install\PublishAccountConfigInstallStep;
use YezzMedia\Account\Install\PublishAccountViewsInstallStep;
use YezzMedia\Foundation\Contracts\DefinesAuditEvents;
use YezzMedia\Foundation\Contracts\DefinesInstallSteps;
use YezzMedia\Foundation\Contracts\DefinesPermissions;
use YezzMedia\Foundation\Contracts\DefinesRateLimiters;
use YezzMedia\Foundation\Contracts\PlatformPackage;
use YezzMedia\Foundation\Contracts\ProvidesDoctorChecks;
use YezzMedia\Foundation\Contracts\ProvidesOpsModules;
use YezzMedia\Foundation\Contracts\RegistersFeatures;
use YezzMedia\Foundation\Data\AuditEventDefinition;
use YezzMedia\Foundation\Data\FeatureDefinition;
use YezzMedia\Foundation\Data\OpsModuleDefinition;
use YezzMedia\Foundation\Data\PackageMetadata;
use YezzMedia\Foundation\Data\PermissionDefinition;
use YezzMedia\Foundation\Data\RateLimitDefinition;
use YezzMedia\Foundation\Doctor\DoctorCheck;
use YezzMedia\Foundation\Install\InstallStep;

final class AccountPlatformPackage implements DefinesAuditEvents, DefinesInstallSteps, DefinesPermissions, DefinesRateLimiters, PlatformPackage, ProvidesDoctorChecks, ProvidesOpsModules, RegistersFeatures
{
    public function metadata(): PackageMetadata
    {
        return new PackageMetadata(
            name: 'yezzmedia/laravel-account',
            vendor: 'yezzmedia',
            description: 'Modern account dashboard for the Yezz Media Laravel website platform.',
            packageClass: self::class,
        );
    }

    public function permissionDefinitions(): array
    {
        return [
            new PermissionDefinition(
                name: 'account.manage',
                package: 'yezzmedia/laravel-account',
                label: 'Manage account runtime',
                description: 'Allows operator-facing oversight and management access to the account runtime.',
            ),
            new PermissionDefinition(
                name: 'account.privacy.manage',
                package: 'yezzmedia/laravel-account',
                label: 'Manage account privacy flows',
                description: 'Allows managing privacy exports, deletion flows, and related support actions.',
            ),
        ];
    }

    public function featureDefinitions(): array
    {
        return [
            new FeatureDefinition('account.overview', 'yezzmedia/laravel-account', 'Overview page', 'Provides the account management home screen with summary and quick actions.'),
            new FeatureDefinition('account.profile', 'yezzmedia/laravel-account', 'Profile page', 'Provides the profile and account preferences surface.'),
            new FeatureDefinition('account.security', 'yezzmedia/laravel-account', 'Security page', 'Provides password, two-factor, and recovery-code hardening flows.'),
            new FeatureDefinition('account.devices', 'yezzmedia/laravel-account', 'Devices page', 'Provides current and active session visibility and management.'),
            new FeatureDefinition('account.activity', 'yezzmedia/laravel-account', 'Activity page', 'Provides recent account and security activity visibility.'),
            new FeatureDefinition('account.privacy', 'yezzmedia/laravel-account', 'Privacy page', 'Provides personal data export and account deletion workflows.'),
            new FeatureDefinition('account.notifications', 'yezzmedia/laravel-account', 'Notifications page', 'Provides notification preference management.'),
            new FeatureDefinition('account.connected_accounts', 'yezzmedia/laravel-account', 'Connected Accounts page', 'Provides social and OAuth account linking.'),
            new FeatureDefinition('account.api_tokens', 'yezzmedia/laravel-account', 'API Tokens page', 'Provides personal access token management.'),
            new FeatureDefinition('account.appearance', 'yezzmedia/laravel-account', 'Appearance page', 'Provides theme, density, accent color, and font size settings.'),
            new FeatureDefinition('account.support', 'yezzmedia/laravel-account', 'Support page', 'Provides diagnostic info, shortcuts, and quick links.'),
        ];
    }

    public function auditEventDefinitions(): array
    {
        return [
            new AuditEventDefinition('account.profile.updated', 'yezzmedia/laravel-account', 'updated', 'account_profile', 'A user updated their profile details.', 'info', ['user_id', 'changed_fields', 'source']),
            new AuditEventDefinition('account.email.changed', 'yezzmedia/laravel-account', 'changed', 'account_email', 'A user changed their primary email address.', 'warning', ['user_id', 'old_email', 'new_email', 'source']),
            new AuditEventDefinition('account.email.verified', 'yezzmedia/laravel-account', 'verified', 'account_email', 'A user verified their email address.', 'info', ['user_id', 'source']),
            new AuditEventDefinition('account.password.changed', 'yezzmedia/laravel-account', 'changed', 'account_password', 'A user changed their account password.', 'warning', ['user_id', 'source']),
            new AuditEventDefinition('account.two_factor.enabled', 'yezzmedia/laravel-account', 'enabled', 'account_two_factor', 'A user enabled two-factor authentication.', 'warning', ['user_id', 'source']),
            new AuditEventDefinition('account.two_factor.disabled', 'yezzmedia/laravel-account', 'disabled', 'account_two_factor', 'A user disabled two-factor authentication.', 'warning', ['user_id', 'source']),
            new AuditEventDefinition('account.recovery_codes.regenerated', 'yezzmedia/laravel-account', 'regenerated', 'account_recovery_codes', 'A user regenerated their recovery codes.', 'warning', ['user_id', 'source']),
            new AuditEventDefinition('account.recovery_codes.downloaded', 'yezzmedia/laravel-account', 'downloaded', 'account_recovery_codes', 'A user downloaded their recovery codes.', 'info', ['user_id', 'format', 'source']),
            new AuditEventDefinition('account.session.revoked', 'yezzmedia/laravel-account', 'revoked', 'account_session', 'A user revoked a specific device session.', 'warning', ['user_id', 'session_id', 'source']),
            new AuditEventDefinition('account.devices.revoked_all', 'yezzmedia/laravel-account', 'revoked', 'account_devices', 'A user revoked all other active sessions.', 'warning', ['user_id', 'revoked_count', 'source']),
            new AuditEventDefinition('account.notification.preferences.updated', 'yezzmedia/laravel-account', 'updated', 'account_notifications', 'A user updated their notification preferences.', 'info', ['user_id', 'changed_channels', 'source']),
            new AuditEventDefinition('account.connected_account.linked', 'yezzmedia/laravel-account', 'linked', 'account_connected_accounts', 'A user linked a connected account.', 'info', ['user_id', 'provider', 'source']),
            new AuditEventDefinition('account.connected_account.unlinked', 'yezzmedia/laravel-account', 'unlinked', 'account_connected_accounts', 'A user unlinked a connected account.', 'info', ['user_id', 'provider', 'source']),
            new AuditEventDefinition('account.api_token.created', 'yezzmedia/laravel-account', 'created', 'account_api_tokens', 'A user created a personal access token.', 'info', ['user_id', 'token_name', 'source']),
            new AuditEventDefinition('account.api_token.revoked', 'yezzmedia/laravel-account', 'revoked', 'account_api_tokens', 'A user revoked a personal access token.', 'warning', ['user_id', 'token_name', 'source']),
            new AuditEventDefinition('account.appearance.updated', 'yezzmedia/laravel-account', 'updated', 'account_appearance', 'A user updated their appearance preferences.', 'info', ['user_id', 'changed_fields', 'source']),
            new AuditEventDefinition('account.data_export.requested', 'yezzmedia/laravel-account', 'requested', 'account_data_export', 'A user requested a personal data export.', 'info', ['user_id', 'source']),
            new AuditEventDefinition('account.account.deletion.requested', 'yezzmedia/laravel-account', 'requested', 'account_deletion', 'A user requested account deletion.', 'critical', ['user_id', 'source']),
            new AuditEventDefinition('account.account.deleted', 'yezzmedia/laravel-account', 'deleted', 'account_deletion', 'A user account was deleted through the account lifecycle.', 'critical', ['user_id', 'source']),
        ];
    }

    public function rateLimitDefinitions(): array
    {
        return [
            new RateLimitDefinition('account.profile.update', 'yezzmedia/laravel-account', 'Rate limit for profile updates.', 10, 60, 'user', 'user_id'),
            new RateLimitDefinition('account.email.update', 'yezzmedia/laravel-account', 'Rate limit for email changes.', 5, 300, 'user', 'user_id'),
            new RateLimitDefinition('account.password.update', 'yezzmedia/laravel-account', 'Rate limit for password changes.', 5, 300, 'user', 'user_id'),
            new RateLimitDefinition('account.two_factor.mutate', 'yezzmedia/laravel-account', 'Rate limit for two-factor changes.', 5, 300, 'user', 'user_id'),
            new RateLimitDefinition('account.session.revoke', 'yezzmedia/laravel-account', 'Rate limit for session revocation.', 10, 300, 'user', 'user_id'),
            new RateLimitDefinition('account.devices.revoke_all', 'yezzmedia/laravel-account', 'Rate limit for revoking all sessions.', 3, 300, 'user', 'user_id'),
            new RateLimitDefinition('account.notification.update', 'yezzmedia/laravel-account', 'Rate limit for notification preference updates.', 10, 60, 'user', 'user_id'),
            new RateLimitDefinition('account.connected_account.mutate', 'yezzmedia/laravel-account', 'Rate limit for connected account changes.', 5, 300, 'user', 'user_id'),
            new RateLimitDefinition('account.api_token.mutate', 'yezzmedia/laravel-account', 'Rate limit for API token creation and revocation.', 5, 300, 'user', 'user_id'),
            new RateLimitDefinition('account.appearance.update', 'yezzmedia/laravel-account', 'Rate limit for appearance changes.', 30, 60, 'user', 'user_id'),
            new RateLimitDefinition('account.data_export.request', 'yezzmedia/laravel-account', 'Rate limit for data export requests.', 2, 3600, 'user', 'user_id'),
            new RateLimitDefinition('account.account.delete_request', 'yezzmedia/laravel-account', 'Rate limit for account deletion requests.', 2, 3600, 'user', 'user_id'),
        ];
    }

    public function opsModuleDefinitions(): array
    {
        $modules = [];
        $featureKeys = ['overview', 'profile', 'security', 'devices', 'activity', 'privacy', 'notifications', 'connected_accounts', 'api_tokens', 'appearance', 'support'];

        foreach ($featureKeys as $key) {
            $permission = $key === 'privacy' ? 'account.privacy.manage' : 'account.manage';
            $label = 'Account '.ucfirst(str_replace('_', ' ', $key));

            $modules[] = new OpsModuleDefinition(
                key: 'account.'.$key,
                package: 'yezzmedia/laravel-account',
                label: $label,
                type: 'page',
                permissionHint: $permission,
            );
        }

        return $modules;
    }

    /**
     * @return array<int, InstallStep>
     */
    public function installSteps(): array
    {
        return [
            app(PublishAccountConfigInstallStep::class),
            app(PublishAccountViewsInstallStep::class),
            app(EnsureAccountSchemaReadyInstallStep::class),
        ];
    }

    /**
     * @return array<int, DoctorCheck>
     */
    public function doctorChecks(): array
    {
        return [
            app(AccountConfigPublishedCheck::class),
            app(AccountViewsPublishedCheck::class),
            app(AccountSchemaReadyCheck::class),
        ];
    }
}
