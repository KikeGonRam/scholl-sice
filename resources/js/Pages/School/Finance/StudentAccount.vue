<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import StatCard from '@/Components/ui/StatCard.vue'
import { Button } from '@/Components/ui/button'
import { Badge } from '@/Components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import {
    Table, TableBody, TableCell, TableHead,
    TableHeader, TableRow,
} from '@/Components/ui/table'
import {
    Dialog, DialogContent, DialogFooter,
    DialogHeader, DialogTitle,
} from '@/Components/ui/dialog'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { Wallet, CreditCard, AlertTriangle } from 'lucide-vue-next'
import type { Invoice } from '@/types'
import { toDateInput } from '@/lib/dates'
import InputError from '@/Components/InputError.vue'
import Pagination from '@/Components/ui/Pagination.vue'

defineOptions({ layout: SchoolLayout })

interface StudentMini {
    id: number
    full_name: string
    enrollment_number: string | null
    photo_url: string | null
    education_level: string | null
    grade: string | null
    group: string | null
}

interface PaginatedInvoices {
    data: Invoice[]
    links: Array<{ url: string | null; label: string; active: boolean }>
    last_page: number
}

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    student: StudentMini
    invoices: PaginatedInvoices
    totals: { total_charged: number; total_paid: number; total_balance: number }
    scholarships: any[]
    concepts: Array<{ id: number; name: string; amount: string }>
    schoolYears: Array<{ id: number; name: string; is_current: boolean }>
    filters: { status?: string; year_id?: string }
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: 'Alumnos', href: route('school.students.index', props.school.slug) },
        { label: props.student.full_name, href: route('school.students.show', { school: props.school.slug, student: props.student.id }) },
        { label: 'Estado de cuenta' },
    ])
})

const statusFilter = ref(props.filters.status ?? '')
const yearFilter = ref(props.filters.year_id ?? '')

const paymentDialog = ref(false)
const selectedInvoice = ref<Invoice | null>(null)

const paymentForm = useForm({
    amount: '',
    payment_method: 'cash',
    paid_at: toDateInput(),
    reference: '',
    notes: '',
})

const invoiceForm = useForm({
    student_id: String(props.student.id),
    fee_concept_id: '',
    school_year_id: String(props.schoolYears.find((year) => year.is_current)?.id ?? ''),
    subtotal: '',
    surcharge_amount: 0,
    due_date: toDateInput(),
    reference_month: '',
    notes: '',
})

function openPayment(invoice: Invoice) {
    selectedInvoice.value = invoice
    paymentForm.amount = String(invoice.balance)
    paymentDialog.value = true
}

function submitPayment() {
    if (!selectedInvoice.value) return

    paymentForm.post(route('school.finance.invoices.payment', {
        school: props.school.slug,
        invoice: selectedInvoice.value.id,
    }), {
        preserveScroll: true,
        onSuccess: () => {
            paymentDialog.value = false
            selectedInvoice.value = null
        },
    })
}

function cancelInvoice(invoice: Invoice) {
    if (!confirm(`¿Cancelar el cargo ${invoice.folio}?`)) return

    useForm({}).patch(route('school.finance.invoices.cancel', {
        school: props.school.slug,
        invoice: invoice.id,
    }), { preserveScroll: true })
}

function useConceptAmount() {
    const concept = props.concepts.find((item) => String(item.id) === invoiceForm.fee_concept_id)
    if (concept) invoiceForm.subtotal = String(concept.amount)
}

function submitManualInvoice() {
    invoiceForm.post(route('school.finance.invoices.store', props.school.slug), {
        preserveScroll: true,
        onSuccess: () => invoiceForm.reset(),
    })
}

const balanceClass = computed(() => Number(props.totals?.total_balance ?? 0) > 0 ? 'text-red-600' : 'text-emerald-600')

function initials(name: string | null | undefined): string {
    if (!name) return 'AL'
    return name.split(' ').slice(0, 2).map((p) => p[0]).join('').toUpperCase()
}

function receiptUrl(invoice: Invoice): string | null {
    const first = (invoice.payments?.[0] as any)
    return first?.receipt_url ?? null
}
</script>

