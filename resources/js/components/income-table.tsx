import { formatDate, formatRupiah } from '@/lib/format';
import type { InvoiceSummary } from '@/types/domain';
import { DataTable, EmptyRow, Th, Td } from '@/components/page-shell';

type IncomeTableProps = {
    incomes: InvoiceSummary[];
};

export function IncomeTable({ incomes }: IncomeTableProps) {
    return (
        <div className="rounded-lg border bg-card p-6 shadow-sm">
            <h3 className="mb-4 text-sm font-medium text-muted-foreground">
                Pendapatan (Invoice)
            </h3>
            <DataTable>
                <thead>
                    <tr>
                        <Th>No. Invoice</Th>
                        <Th>Tanggal</Th>
                        <Th right>Subtotal</Th>
                        <Th right>PPN</Th>
                        <Th right>Total</Th>
                    </tr>
                </thead>
                <tbody>
                    {incomes.length === 0 && <EmptyRow colSpan={5} />}
                    {incomes.map((income) => (
                        <tr key={income.id}>
                            <Td>{income.no_invoice}</Td>
                            <Td>
                                {formatDate(income.tanggal_awal)} -{' '}
                                {formatDate(income.tanggal_akhir)}
                            </Td>
                            <Td right>{formatRupiah(income.subtotal)}</Td>
                            <Td right>{formatRupiah(income.ppn_nominal)}</Td>
                            <Td right>{formatRupiah(income.total)}</Td>
                        </tr>
                    ))}
                </tbody>
            </DataTable>
        </div>
    );
}
