<?php

declare(strict_types=1);

namespace YezzMedia\Account\Doctor;

use Throwable;
use YezzMedia\Account\Support\AccountStoreSetup;
use YezzMedia\Foundation\Data\DoctorResult;
use YezzMedia\Foundation\Doctor\DoctorCheck;

/**
 * Reports whether the account schema (user columns, connected accounts, notification preferences, personal access tokens) is ready.
 */
final readonly class AccountSchemaReadyCheck implements DoctorCheck
{
    private const KEY = 'account_schema_ready';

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
            $states = $this->setup->requiredResourceStates();
            $ready = $this->setup->schemaReady();
            $missing = $this->setup->missingResources();
        } catch (Throwable $exception) {
            return $this->result(
                status: 'failed',
                message: 'The account schema could not be inspected.',
                isBlocking: true,
                context: [
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ],
            );
        }

        if ($ready) {
            return $this->result(
                status: 'passed',
                message: 'Account schema resources are present.',
                isBlocking: false,
                context: ['states' => $states],
            );
        }

        return $this->result(
            status: 'failed',
            message: 'Account schema is not ready. Run `php artisan migrate` or `php artisan website:install --migrate`.',
            isBlocking: true,
            context: [
                'missing_resources' => $missing,
                'states' => $states,
            ],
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
