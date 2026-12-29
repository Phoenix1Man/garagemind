export type WorkOrderStatus =
    | 'pending'
    | 'diagnosing'
    | 'awaiting_approval'
    | 'in_progress'
    | 'waiting_parts'
    | 'completed'
    | 'cancelled';

export type WorkOrderPriority = 'low' | 'normal' | 'high' | 'urgent';

export type AnalysisStatus = 'queued' | 'processing' | 'done' | 'failed';

export type Vehicle = {
    id: number;
    make: string;
    model: string;
    year: number;
    license_plate: string;
    mileage: number;
    customer?: { id: number; name: string };
};

export type WorkOrder = {
    id: number;
    reference: string;
    title: string;
    symptoms: string;
    diagnostic_codes: string[] | null;
    status: WorkOrderStatus;
    priority: WorkOrderPriority;
    mileage_at_intake: number;
    scheduled_at: string | null;
    completed_at: string | null;
    created_at: string;
    analysis_status: AnalysisStatus | null;
    ai_confidence: number | null;
    ai_diagnosis: string | null;
    analyzed_at: string | null;
    attachment_name: string | null;
    ai_causes: string[] | null;
    ai_checks: string[] | null;
    ai_recommendation: 'intervention' | 'a_verifier' | 'insuffisant' | null;
    proposed_appointment_at: string | null;
    proposal_reason: string | null;
    proposal_status: 'proposed' | 'confirmed' | null;
    vehicle: Vehicle;
    mechanic: { id: number; name: string } | null;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};
