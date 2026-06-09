<?php

namespace App\Services;

use App\Models\Central\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    public function provision(array $data): Tenant
    {
        $slug = Str::slug($data['firm_name']);

        // Create tenant record in public schema
        $tenant = Tenant::create([
            'id'          => Str::uuid(),
            'slug'        => $slug,
            'firm_name'   => $data['firm_name'],
            'owner_name'  => $data['owner_name'],
            'owner_email' => $data['owner_email'],
            'plan'        => $data['plan'] ?? 'starter',
            'status'      => 'active',
        ]);

        // Create domain (subdomain routing)
        $baseDomain = env('APP_BASE_DO`MAIN') ?: parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $tenant->domains()->create([
            'domain' => "{$slug}.{$baseDomain}",
        ]);

        // Provision the PostgreSQL schema + run tenant migrations
        $tenant->run(function () use ($tenant) {
            DB::statement("CREATE SCHEMA IF NOT EXISTS tenant_{$tenant->slug}");
        });

        return $tenant;
    }

    public function suspend(string $tenantId): void
    {
        Tenant::findOrFail($tenantId)->update(['status' => 'suspended']);
    }

    public function terminate(string $tenantId): void
    {
        $tenant = Tenant::findOrFail($tenantId);

        // Drop the schema entirely
        $tenant->run(function () use ($tenant) {
            DB::statement("DROP SCHEMA IF EXISTS tenant_{$tenant->slug} CASCADE");
        });

        $tenant->delete();
    }
}