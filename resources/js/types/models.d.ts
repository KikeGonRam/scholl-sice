export interface School {
    id: number
    name: string
    slug: string
    cct: string | null
    logo: string | null
    logo_url: string | null
    phone: string | null
    email: string | null
    address: string | null
    city: string | null
    state: string | null
    postal_code: string | null
    website: string | null
    director_name: string | null
    education_levels: EducationLevel[]
    plan: 'basic' | 'professional' | 'enterprise'
    max_students: number
    active: boolean
    settings: Record<string, unknown> | null
    created_at: string
    updated_at: string
    deleted_at: string | null
    users_count?: number
    students_count?: number
}

export type EducationLevel =
    | 'preescolar'
    | 'primaria'
    | 'secundaria'
    | 'preparatoria'
    | 'universidad'

export interface PaginatedData<T> {
    data: T[]
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number
    to: number
    links: PaginationLink[]
    prev_page_url: string | null
    next_page_url: string | null
}

export interface PaginationLink {
    url: string | null
    label: string
    active: boolean
}

export interface NavItem {
    label: string
    href?: string
    icon?: string
    active?: boolean
    children?: NavItem[]
}

export interface DashboardStats {
    total_schools: number
    active_schools: number
    inactive_schools: number
    schools_by_plan: {
        basic: number
        professional: number
        enterprise: number
    }
    schools_by_level: Record<string, number>
    recent_schools: School[]
}

export type PeriodType =
    | 'bimestral'
    | 'trimestral'
    | 'cuatrimestral'
    | 'semestral'

export type SchoolYearStatus = 'draft' | 'active' | 'closed'
export type PeriodStatus     = 'pending' | 'active' | 'closed'

export interface Period {
    id: number
    school_year_id: number
    school_id: number
    name: string
    number: number
    start_date: string
    end_date: string
    grades_deadline: string | null
    status: PeriodStatus
    grades_locked: boolean
    created_at: string
    updated_at: string
}

export interface SchoolYear {
    id: number
    school_id: number
    name: string
    start_date: string
    end_date: string
    period_type: PeriodType
    periods_count: number
    education_level: string
    status: SchoolYearStatus
    is_current: boolean
    notes: string | null
    created_at: string
    updated_at: string
    deleted_at: string | null
    periods?: Period[]
    periods_count_loaded?: number
    is_editable: boolean
    can_activate: boolean
    can_close: boolean
}

export type StudentStatus = 'active' | 'inactive' | 'withdrawn'
export type Gender = 'male' | 'female' | 'other' | 'undisclosed'

export interface Guardian {
    id: number
    student_id: number
    first_name: string
    last_name: string
    full_name: string
    relationship: string
    email: string | null
    phone: string | null
    phone_alt: string | null
    occupation: string | null
    is_primary: boolean
    has_portal_access: boolean
    created_at: string
}

export interface Student {
    id: number
    school_id: number
    full_name: string
    first_name: string
    last_name: string
    curp: string | null
    birth_date: string | null
    age: number | null
    gender: Gender
    photo: string | null
    photo_url: string | null
    email: string | null
    phone: string | null
    address: string | null
    city: string | null
    state: string | null
    postal_code: string | null
    enrollment_number: string | null
    education_level: string | null
    grade: string | null
    group: string | null
    status: StudentStatus
    withdrawal_date: string | null
    withdrawal_reason: string | null
    documents: string[]
    notes: string | null
    created_at: string
    deleted_at: string | null
    guardians?: Guardian[]
}

export type TeacherStatus = 'active' | 'inactive' | 'withdrawn'
export type ContractType = 'base' | 'interino' | 'hora-clase'

export interface Teacher {
    id: number
    school_id: number
    user_id: number | null
    full_name: string
    first_name: string
    last_name: string
    rfc: string | null
    curp: string | null
    photo: string | null
    photo_url: string | null
    specialty: string | null
    contract_type: ContractType
    education_levels: EducationLevel[]
    email: string | null
    phone: string | null
    address: string | null
    city: string | null
    state: string | null
    postal_code: string | null
    status: TeacherStatus
    withdrawal_date: string | null
    notes: string | null
    subjects_count?: number
    created_at: string
    deleted_at: string | null
}

