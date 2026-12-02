import React from 'react';
import { FilterBar } from '@/components/filter-bar';
import { PageShell } from '@/components/page-shell';
import { ProfitCard } from '@/components/profit-card';
import { ClientStatsTable } from '@/components/client-stats-table';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';
import type { ClientStats } from '@/types/domain';

type StatistikListProps = {
    filters: Record<string, string>;
    clients: Array<{ id: number; label: string; value: number }>;
    stats: ClientStats[];
};

export default function StatistikClientList({
    filters,
    clients,
    stats,
}: StatistikListProps) {
    return (
        <PageShell
            title="Statistik Client"
            description="Ringkasan pendapatan, pengeluaran, dan profit untuk semua client"
        >
            <div className="flex flex-col gap-4">
                {/* Profit Card */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <ProfitCard
                        income={stats.reduce((sum, s) => sum + s.income, 0)}
                        expense={stats.reduce((sum, s) => sum + s.expense, 0)}
                        profit={stats.reduce((sum, s) => sum + s.profit, 0)}
                    />
                </div>

                {/* Filter Bar */}
                <FilterBar
                    path="/clients/statistik"
                    initial={filters}
                    fields={[
                        { name: 'from', label: 'Dari tanggal', type: 'date' },
                        { name: 'to', label: 'Sampai tanggal', type: 'date' },
                    ]}
                />

                {/* Client Stats Table */}
                <ClientStatsTable stats={stats} clients={clients} />
            </div>
        </PageShell>
    );
}

StatistikClientList.layout = function BreadcrumbsLayout({
    children,
}: {
    children?: React.ReactNode;
}) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Client', href: '/clients' },
        { title: 'Statistik Client', href: '/clients/statistik' },
    ];
    return <AppLayout breadcrumbs={breadcrumbs}>{children}</AppLayout>;
};