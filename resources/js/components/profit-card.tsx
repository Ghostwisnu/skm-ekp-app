import { formatRupiah } from '@/lib/format';

type ProfitCardProps = {
    income: number;
    expense: number;
    profit: number;
};

export function ProfitCard({ income, expense, profit }: ProfitCardProps) {
    const profitColor = profit >= 0 ? 'text-green-600' : 'text-red-600';
    const iconClass = profit >= 0 ? 'text-green-500' : 'text-red-500';

    return (
        <div className="rounded-lg border bg-card p-6 shadow-sm">
            <h3 className="mb-4 text-sm font-medium text-muted-foreground">
                Ringkasan Profit
            </h3>
            <div className="space-y-3">
                <div>
                    <div className="mb-1 text-xs text-muted-foreground">
                        Pendapatan (Subtotal Invoice)
                    </div>
                    <div className="text-lg font-semibold text-foreground">
                        {formatRupiah(income)}
                    </div>
                </div>
                <div>
                    <div className="mb-1 text-xs text-muted-foreground">
                        Pengeluaran (Uang Jalan)
                    </div>
                    <div className="text-lg font-semibold text-foreground">
                        {formatRupiah(expense)}
                    </div>
                </div>
                <div className="border-t pt-3">
                    <div className="mb-1 text-xs text-muted-foreground">
                        Profit Netto
                    </div>
                    <div className={`text-xl font-bold ${profitColor}`}>
                        {formatRupiah(profit)}
                    </div>
                </div>
            </div>
        </div>
    );
}