export type SubjectStatus = 'active' | 'inactive'

export interface Subject {
    id: number
    school_id: number
    name: string
    code: string | null
    education_level: EducationLevel | null
    weekly_hours: number
    description: string | null
    status: SubjectStatus
    teachers_count?: number
    groups_count?: number
    created_at: string
    deleted_at: string | null
}

export type GroupStatus = 'active' | 'inactive'
export type GroupShift = 'morning' | 'afternoon' | 'evening'

export interface Group {
    id: number
    school_id: number
    school_year_id: number
    tutor_teacher_id: number | null
    name: string
    grade: string | null
    display_name: string
    education_level: EducationLevel | null
    shift: GroupShift
    capacity: number | null
    status: GroupStatus
    notes: string | null
    school_year_name?: string
    tutor_name?: string
    students_count?: number
    subjects_count?: number
    created_at: string
    deleted_at: string | null
}

export interface Schedule {
    id: number
    school_id: number
    group_id: number
    subject_id: number
    teacher_id: number | null
    day_of_week: 'monday' | 'tuesday' | 'wednesday' | 'thursday' | 'friday' | 'saturday' | 'sunday'
    start_time: string
    end_time: string
    classroom: string | null
    status: SubjectStatus
    created_at: string
    updated_at: string
}

export type FeeFrequency = 'monthly' | 'per_period' | 'one_time' | 'annual'
export type InvoiceStatus =
    | 'draft' | 'pending' | 'partial'
    | 'paid'  | 'overdue' | 'cancelled'
export type PaymentMethod = 'cash' | 'transfer' | 'card' | 'check' | 'other'

export interface FeeConcept {
    id: number
    school_id: number
    name: string
    code: string | null
    description: string | null
    amount: number
    frequency: FeeFrequency
    education_levels: string[] | null
    is_mandatory: boolean
    active: boolean
    auto_generate: boolean
    due_day: number
    surcharge_percent: number
}

export interface Scholarship {
    id: number
    school_id: number
    student_id: number
    fee_concept_id: number | null
    name: string
    discount_percent: number
    fixed_discount: number
    start_date: string
    end_date: string | null
    active: boolean
    notes: string | null
}

export interface Invoice {
    id: number
    school_id: number
    student_id: number
    fee_concept_id: number
    school_year_id: number | null
    period_id: number | null
    folio: string
    subtotal: number
    discount_amount: number
    surcharge_amount: number
    total: number
    paid_amount: number
    balance: number
    due_date: string
    issue_date: string
    status: InvoiceStatus
    status_label: string
    reference_month: string | null
    notes: string | null
    is_overdue: boolean
    fee_concept?: FeeConcept
    payments?: Payment[]
}

export interface Payment {
    id: number
    invoice_id: number
    receipt_number: string
    amount: number
    payment_method: PaymentMethod
    paid_at: string
    reference: string | null
    notes: string | null
    registered_by?: { id: number; name: string }
}

export interface StudentAccountStatement {
    student: Student
    invoices: Invoice[]
    total_debt: number
    total_paid: number
    total_balance: number
    has_debt: boolean
}

export type ScaleType = 'numeric_10' | 'numeric_100' | 'literal'

export interface GradingConfigFull {
    id: number
    school_id: number
    scale_type: ScaleType
    min_score: number
    max_score: number
    round_scores: boolean
    max_absences_alert: number
    max_absences_percent: number
    block_report_on_debt: boolean
}

export interface GradeRubricFull {
    id: number
    school_id: number
    name: string
    weight: number
    description: string | null
    sort_order: number
    active: boolean
}

export interface NotificationSettings {
    id: number
    school_id: number
    notify_payment_received: boolean
    notify_payment_overdue: boolean
    notify_new_announcement: boolean
    notify_student_absence: boolean
    notify_grade_published: boolean
    parent_notify_grades: boolean
    parent_notify_absences: boolean
    parent_notify_payments: boolean
    parent_notify_announcements: boolean
    admin_email: string | null
}

export interface SchoolUser {
    id: number
    name: string
    email: string
    school_id: number
    active: boolean
    email_verified_at: string | null
    profile_photo_url: string | null
    roles: { id: number; name: string }[]
}
