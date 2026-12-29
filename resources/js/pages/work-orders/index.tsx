import { Head, Link, router } from '@inertiajs/react';
import { useEcho } from '@laravel/echo-react';
import {
    CalendarCheck,
    Check,
    FileText,
    Paperclip,
    Sparkles,
    Wrench,
} from 'lucide-react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { analyze, attachment, index } from '@/routes/work-orders';
import { confirm as confirmAppointmentRoute } from '@/routes/work-orders/appointment';
import type {
    AnalysisStatus,
    Paginated,
    WorkOrder,
    WorkOrderPriority,
    WorkOrderStatus,
} from '@/types';

/** Data sent by WorkOrderAnalysisUpdated::broadcastWith() */
type AnalysisUpdate = {
    id: number;
    reference: string;
    analysis_status: AnalysisStatus | null;
    ai_confidence: number | null;
};

/** The recommendation is computed by the code from the confidence (WorkOrder::recommendationFor). */
const recommendations = {
    intervention: { label: 'Intervention', variant: 'default' },
    a_verifier: { label: 'À vérifier', variant: 'secondary' },
    insuffisant: { label: 'Infos insuffisantes', variant: 'outline' },
} as const;

const analysisLabels: Record<Exclude<AnalysisStatus, 'done'>, string> = {
    queued: 'En file d’attente',
    processing: 'Analyse en cours...',
    failed: 'Échec de l’analyse',
};

const statusLabels: Record<
    WorkOrderStatus,
    { label: string; className: string }
