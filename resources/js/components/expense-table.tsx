import { formatDate, formatRupiah } from '@/lib/format';
import type { ExpenseSummary } from '@/types/domain';
import { DataTable, EmptyRow, Th, Td } from '@/components/page-shell';

type ExpenseTableProps = {
    expenses: ExpenseSummary[];
};

export function ExpenseTable({ expenses }: ExpenseTableProps) {
    return (
        <div className="rounded-lg border bg-card p-6 shadow-sm">
            <h3 className="mb-4 text-sm font-medium text-muted-foreground">
                Pengeluaran (Biaya Harian)
            </h3>
            <DataTable>
                <thead>
                    <tr>
                        <Th>Tanggal</Th>
                        <Th>No. Plat</Th>
                        <Th right>Uang Jalan</Th>
                        <Th right>Biaya Lainnya</Th>
                        <Th right>Total</Th>
                    </tr>
                </thead>
                <tbody>
                    {expenses.length === 0 && <EmptyRow colSpan={5} />}
                    {expenses.map((expense) => (
                        <tr key={expense.id}>
                            <Td>{formatDate(expense.tanggal)}</Td>
                            <Td>{expense.no_plat}</Td>
                            <Td right>{formatRupiah(expense.uang_jalan)}</Td>
                            <Td right>
                                {expense.extras && expense.extras.length > 0
                                    ? formatRupiah(
                                          expense.extras.reduce(
                                              (sum, e) => sum + e.nominal,
                                              0,
                                          ),
                                      )
                                    : '-'}
                            </Td>
                            <Td right className="font-semibold">
                                {formatRupiah(expense.total)}
                            </Td>
                        </tr>
                    ))}
                </tbody>
            </DataTable>
        </div>
    );
}
