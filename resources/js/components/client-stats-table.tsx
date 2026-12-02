import { Link } from '@inertiajs/react';
import { formatRupiah } from '@/lib/format';
import { DataTable, Td, Th } from '@/components/page-shell';
import type { ClientStats } from '@/types/domain';

type ClientStatsTableProps = {
    stats: ClientStats[];
    clients: Array<{ id: number; label: string; value: number }>;
};

export function ClientStatsTable({ stats, clients }: ClientStatsTableProps) {
    return (
        <div className="rounded-lg border bg-card p-6 shadow-sm">
            <h3 className="mb-4 text-sm font-medium text-muted-foreground">
                Statistik Transaksi per Client
            </h3>
            <DataTable>
                <thead>
                    <tr>
                        <Th>Client</Th>
                        <Th right>Pendapatan</Th>
                        <Th right>Pengeluaran</Th>
                        <Th right>Profit</Th>
                    </tr>
                </thead>
                <tbody>
                    {stats.length === 0 && (
                        <tr>
                            <Td colSpan={4} className="text-center text-muted-foreground">
                                Tidak ada data client dengan transaksi
                            </Td>
                        </tr>
                    )}
                    {stats.map((stat) => (
                        <tr key={stat.id}>
                            <Td>
                                <Link 
                                    href={`/clients/${stat.id}/statistik`}
                                    className="text-blue-600 hover:underline"
                                >
                                    {stat.nama}
                                </Link>
                            </Td>
                            <Td right className="text-green-600 font-medium">
                                {formatRupiah(stat.income)}
                            </Td>
                            <Td right className="text-red-600 font-medium">
                                {formatRupiah(stat.expense)}
                            </Td>
                            <Td right className="font-semibold">
                                {stat.profit >= 0 ? (
                                    <span className="text-green-600">
                                        {formatRupiah(stat.profit)}
                                    </span>
                                ) : (
                                    <span className="text-red-600">
                                        {formatRupiah(stat.profit)}
                                    </span>
                                )}
                            </Td>
                        </tr>
                    ))}
                </tbody>
            </DataTable>
        </div>
    );
}