> = {
    pending: {
        label: 'En attente',
        className:
            'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
    },
    diagnosing: {
        label: 'Diagnostic',
        className:
            'bg-violet-100 text-violet-700 dark:bg-violet-950 dark:text-violet-300',
    },
    awaiting_approval: {
        label: 'Devis à valider',
        className:
            'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
    },
    in_progress: {
        label: 'En cours',
        className:
            'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
    },
    waiting_parts: {
        label: 'Attente pièces',
        className:
            'bg-orange-100 text-orange-700 dark:bg-orange-950 dark:text-orange-300',
    },
    completed: {
        label: 'Terminé',
        className:
            'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    },
    cancelled: {
        label: 'Annulé',
        className: 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300',
    },
};

const priorityLabels: Record<WorkOrderPriority, string> = {
    low: 'Basse',
    normal: 'Normale',
    high: 'Haute',
    urgent: 'Urgente',
};

const formatDate = (date: string | null) =>
    date ? new Date(date).toLocaleDateString('fr-FR') : '—';

const cleanLabel = (label: string) =>
    label.replace('&laquo;', '«').replace('&raquo;', '»');

/**
 * Listens to the private "workshop" channel (staff only) and refreshes the list
 * when a diagnosis changes status. Rendered only for staff, so customers never subscribe.
 */
function AnalysisListener() {
    useEcho<AnalysisUpdate>('workshop', 'WorkOrderAnalysisUpdated', (e) => {
        router.reload({ only: ['workOrders'] });

        if (e.analysis_status === 'done') {
            toast.success(
                `${e.reference} : diagnostic terminé, confiance ${e.ai_confidence}%`,
            );
        }

        if (e.analysis_status === 'failed') {
            toast.error(`${e.reference} : le diagnostic a échoué`);
        }
    });

    return null;
}

export default function Index({
    workOrders,
    canAnalyze,
}: {
    workOrders: Paginated<WorkOrder>;
    canAnalyze: boolean;
}) {
    const runAnalysis = (workOrder: WorkOrder) => {
        router.post(analyze(workOrder.id).url, {}, { preserveScroll: true });
    };

    const confirmAppointment = (workOrder: WorkOrder) => {
        router.post(
            confirmAppointmentRoute(workOrder.id).url,
            {},
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Rendez-vous confirmé'),
            },
        );
    };

    const attachDocument = (workOrder: WorkOrder, file?: File) => {
        if (!file) {
            return;
        }

        router.post(
            attachment(workOrder.id).url,
            { attachment: file },
            {
                preserveScroll: true,
                onSuccess: () => toast.success(`Document joint : ${file.name}`),
                onError: (errors) => toast.error(errors.attachment),
            },
        );
    };

    return (
        <>
            <Head title="Ordres de réparation" />
            {canAnalyze && <AnalysisListener />}
            <div className="space-y-4 p-6">
                <div className="flex items-baseline justify-between">
                    <h1 className="text-2xl font-semibold">
                        Ordres de réparation
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {workOrders.total} au total
                    </p>
                </div>

                {workOrders.data.length === 0 && (
                    <p className="rounded-lg border p-6 text-center text-muted-foreground">
                        Aucun ordre de réparation pour le moment.
                    </p>
                )}

                {workOrders.data.map((workOrder) => (
                    <div key={workOrder.id} className="rounded-lg border p-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2 className="font-medium">
                                <span className="mr-2 font-mono text-xs text-muted-foreground">
                                    {workOrder.reference}
                                </span>
                                {workOrder.title}
                            </h2>
                            <div className="flex items-center gap-2">
                                {workOrder.analysis_status === 'done' &&
                                    workOrder.ai_recommendation && (
                                        <Badge
                                            variant={
                                                recommendations[
                                                    workOrder.ai_recommendation
                                                ].variant
                                            }
                                        >
                                            {
                                                recommendations[
                                                    workOrder.ai_recommendation
                                                ].label
                                            }
                                        </Badge>
                                    )}
                                {workOrder.analysis_status && (
                                    <Badge
                                        variant={
                                            workOrder.analysis_status ===
                                            'failed'
                                                ? 'destructive'
                                                : 'secondary'
                                        }
                                    >
                                        {workOrder.analysis_status === 'done'
                                            ? `IA · confiance ${workOrder.ai_confidence}%`
                                            : analysisLabels[
                                                  workOrder.analysis_status
                                              ]}
                                    </Badge>
                                )}
                                {(workOrder.priority === 'high' ||
                                    workOrder.priority === 'urgent') && (
                                    <Badge variant="destructive">
                                        {priorityLabels[workOrder.priority]}
                                    </Badge>
                                )}
                                <Badge
                                    className={cn(
                                        'border-transparent',
                                        statusLabels[workOrder.status]
                                            .className,
                                    )}
                                >
                                    {statusLabels[workOrder.status].label}
                                </Badge>
                                {canAnalyze && (
                                    <Button size="sm" variant="outline" asChild>
                                        <label className="cursor-pointer">
                                            <Paperclip />
                                            Document
                                            <input
                                                type="file"
                                                accept=".pdf,.jpg,.jpeg,.png"
                                                className="hidden"
                                                onChange={(e) => {
                                                    attachDocument(
                                                        workOrder,
                                                        e.target.files?.[0],
                                                    );
                                                    e.target.value = '';
                                                }}
                                            />
                                        </label>
                                    </Button>
                                )}
                                {canAnalyze && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        disabled={
                                            workOrder.analysis_status ===
                                                'queued' ||
                                            workOrder.analysis_status ===
                                                'processing'
                                        }
                                        onClick={() => runAnalysis(workOrder)}
                                    >
                                        <Sparkles />
                                        Diagnostic IA
                                    </Button>
                                )}
                            </div>
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {workOrder.vehicle.make} {workOrder.vehicle.model} (
                            {workOrder.vehicle.year}) ·{' '}
                            {workOrder.vehicle.license_plate} ·{' '}
                            {workOrder.vehicle.customer?.name} ·{' '}
                            {workOrder.mileage_at_intake.toLocaleString(
                                'fr-FR',
                            )}{' '}
                            km
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Mécanicien :{' '}
                            {workOrder.mechanic?.name ?? 'non assigné'} · Prévu
                            le {formatDate(workOrder.scheduled_at)}
                            {workOrder.diagnostic_codes && (
                                <>
                                    {' '}
                                    · Codes :{' '}
                                    <span className="font-mono">
                                        {workOrder.diagnostic_codes.join(', ')}
                                    </span>
                                </>
                            )}
                        </p>
                        {workOrder.attachment_name && (
                            <p className="mt-1 flex items-center gap-1 text-xs text-muted-foreground">
                                <FileText className="size-3.5" /> Document :{' '}
                                {workOrder.attachment_name}
                            </p>
                        )}
                        {workOrder.ai_diagnosis && (
                            <p
                                className={cn(
                                    'mt-2 rounded-md bg-muted px-3 py-2 text-sm',
                                    workOrder.analysis_status === 'failed' &&
                                        'opacity-60',
                                )}
                            >
                                <Sparkles className="mr-1 inline size-3.5" />
                                {workOrder.analysis_status === 'failed' && (
                                    <span className="mr-1 font-medium">
                                        Dernier diagnostic réussi
                                        {workOrder.analyzed_at &&
                                            ` (${formatDate(workOrder.analyzed_at)})`}{' '}
                                        :
                                    </span>
                                )}
                                {workOrder.ai_diagnosis}
                            </p>
                        )}
                        {workOrder.ai_causes && workOrder.ai_checks && (
                            <div className="mt-2 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                                <ul className="space-y-1">
                                    {workOrder.ai_causes.map((cause) => (
                                        <li
                                            key={cause}
                                            className="flex gap-1.5"
                                        >
                                            <Wrench className="mt-0.5 size-4 shrink-0 text-amber-600" />
                                            {cause}
                                        </li>
                                    ))}
                                </ul>
                                <ul className="space-y-1">
                                    {workOrder.ai_checks.map((check) => (
                                        <li
                                            key={check}
                                            className="flex gap-1.5"
                                        >
                                            <Check className="mt-0.5 size-4 shrink-0 text-green-600" />
                                            {check}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                        {workOrder.proposal_status === 'proposed' && (
                            <div className="mt-3 flex items-center gap-3 rounded-md border border-dashed p-2 text-sm">
                                <CalendarCheck className="size-4 shrink-0" />
                                <span>
                                    <strong>
                                        Rendez-vous proposé par l’IA
                                    </strong>
                                    {workOrder.proposed_appointment_at &&
                                        ` le ${formatDate(workOrder.proposed_appointment_at)} à 10 h`}
                                    {workOrder.proposal_reason &&
                                        ` : ${workOrder.proposal_reason}`}
                                </span>
                                {canAnalyze && (
                                    <Button
                                        size="sm"
                                        variant="secondary"
                                        onClick={() =>
                                            confirmAppointment(workOrder)
                                        }
                                    >
                                        Confirmer
                                    </Button>
                                )}
                            </div>
                        )}
                        {workOrder.proposal_status === 'confirmed' && (
                            <p className="mt-3 flex items-center gap-2 text-sm">
                                <CalendarCheck className="size-4" /> Rendez-vous
                                confirmé par le mécanicien
                            </p>
                        )}
                    </div>
                ))}

                {workOrders.last_page > 1 && (
                    <nav className="flex flex-wrap items-center justify-center gap-1 pt-2">
                        {workOrders.links.map((link, i) =>
                            link.url ? (
                                <Link
                                    key={i}
                                    href={link.url}
                                    preserveScroll
                                    className={cn(
                                        'rounded-md border px-3 py-1 text-sm hover:bg-accent',
                                        link.active &&
                                            'bg-primary text-primary-foreground hover:bg-primary/90',
                                    )}
                                >
                                    {cleanLabel(link.label)}
                                </Link>
                            ) : (
                                <span
                                    key={i}
                                    className="rounded-md border px-3 py-1 text-sm text-muted-foreground opacity-50"
                                >
                                    {cleanLabel(link.label)}
                                </span>
                            ),
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [{ title: 'Ordres de réparation', href: index() }],
};
