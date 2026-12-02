import React from 'react';
import { FilterBar } from '@/components/filter-bar';
import { PageShell } from '@/components/page-shell';
import { ProfitCard } from '@/components/profit-card';
import { ExpenseTable } from '@/components/expense-table';
import { IncomeTable } from '@/components/income-table';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';
import type {
    Client,
    ClientStats,
    ExpenseSummary,
    InvoiceSummary,
    Option,
} from '@/types/domain';

type StatistikClientProps = {
    client: Client;
    filters: Record<string, string>;
    clients: Option[];
    stats: ClientStats;
    incomes: InvoiceSummary[];
    expenses: ExpenseSummary[];
};

export default function StatistikClient({
    client,
    filters,
    clients,
    stats,
    incomes,
    expenses,
}: StatistikClientProps) {
    return (
        <PageShell
            title={`Statistik: ${client.nama}`}
            description="Ringkasan pendapatan, pengeluaran, dan profit untuk client ini"
        >
            <div className="flex flex-col gap-4">
                {/* Profit Card */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <ProfitCard
                        income={stats.income}
                        expense={stats.expense}
                        profit={stats.profit}
                    />
                </div>

                {/* Filter Bar */}
                <FilterBar
                    path={`/clients/${client.id}/statistik`}
                    initial={filters}
                    fields={[
                        { name: 'from', label: 'Dari tanggal', type: 'date' },
                        { name: 'to', label: 'Sampai tanggal', type: 'date' },
                        {
                            name: 'client_id',
                            label: 'Client',
                            type: 'select',
                            options: clients,
                        },
                    ]}
                />

                {/* Income Table */}
                <IncomeTable incomes={incomes} />

                {/* Expense Table */}
                <ExpenseTable expenses={expenses} />
            </div>
        </PageShell>
    );
}

StatistikClient.layout = function BreadcrumbsLayout({
    children,
    client,
}: {
    children?: React.ReactNode;
    client?: Client;
}) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Client', href: '/clients' },
        { title: client?.nama ?? 'Statistik', href: `/clients/${client?.id ?? ''}/statistik` },
    ];
    return <AppLayout breadcrumbs={breadcrumbs}>{children}</AppLayout>;
};
