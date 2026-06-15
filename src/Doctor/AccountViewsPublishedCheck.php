<?php

declare(strict_types=1);

namespace YezzMedia\Account\Doctor;

use Throwable;
use YezzMedia\Account\Support\AccountStoreSetup;
use YezzMedia\Foundation\Data\DoctorResult;
use YezzMedia\Foundation\Doctor\DoctorCheck;

/**
 * Reports whether the account views have been published to the host for customization.
 */
final readonly class AccountViewsPublishedCheck implements DoctorCheck
{
    private const KEY = 'account_views_published';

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
            $published = $this->setup->viewsPublished();
        } catch (Throwable $exception) {
            return $this->result(
                status: 'failed',
                message: 'The account views could not be inspected.',
                isBlocking: false,
                context: [
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ],
            );
        }

        if ($published) {
            return $this->result(
                status: 'passed',
                message: 'Account views are published at resources/views/vendor/laravel-account.',
                isBlocking: false,
                context: ['views_path' => resource_path('views/vendor/laravel-account')],
            );
        }

        return $this->result(
            status: 'warning',
            message: 'Account views are not published. Run `php artisan vendor:publish --provider="YezzMedia\\Account\\AccountServiceProvider" --tag=laravel-account-views` if you intend to customize them.',
            isBlocking: false,
            context: ['views_path' => resource_path('views/vendor/laravel-account')],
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
