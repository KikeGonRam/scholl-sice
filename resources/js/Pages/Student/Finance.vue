<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import {
    Table, TableBody, TableCell, TableHead,
    TableHeader, TableRow,
} from '@/Components/ui/table'

defineOptions({ layout: StudentLayout })

const props = defineProps<{
    student: any
    invoices: { data: any[]; links?: any[] }
    totals: { total_charged: number; total_paid: number; total_balance: number }
}>()

function receiptUrl(invoice: any): string | null {
    const first = invoice.payments?.[0]
    return first?.receipt_url ?? null
}
</script>

<template>
    <Head title="Estado de cuenta" />

    <div class="space-y-4">
        <div class="grid gap-3 sm:grid-cols-3">
            <Card><CardContent class="flex items-baseline justify-between p-4 sm:block"><p class="text-xs text-muted-foreground">Total cargado</p><p class="text-xl font-bold">{{ $money(totals?.total_charged) }}</p></CardContent></Card>
            <Card><CardContent class="flex items-baseline justify-between p-4 sm:block"><p class="text-xs text-muted-foreground">Total pagado</p><p class="text-xl font-bold text-emerald-600">{{ $money(totals?.total_paid) }}</p></CardContent></Card>
            <Card><CardContent class="flex items-baseline justify-between p-4 sm:block"><p class="text-xs text-muted-foreground">Saldo pendiente</p><p class="text-xl font-bold" :class="Number(totals?.total_balance ?? 0) > 0 ? 'text-amber-600' : 'text-foreground'">{{ $money(totals?.total_balance) }}</p></CardContent></Card>
        </div>

        <Card>
            <CardHeader><CardTitle>Cargos</CardTitle></CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="hidden sm:table-cell">Folio</TableHead>
                            <TableHead>Concepto</TableHead>
                            <TableHead>Total</TableHead>
                            <TableHead class="hidden sm:table-cell">Pagado</TableHead>
                            <TableHead>Saldo</TableHead>
                            <TableHead>Vencimiento</TableHead>
                            <TableHead>Estatus</TableHead>
                            <TableHead>Recibo</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="invoice in invoices.data" :key="invoice.id">
                            <TableCell class="hidden font-medium sm:table-cell">{{ invoice.folio }}</TableCell>
                            <TableCell>{{ invoice.fee_concept?.name ?? '—' }}</TableCell>
                            <TableCell>{{ $money(invoice.total) }}</TableCell>
                            <TableCell class="hidden sm:table-cell">{{ $money(invoice.paid_amount) }}</TableCell>
                            <TableCell>{{ $money(invoice.balance) }}</TableCell>
                            <TableCell>{{ $date(invoice.due_date) }}</TableCell>
                            <TableCell>
                                <Badge :variant="invoice.status === 'paid' ? 'default' : (invoice.status === 'overdue' ? 'destructive' : 'secondary')">
                                    {{ invoice.status_label ?? invoice.status }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <a
                                    v-if="receiptUrl(invoice)"
                                    :href="receiptUrl(invoice) as string"
                                    target="_blank"
                                    class="text-indigo-600 hover:underline"
                                >
                                    Ver recibo
                                </a>
                                <span v-else class="text-muted-foreground">No disponible</span>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="(invoices.links?.length ?? 0) > 3" class="flex items-center justify-center gap-1">
            <template v-for="link in invoices.links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    class="px-3 py-1.5 rounded-md border text-sm"
                    :class="link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'hover:bg-muted'"
                    v-html="link.label"
                />
                <span
                    v-else
                    class="px-3 py-1.5 rounded-md border text-sm text-muted-foreground"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
