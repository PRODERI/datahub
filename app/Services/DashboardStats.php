<?php

namespace App\Services;

readonly class DashboardStats
{
    /**
     * @param  array<int, array{label: string, value: int, color: string}>  $profilesByStatus
     * @param  array{labels: array<int, string>, values: array<int, int>}  $newProfilesSeries
     * @param  array<int, array{id: string, label: string, revenue: float, count: int}>  $revenueByProduct
     * @param  array<int, array{id: string, label: string, revenue: float, count: int}>  $revenueByBusinessLine
     * @param  array<int, array{label: string, value: int}>  $leadsByForm
     * @param  array<int, array{label: string, value: int, color: string}>  $leadsBySource
     * @param  array{labels: array<int, string>, values: array<int, int>}  $leadsSeries
     */
    public function __construct(
        public array $profilesByStatus,
        public array $newProfilesSeries,
        public array $revenueByProduct,
        public array $revenueByBusinessLine,
        public array $leadsByForm,
        public array $leadsBySource,
        public array $leadsSeries,
        public int $totalNewProfiles,
        public float $totalRevenue,
        public int $totalLeads,
    ) {}
}
