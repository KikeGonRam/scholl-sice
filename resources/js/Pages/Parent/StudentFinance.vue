<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import ParentLayout from '@/Layouts/ParentLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { DollarSign } from 'lucide-vue-next'

defineOptions({ layout: ParentLayout })

const props = defineProps<{
    student: {
        id: number
        first_name: string
        last_name: string
        enrollment_number?: string
    }
    invoices: any
    totals: {
        total_charged: number
        total_paid: number
        total_balance: number
    }
}>()

function formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    })
}

function getStatusBadgeVariant(status: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    switch (status) {
        case 'paid': return 'default'
        case 'pending': return 'secondary'
        case 'overdue': return 'destructive'
        case 'partial': return 'outline'
        default: return 'secondary'
    }
}

function getStatusLabel(status: string): string {
    const labels: Record<string, string> = {
        paid: 'Pagado',
        pending: 'Pendiente',
        overdue: 'Vencido',
        partial: 'Parcial',
        cancelled: 'Cancelado',
    }
    return labels[status] || status
}
</script>

<template>
    <Head :title="`Pagos - ${student.first_name} ${student.last_name}`" />

    <div class="space-y-6">
        <!-- Header -->
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Estado de Cuenta</h1>
            <p class="text-sm text-muted-foreground mt-1">
                {{ student.first_name }} {{ student.last_name }}
            </p>
        </div>

        <!-- Resumen -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium text-muted-foreground">Total Cargado</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        ${{ totals.total_charged?.toLocaleString('es-MX', { minimumFractionDigits: 2 }) ?? '0.00' }}
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium text-muted-foreground">Total Pagado</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-emerald-600">
                        ${{ totals.total_paid?.toLocaleString('es-MX', { minimumFractionDigits: 2 }) ?? '0.00' }}
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium text-muted-foreground">Saldo Pendiente</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold" :class="totals.total_balance > 0 ? 'text-red-600' : 'text-emerald-600'">
                        ${{ totals.total_balance?.toLocaleString('es-MX', { minimumFractionDigits: 2 }) ?? '0.00' }}
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Movimientos -->
        <Card>
            <CardHeader>
                <CardTitle>Movimientos</CardTitle>
                <CardDescription>
                    {{ invoices.total }} movimiento{{ invoices.total !== 1 ? 's' : '' }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="space-y-3">
                    <div v-for="invoice in invoices.data" :key="invoice.id"
                         class="p-4 rounded-lg border">
                        <div class="flex items-center justify-between mb-2">
                            <div>
                                <div class="font-medium">{{ invoice.fee_concept?.name || 'Sin concepto' }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ invoice.reference_month || formatDate(issue_date) }}
                                </div>
                            </div>
                            <Badge :variant="getStatusBadgeVariant(invoice.status)">
                                {{ getStatusLabel(invoice.status) }}
                            </Badge>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <div class="text-muted-foreground">
                                Vence: {{ formatDate(invoice.due_date) }}
                            </div>
                            <div class="font-medium">
                                ${{ invoice.total?.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                                <span v-if="invoice.paid_amount > 0" class="text-muted-foreground text-xs">
                                    (Pagado: ${{ invoice.paid_amount?.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }})
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Paginación -->
                <div v-if="invoices.last_page > 1" class="flex justify-center gap-2 mt-4">
                    <Button variant="outline" size="sm" :disabled="!invoices.prev_page_url" @click="router.get(invoices.prev_page_url)">
                        Anterior
                    </Button>
                    <span class="flex items-center px-4 text-sm">
                        Página {{ invoices.current_page }} de {{ invoices.last_page }}
                    </span>
                    <Button variant="outline" size="sm" :disabled="!invoices.next_page_url" @click="router.get(invoices.next_page_url)">
                        Siguiente
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>

<script lang="ts">
import { Button } from '@/components/ui/button'

export default {
    components: { Button }
}
</script>
