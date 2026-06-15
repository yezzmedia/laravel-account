<?php

declare(strict_types=1);

namespace YezzMedia\Account\Doctor;

use Throwable;
use YezzMedia\Account\Support\AccountStoreSetup;
use YezzMedia\Foundation\Data\DoctorResult;
use YezzMedia\Foundation\Doctor\DoctorCheck;

/**
 * Reports whether the account config has been published to the host.
 */
final readonly class AccountConfigPublishedCheck implements DoctorCheck
{
    private const KEY = 'account_config_published';

    private const PACKAGE = 'yezzmedia/laravel-account';

    public function __construct(private AccountStoreSetup $setup) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function package(): string
    {
        return self::PACKAGE;
    }

    public function run(): DoctorResult
    {
        try {
            $published = $this->setup->configPublished();
        } catch (Throwable $exception) {
            return $this->result(
                status: 'failed',
                message: 'The account config could not be inspected.',
                isBlocking: true,
                context: [
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ],
            );
        }

        if ($published) {
            return $this->result(
                status: 'passed',
                message: 'Account config is published at config/account.php.',
                isBlocking: false,
                context: ['config_path' => config_path('account.php')],
            );
        }

        return $this->result(
            status: 'warning',
            message: 'Account config is not published. Run `php artisan website:install --refresh-publish` to publish it.',
            isBlocking: false,
            context: ['config_path' => config_path('account.php')],
        );
    }

    /**
     * @param  array<string, mixed>|null  $context
     */
    private function result(string $status, string $message, bool $isBlocking, ?array $context = null): DoctorResult
    {
        return new DoctorResult(
            key: $this->key(),
            package: $this->package(),
            status: $status,
            message: $message,
            isBlocking: $isBlocking,
            context: $context,
        );
    }
}
