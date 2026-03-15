<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import {
    Table, TableBody, TableCell, TableHead,
    TableHeader, TableRow,
} from '@/components/ui/table'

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
        <div class="grid grid-cols-3 gap-3">
            <Card><CardContent class="pt-4"><p class="text-xs text-muted-foreground">Total cargado</p><p class="text-xl font-bold">${{ Number(totals?.total_charged ?? 0).toFixed(2) }}</p></CardContent></Card>
            <Card><CardContent class="pt-4"><p class="text-xs text-muted-foreground">Total pagado</p><p class="text-xl font-bold text-emerald-600">${{ Number(totals?.total_paid ?? 0).toFixed(2) }}</p></CardContent></Card>
            <Card><CardContent class="pt-4"><p class="text-xs text-muted-foreground">Saldo pendiente</p><p class="text-xl font-bold" :class="Number(totals?.total_balance ?? 0) > 0 ? 'text-amber-600' : 'text-foreground'">${{ Number(totals?.total_balance ?? 0).toFixed(2) }}</p></CardContent></Card>
        </div>

        <Card>
            <CardHeader><CardTitle>Facturas</CardTitle></CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Folio</TableHead>
                            <TableHead>Concepto</TableHead>
                            <TableHead>Total</TableHead>
                            <TableHead>Pagado</TableHead>
                            <TableHead>Saldo</TableHead>
                            <TableHead>Vencimiento</TableHead>
                            <TableHead>Estatus</TableHead>
                            <TableHead>Recibo</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="invoice in invoices.data" :key="invoice.id">
                            <TableCell class="font-medium">{{ invoice.folio }}</TableCell>
                            <TableCell>{{ invoice.fee_concept?.name ?? '—' }}</TableCell>
                            <TableCell>${{ Number(invoice.total).toFixed(2) }}</TableCell>
                            <TableCell>${{ Number(invoice.paid_amount).toFixed(2) }}</TableCell>
                            <TableCell>${{ Number(invoice.balance).toFixed(2) }}</TableCell>
                            <TableCell>{{ invoice.due_date }}</TableCell>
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

        <div v-if="invoices.links?.length" class="flex items-center justify-center gap-1">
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
