<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { DollarSign, TrendingUp, AlertTriangle, CreditCard, FileText, Users } from 'lucide-vue-next'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    schoolYear: { id: number; name: string } | null
    monthlyStats: { expected: number; collected: number; pending: number }
    todayPayments: number
    overdueInvoices: number
    recentPayments: Array<{ id: number; amount: number; student_name: string; paid_at: string; receipt_number: string }>
    topConcepts: Array<{ name: string; count: number; total: number }>
}>()

function formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString('es-MX', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}
</script>

<template>
    <Head title="Dashboard - Cobranza" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Panel de Cobranza</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    Control de pagos y facturación
                </p>
            </div>
            <Badge v-if="schoolYear" variant="outline">{{ schoolYear.name }}</Badge>
        </div>

        <!-- Estadísticas del mes -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Recaudado (mes)</CardTitle>
                        <DollarSign class="size-4 text-emerald-600" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-emerald-600">
                        ${{ monthlyStats.collected.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Pendiente</CardTitle>
                        <AlertTriangle class="size-4 text-amber-600" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-amber-600">
                        ${{ monthlyStats.pending.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Pagos hoy</CardTitle>
                        <CreditCard class="size-4 text-blue-600" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-blue-600">
                        ${{ todayPayments.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Facturas vencidas</CardTitle>
                        <FileText class="size-4 text-red-600" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-red-600">{{ overdueInvoices }}</div>
                </CardContent>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Pagos recientes -->
            <Card>
                <CardHeader>
                    <CardTitle>Pagos Recientes</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-2">
                        <div v-for="payment in recentPayments" :key="payment.id" 
                             class="flex items-center justify-between p-3 rounded-lg border">
                            <div>
                                <div class="font-medium">{{ payment.student_name }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ payment.receipt_number }} • {{ formatDate(payment.paid_at) }}
                                </div>
                            </div>
                            <div class="text-lg font-bold text-emerald-600">
                                ${{ payment.amount.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Conceptos más frecuentes -->
            <Card>
                <CardHeader>
                    <CardTitle>Conceptos Más Frecuentes</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-3">
                        <div v-for="concept in topConcepts" :key="concept.name" 
                             class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
                            <div>
                                <div class="font-medium">{{ concept.name }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ concept.count }} pagos
                                </div>
                            </div>
                            <div class="text-lg font-bold">
                                ${{ concept.total.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Accesos rápidos -->
        <Card>
            <CardHeader>
                <CardTitle>Accesos Rápidos</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <Button variant="outline" as-child>
                        <Link :href="route('school.finance.concepts', school.slug)">
                            <FileText class="size-4 mr-2" />
                            Conceptos
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.reports.income', school.slug)">
                            <TrendingUp class="size-4 mr-2" />
                            Reporte
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
