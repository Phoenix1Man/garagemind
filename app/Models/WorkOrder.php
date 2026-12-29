<?php

namespace App\Models;

use App\Enums\AnalysisStatus;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Jobs\AnalyzeWorkOrder;
use Database\Factories\WorkOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'reference', 'vehicle_id', 'mechanic_id', 'title', 'symptoms',
    'diagnostic_codes', 'status', 'priority', 'mileage_at_intake',
    'scheduled_at', 'completed_at', 'mechanic_notes', 'report',
    'estimated_cost', 'final_cost',
    'analysis_status', 'ai_confidence', 'ai_diagnosis', 'analyzed_at',
    'attachment_path', 'attachment_name',
    'ai_causes', 'ai_checks', 'ai_recommendation',
    'proposed_appointment_at', 'proposal_reason', 'proposal_status',
])]
#[Hidden(['attachment_path'])]
class WorkOrder extends Model
{
    /** @use HasFactory<WorkOrderFactory> */
    use HasFactory;

    /**
     * Same defaults as the database, so they are present right after create().
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'status' => 'pending',
        'priority' => 'normal',
    ];

    /** Business thresholds, decided by the workshop, not by the model. */
    public const ACTION_THRESHOLD = 60;

    public const REVIEW_THRESHOLD = 35;

    /**
     * The recommendation is derived from the confidence by a fixed rule written in the code.
     */
    public static function recommendationFor(int $confidence): string
    {
        return match (true) {
            $confidence >= self::ACTION_THRESHOLD => 'intervention',
            $confidence >= self::REVIEW_THRESHOLD => 'a_verifier',
            default => 'insuffisant',
        };
    }

    protected static function booted(): void
    {
        static::creating(function (WorkOrder $workOrder) {
            $workOrder->reference ??= static::generateReference();
        });
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'WO-'.now()->year.'-'.random_int(10000, 99999);
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    protected function casts(): array
    {
        return [
            'diagnostic_codes' => 'array',
            'status' => WorkOrderStatus::class,
            'priority' => WorkOrderPriority::class,
            'mileage_at_intake' => 'integer',
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'estimated_cost' => 'decimal:2',
            'final_cost' => 'decimal:2',
            'analysis_status' => AnalysisStatus::class,
            'ai_confidence' => 'integer',
            'analyzed_at' => 'datetime',
            'ai_causes' => 'array',
            'ai_checks' => 'array',
            'proposed_appointment_at' => 'datetime',
        ];
    }

    /**
     * Put the AI diagnosis in the queue: the HTTP request returns immediately,
     * the worker runs AnalyzeWorkOrder in the background.
     */
    public function queueAnalysis(): void
    {
        $this->update(['analysis_status' => AnalysisStatus::Queued]);

        AnalyzeWorkOrder::dispatch($this);
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mechanic_id');
    }

    /**
     * Parts used for this work order, with the quantity and the unit price at the time of use.
     *
     * @return BelongsToMany<Part, $this>
     */
    public function parts(): BelongsToMany
    {
        return $this->belongsToMany(Part::class)
            ->withPivot('quantity', 'unit_price')
            ->withTimestamps();
    }
}
