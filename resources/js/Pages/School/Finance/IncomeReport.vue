<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import StatCard from '@/Components/ui/StatCard.vue'
import Pagination from '@/Components/ui/Pagination.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Badge } from '@/Components/ui/badge'
import {
    Table, TableBody, TableCell, TableHead,
    TableHeader, TableRow,
} from '@/Components/ui/table'
import type { Payment } from '@/types'

defineOptions({ layout: SchoolLayout })

interface PaginatedPayments {
    data: Payment[]
    links?: Array<{ url: string | null; label: string; active: boolean }>
}

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    payments: PaginatedPayments
    summary: { total: number; cash: number; transfer: number; card: number }
    overdue: number
    filters: { from: string; to: string }
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: 'Cobranza', href: route('school.finance.concepts', props.school.slug) },
        { label: 'Reporte de ingresos' },
    ])
})

const from = ref(props.filters.from)
const to = ref(props.filters.to)

const methodLabels: Record<string, string> = {
    cash: 'Efectivo',
    transfer: 'Transferencia',
    card: 'Tarjeta',
    check: 'Cheque',
    other: 'Otro',
}
</script>

<template>
    <Head title="Reporte de ingresos" />

    <div class="space-y-6">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Reporte de ingresos</h1>
                <p class="text-sm text-muted-foreground">Resumen de pagos por rango de fechas</p>
            </div>

            <div class="flex items-end gap-2">
                <div class="space-y-1">
                    <label class="text-xs text-muted-foreground">Desde</label>
                    <Input v-model="from" type="date" />
                </div>
                <div class="space-y-1">
                    <label class="text-xs text-muted-foreground">Hasta</label>
                    <Input v-model="to" type="date" />
                </div>
                <Button variant="outline" as-child>
                    <Link :href="route('school.finance.reports.income', { school: school.slug, from, to })">Filtrar</Link>
                </Button>
                <Button variant="outline" as-child>
                    <a :href="route('school.reports.income.pdf', { school: school.slug, from, to })">Descargar PDF</a>
                </Button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <StatCard title="Total del período" :value="$money(summary?.total)" />
            <StatCard title="Efectivo" :value="$money(summary?.cash)" />
            <StatCard title="Transferencia" :value="$money(summary?.transfer)" />
            <StatCard title="Tarjeta" :value="$money(summary?.card)" />
        </div>

        <div>
            <Badge :variant="overdue > 0 ? 'secondary' : 'default'" class="px-3 py-1">
                {{ overdue }} cargos vencidos pendientes de cobro
            </Badge>
        </div>

        <div class="rounded-lg border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Recibo</TableHead>
                        <TableHead>Alumno</TableHead>
                        <TableHead>Concepto</TableHead>
                        <TableHead>Monto</TableHead>
                        <TableHead>Método</TableHead>
                        <TableHead>Fecha</TableHead>
                        <TableHead>Registrado por</TableHead>
                        <TableHead>Recibo PDF</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="payment in payments.data" :key="payment.id">
                        <TableCell class="font-medium">{{ payment.receipt_number }}</TableCell>
                        <TableCell>{{ (payment as any).invoice?.student?.full_name ?? '—' }}</TableCell>
                        <TableCell>{{ (payment as any).invoice?.fee_concept?.name ?? '—' }}</TableCell>
                        <TableCell>{{ $money(payment.amount) }}</TableCell>
                        <TableCell>{{ methodLabels[payment.payment_method] ?? payment.payment_method }}</TableCell>
                        <TableCell>{{ $date(payment.paid_at) }}</TableCell>
                        <TableCell>{{ payment.registered_by?.name ?? 'Sistema' }}</TableCell>
                        <TableCell>
                            <a
                                v-if="(payment as any).receipt_url"
                                :href="(payment as any).receipt_url"
                                target="_blank"
                                class="text-primary hover:underline"
                            >
                                Ver recibo
                            </a>
                            <span v-else class="text-muted-foreground">Pendiente</span>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Pagination
            v-if="(payments.links?.length ?? 0) > 3"
            :links="payments.links"
        />
    </div>
</template>