<template>
    <Head :title="`Estado de cuenta - ${student.full_name}`" />

    <div class="space-y-6">
        <div class="flex items-center gap-4">
            <!-- Avatar nativo -->
            <div class="size-14 rounded-xl overflow-hidden shrink-0 flex items-center justify-center bg-secondary">
                <img
                    v-if="student.photo_url"
                    :src="student.photo_url"
                    :alt="student.full_name"
                    class="size-full object-cover"
                />
                <div
                    v-else
                    class="size-full rounded-xl bg-primary/10 text-primary font-semibold flex items-center justify-center"
                >
                    {{ initials(student.full_name) }}
                </div>
            </div>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ student.full_name }}</h1>
                <p class="text-sm text-muted-foreground">Matrícula: {{ student.enrollment_number ?? '—' }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <StatCard title="Total cargado" :value="$money(totals?.total_charged)" :icon-component="Wallet" />
            <StatCard title="Total pagado" :value="$money(totals?.total_paid)" :icon-component="CreditCard" />
            <StatCard title="Saldo pendiente" :value="$money(totals?.total_balance)" :icon-component="AlertTriangle" :color-class="balanceClass" />
        </div>

        <Card v-if="scholarships.length">
            <CardHeader><CardTitle>Becas activas</CardTitle></CardHeader>
            <CardContent class="space-y-2 text-sm">
                <div v-for="scholarship in scholarships" :key="scholarship.id" class="rounded-md border p-3">
                    <p class="font-medium">{{ scholarship.name }}</p>
                    <p class="text-muted-foreground">
                        Concepto: {{ scholarship.fee_concept?.name ?? 'Todos' }} ·
                        {{ scholarship.discount_percent }}% + {{ $money(scholarship.fixed_discount) }}
                    </p>
                    <p class="text-muted-foreground">Vigencia: {{ $date(scholarship.start_date) }} - {{ scholarship.end_date ? $date(scholarship.end_date) : 'sin fin' }}</p>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader><CardTitle>Crear cargo manual</CardTitle></CardHeader>
            <CardContent class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div class="space-y-1.5">
                    <Label for="fee_concept_id">Concepto *</Label>
                    <select id="fee_concept_id" v-model="invoiceForm.fee_concept_id" class="flex h-10 w-full items-center rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" @change="useConceptAmount">
                        <option value="" disabled>Selecciona</option>
                        <option v-for="concept in concepts" :key="concept.id" :value="String(concept.id)">{{ concept.name }}</option>
                    </select>
                    <InputError :message="invoiceForm.errors.fee_concept_id" />
                </div>
                <div class="space-y-1.5">
                    <Label for="school_year_id">Ciclo</Label>
                    <select id="school_year_id" v-model="invoiceForm.school_year_id" class="flex h-10 w-full items-center rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                        <option value="">Sin ciclo</option>
                        <option v-for="year in schoolYears" :key="year.id" :value="String(year.id)">{{ year.name }}</option>
                    </select>
                    <InputError :message="invoiceForm.errors.school_year_id" />
                </div>
                <div class="space-y-1.5">
                    <Label for="subtotal">Importe *</Label>
                    <Input id="subtotal" v-model="invoiceForm.subtotal" type="number" step="0.01" min="0" />
                    <InputError :message="invoiceForm.errors.subtotal" />
                </div>
                <div class="space-y-1.5">
                    <Label for="surcharge_amount">Recargo</Label>
                    <Input id="surcharge_amount" v-model.number="invoiceForm.surcharge_amount" type="number" step="0.01" min="0" />
                    <InputError :message="invoiceForm.errors.surcharge_amount" />
                </div>
                <div class="space-y-1.5">
                    <Label for="due_date">Vencimiento *</Label>
                    <Input id="due_date" v-model="invoiceForm.due_date" type="date" />
                    <InputError :message="invoiceForm.errors.due_date" />
                </div>
                <div class="space-y-1.5">
                    <Label for="reference_month">Mes que se cobra</Label>
                    <Input id="reference_month" v-model="invoiceForm.reference_month" type="month" />
                    <InputError :message="invoiceForm.errors.reference_month" />
                </div>
                <div class="space-y-1.5 md:col-span-4">
                    <Label>Notas</Label>
                    <Textarea v-model="invoiceForm.notes" rows="2" />
                </div>
                <div class="md:col-span-4">
                    <Button :disabled="invoiceForm.processing" @click="submitManualInvoice">Registrar cargo</Button>
                </div>
            </CardContent>
        </Card>

        <div class="flex items-center gap-3">
            <select
                v-model="statusFilter"
                class="flex h-10 w-[180px] items-center rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            >
                <option value="">Todos los estados</option>
                <option value="pending">Pendiente</option>
                <option value="partial">Parcial</option>
                <option value="paid">Pagado</option>
                <option value="overdue">Vencido</option>
                <option value="cancelled">Cancelado</option>
            </select>
            <select
                v-model="yearFilter"
                class="flex h-10 w-[180px] items-center rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            >
                <option value="">Todos los ciclos</option>
                <option v-for="year in schoolYears" :key="year.id" :value="String(year.id)">{{ year.name }}</option>
            </select>
            <Button variant="outline" as-child>
                <Link :href="route('school.finance.student', { school: school.slug, student: student.id, status: statusFilter || undefined, year_id: yearFilter || undefined })">Aplicar filtros</Link>
            </Button>
            <Button variant="outline" as-child>
                <a :href="route('school.reports.account-statement.pdf', [school.slug, student.id])">Estado de cuenta en PDF</a>
            </Button>
        </div>

        <div class="rounded-lg border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Folio</TableHead>
                        <TableHead>Concepto</TableHead>
                        <TableHead>Subtotal</TableHead>
                        <TableHead>Descuento</TableHead>
                        <TableHead>Total</TableHead>
                        <TableHead>Pagado</TableHead>
                        <TableHead>Saldo</TableHead>
                        <TableHead>Vencimiento</TableHead>
                        <TableHead>Estado</TableHead>
                        <TableHead>Acciones</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="invoice in invoices.data" :key="invoice.id">
                        <TableCell class="font-medium">{{ invoice.folio }}</TableCell>
                        <TableCell>{{ invoice.fee_concept?.name ?? invoice.fee_concept_id }}</TableCell>
                        <TableCell>{{ $money(invoice.subtotal) }}</TableCell>
                        <TableCell>{{ $money(invoice.discount_amount) }}</TableCell>
                        <TableCell>{{ $money(invoice.total) }}</TableCell>
                        <TableCell>{{ $money(invoice.paid_amount) }}</TableCell>
                        <TableCell>{{ $money(invoice.balance) }}</TableCell>
                        <TableCell>{{ $date(invoice.due_date) }}</TableCell>
                        <TableCell><Badge :variant="invoice.status === 'paid' ? 'default' : (invoice.status === 'overdue' ? 'destructive' : 'secondary')">{{ invoice.status_label }}</Badge></TableCell>
                        <TableCell>
                            <div class="flex gap-2">
                                <Button
                                    v-if="['pending','partial','overdue'].includes(invoice.status)"
                                    size="sm"
                                    @click="openPayment(invoice)"
                                >
                                    Registrar pago
                                </Button>
                                <Button
                                    v-if="['pending','partial','overdue'].includes(invoice.status)"
                                    size="sm"
                                    variant="outline"
                                    @click="cancelInvoice(invoice)"
                                >
                                    Cancelar
                                </Button>
                                <a
                                    v-if="receiptUrl(invoice)"
                                    :href="receiptUrl(invoice) as string"
                                    class="text-sm text-primary hover:underline"
                                    target="_blank"
                                >
                                    Recibo PDF
                                </a>
                            </div>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Pagination v-if="invoices.last_page > 1" :links="invoices.links" />
        <Dialog v-model:open="paymentDialog">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Registrar pago</DialogTitle>
                </DialogHeader>
                <div class="space-y-3">
                    <div class="space-y-1.5">
                        <Label for="pago_amount">Monto *</Label>
                        <Input id="pago_amount" v-model="paymentForm.amount" type="number" min="0.01" step="0.01" />
                        <InputError :message="paymentForm.errors.amount" />
                        <p class="text-xs text-muted-foreground" v-if="selectedInvoice">Máximo: {{ selectedInvoice.balance }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label>Método *</Label>
                        <select
                            v-model="paymentForm.payment_method"
                            class="flex h-10 w-full items-center rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option value="" disabled>Selecciona método</option>
                            <option value="cash">Efectivo</option>
                            <option value="transfer">Transferencia</option>
                            <option value="card">Tarjeta</option>
                            <option value="check">Cheque</option>
                            <option value="other">Otro</option>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="pago_paid_at">Fecha *</Label>
                        <Input id="pago_paid_at" v-model="paymentForm.paid_at" type="date" />
                        <InputError :message="paymentForm.errors.paid_at" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Referencia</Label>
                        <Input v-model="paymentForm.reference" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Notas</Label>
                        <Textarea v-model="paymentForm.notes" rows="2" />
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="paymentDialog = false">Cancelar</Button>
                    <Button :disabled="paymentForm.processing" @click="submitPayment">Guardar pago</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
