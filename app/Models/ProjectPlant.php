<?php

namespace App\Models;

use App\Support\BasicDataSchema;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectPlant extends Model
{
    use HasFactory;

    protected $table = 'project_plant';

    protected $primaryKey = 'project_plant_id';

    protected $fillable = [
        'year_month', 'plant_id', 'project_id',
        'record_at', 'record_due_at', 'record_day', 'record_day_manual', 'is_recorded',
        'pay_at', 'pay_due_at', 'pay_day', 'pay_day_manual', 'is_pay',
        'loan_at', 'loan_day',
        'receivable_entry_at', 'receivable_due_at', 'receivable_recovered_at',
        'receivable_cycle_days', 'receivable_cycle_days_manual',
        'receivable_overdue_days', 'receivable_overdue_days_manual',
        'origin_money', 'actual_money', 'cooperation_volume',
        'contract_headcount', 'pricing_mode', 'piece_rate_per_day',
        'shutdown_compensation_per_hour', 'monthly_work_days', 'estimated_output',
        'actual_output', 'electricity_collection_threshold', 'actual_electricity_fee',
        'guarantee_due_at', 'guarantee_receivable_amount', 'guarantee_received_at',
        'guarantee_received_amount', 'guarantee_overdue_days', 'guarantee_overdue_days_manual',
    ];

    protected $casts = [
        'is_recorded' => 'boolean', 'is_pay' => 'boolean',
        'record_day_manual' => 'boolean', 'pay_day_manual' => 'boolean',
        'receivable_cycle_days_manual' => 'boolean',
        'receivable_overdue_days_manual' => 'boolean',
        'guarantee_overdue_days_manual' => 'boolean',
        'record_at' => 'datetime', 'record_due_at' => 'date',
        'pay_at' => 'datetime', 'pay_due_at' => 'date', 'loan_at' => 'datetime',
        'receivable_entry_at' => 'date', 'receivable_due_at' => 'date',
        'receivable_recovered_at' => 'date', 'guarantee_due_at' => 'date',
        'guarantee_received_at' => 'date',
        'piece_rate_per_day' => 'decimal:2', 'shutdown_compensation_per_hour' => 'decimal:2',
        'monthly_work_days' => 'decimal:2', 'estimated_output' => 'decimal:2',
        'actual_output' => 'decimal:2', 'electricity_collection_threshold' => 'decimal:2',
        'actual_electricity_fee' => 'decimal:2', 'guarantee_receivable_amount' => 'decimal:2',
        'guarantee_received_amount' => 'decimal:2',
    ];

    protected $appends = [
        'is_new_basic_data', 'effective_record_overdue_days', 'effective_pay_overdue_days',
        'effective_receivable_cycle_days', 'effective_receivable_overdue_days',
        'effective_guarantee_overdue_days', 'deviation_rate', 'actual_output_per_capita',
        'guarantee_unreceived_amount', 'score', 'rank',
    ];

    // ✅ 单数形式：plant (一个项目工厂属于一个工厂)
    public function plant()
    {
        return $this->belongsTo(Plant::class, 'plant_id', 'id');
    }

    // ✅ 单数形式：project (一个项目工厂属于一个工程)
    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    public function getIsNewBasicDataAttribute(): bool
    {
        return $this->usesNewBasicData();
    }

    public function usesNewBasicData(): bool
    {
        return BasicDataSchema::isNewPeriod($this->year_month);
    }

    public function getEffectiveRecordOverdueDaysAttribute(): ?int
    {
        if (!$this->usesNewBasicData() || $this->record_day_manual) {
            return $this->record_day === null ? null : (int) $this->record_day;
        }
        return $this->daysOverdue($this->record_due_at, $this->record_at);
    }

    public function getEffectivePayOverdueDaysAttribute(): ?int
    {
        if (!$this->usesNewBasicData() || $this->pay_day_manual) {
            return $this->pay_day === null ? null : (int) $this->pay_day;
        }
        return $this->daysOverdue($this->pay_due_at, $this->pay_at);
    }

    public function getEffectiveReceivableCycleDaysAttribute(): ?int
    {
        if ($this->receivable_cycle_days_manual) {
            return $this->receivable_cycle_days === null ? null : (int) $this->receivable_cycle_days;
        }
        return $this->daysBetween($this->receivable_entry_at, $this->receivable_recovered_at);
    }

    public function getEffectiveReceivableOverdueDaysAttribute(): ?int
    {
        if ($this->receivable_overdue_days_manual) {
            return $this->receivable_overdue_days === null ? null : (int) $this->receivable_overdue_days;
        }
        return $this->daysOverdue($this->receivable_due_at, $this->receivable_recovered_at);
    }

    public function getEffectiveGuaranteeOverdueDaysAttribute(): ?int
    {
        if ($this->guarantee_overdue_days_manual) {
            return $this->guarantee_overdue_days === null ? null : (int) $this->guarantee_overdue_days;
        }
        return $this->daysOverdue($this->guarantee_due_at, $this->guarantee_received_at);
    }

    public function getDeviationRateAttribute(): ?float
    {
        $estimated = $this->nullableFloat($this->estimated_output);
        $actual = $this->nullableFloat($this->actual_output);
        if ($estimated === null || $estimated == 0.0 || $actual === null) {
            return null;
        }
        return round(($actual - $estimated) / $estimated * 100, 4);
    }

    public function getActualOutputPerCapitaAttribute(): ?float
    {
        $headcount = $this->contract_headcount === null ? null : (int) $this->contract_headcount;
        $actual = $this->nullableFloat($this->actual_output);
        if (!$headcount || $actual === null) {
            return null;
        }
        $electricityFee = $this->nullableFloat($this->actual_electricity_fee) ?? 0.0;
        return round(($actual - $electricityFee) / $headcount, 2);
    }

    public function getGuaranteeUnreceivedAmountAttribute(): ?float
    {
        $receivable = $this->nullableFloat($this->guarantee_receivable_amount);
        if ($receivable === null) {
            return null;
        }
        $received = $this->nullableFloat($this->guarantee_received_amount) ?? 0.0;
        return round($receivable - $received, 2);
    }

    public function getScoreAttribute(): ?int
    {
        return $this->hasAssessmentData() ? $this->calculateScore() : null;
    }

    public function getRankAttribute(): ?string
    {
        $score = $this->getScoreAttribute();
        return $score === null ? null : self::rankFromScore($score);
    }

    public function hasAssessmentData(): bool
    {
        if ($this->usesNewBasicData()) {
            return filled($this->record_at) || filled($this->pay_at)
                || filled($this->receivable_recovered_at)
                || $this->nullableFloat($this->guarantee_receivable_amount) !== null
                || $this->nullableFloat($this->guarantee_received_amount) !== null
                || (int) $this->cooperation_volume !== 0 || (bool) $this->is_recorded || (bool) $this->is_pay;
        }
        return filled($this->record_at) || filled($this->pay_at) || filled($this->loan_at)
            || (int) $this->record_day !== 0 || (int) $this->pay_day !== 0 || (int) $this->loan_day !== 0
            || (float) $this->origin_money > 0 || (float) $this->actual_money > 0
            || (int) $this->cooperation_volume > 0 || (bool) $this->is_recorded || (bool) $this->is_pay;
    }

    public function calculateScore(): int
    {
        return $this->usesNewBasicData() ? $this->calculateNewBasicDataScore() : $this->calculateLegacyScore();
    }

    public function scoreBreakdown(): array
    {
        if ($this->usesNewBasicData()) {
            return [
                'record_date' => $this->calculateNewRecordDateScore(),
                'record_correctness' => $this->calculateNewRecordCorrectnessScore(),
                'pay_date' => $this->calculateNewPayDateScore(),
                'pay_correctness' => $this->calculateNewPayCorrectnessScore(),
                'receivable' => $this->calculateNewReceivableScore(),
                'guarantee' => $this->calculateNewGuaranteeScore(),
                'volume' => $this->calculateVolumeScore((int) ($this->cooperation_volume ?? 0)),
            ];
        }
        $recordScore = $this->calculateLegacyRecordScore((int) ($this->effective_record_overdue_days ?? 0));
        return [
            'record_date' => (bool) $this->is_recorded ? max(0, $recordScore - 5) : 0,
            'record_correctness' => (bool) $this->is_recorded ? 5 : 0,
            'pay_date' => (bool) $this->is_pay ? max(0, $this->calculateLegacyPayScore((int) ($this->effective_pay_overdue_days ?? 0)) - 5) : 0,
            'pay_correctness' => (bool) $this->is_pay ? 5 : 0,
            'receivable' => $this->calculateLegacyLoanScore((int) ($this->loan_day ?? 0)),
            'guarantee' => (float) ($this->actual_money ?? 0) > 0 ? ((float) ($this->origin_money ?? 0) <= (float) $this->actual_money ? 5 : 2) : 0,
            'volume' => $this->calculateVolumeScore((int) ($this->cooperation_volume ?? 0)),
        ];
    }

    public static function rankFromScore(int $score): string
    {
        if ($score >= 90) return 'A';
        if ($score >= 75) return 'B';
        if ($score >= 60) return 'C';
        return 'D';
    }

    private function calculateNewBasicDataScore(): int
    {
        return $this->calculateNewRecordDateScore() + $this->calculateNewRecordCorrectnessScore()
            + $this->calculateNewPayDateScore() + $this->calculateNewPayCorrectnessScore()
            + $this->calculateNewReceivableScore() + $this->calculateNewGuaranteeScore()
            + $this->calculateVolumeScore((int) ($this->cooperation_volume ?? 0));
    }

    private function calculateLegacyScore(): int
    {
        $recordDay = (int) ($this->effective_record_overdue_days ?? 0);
        $payDay = (int) ($this->effective_pay_overdue_days ?? 0);
        $loanDay = (int) ($this->loan_day ?? 0);
        $actualMoney = (float) ($this->actual_money ?? 0);
        $originMoney = (float) ($this->origin_money ?? 0);
        $score = $this->calculateLegacyRecordScore($recordDay)
            + $this->calculateLegacyPayScore($payDay)
            + $this->calculateLegacyLoanScore($loanDay)
            + $this->calculateVolumeScore((int) ($this->cooperation_volume ?? 0));
        if ($actualMoney > 0) $score += $originMoney <= $actualMoney ? 5 : 2;
        if ($recordDay < 0) $score += 2;
        if ($this->loan_at && !str_contains((string) $this->loan_at, '1970')) {
            $loanDate = Carbon::parse($this->loan_at);
            $daysInPrevMonth = (int) $loanDate->copy()->subDays($loanDate->day)->day;
            if ($loanDay <= $daysInPrevMonth - 5) $score += 2;
        }
        return $score;
    }

    private function calculateLegacyRecordScore(int $recordDay): int
    {
        if (!$this->record_at || str_contains((string) $this->record_at, '1970')) return $this->is_recorded ? 5 : 0;
        $score = $this->is_recorded ? 5 : 0;
        $daysInMonth = Carbon::parse($this->record_at)->daysInMonth;
        if ($recordDay > 0 && $recordDay <= 3) return $score + 15;
        if ($recordDay > $daysInMonth) return $score + 5;
        return $score + 10;
    }

    private function calculateLegacyPayScore(int $payDay): int
    {
        if (!$this->pay_at || str_contains((string) $this->pay_at, '1970')) return 0;
        if ($payDay <= 8) return 15;
        if ($payDay <= 28) return 10;
        if ($payDay <= 35) return 5;
        return 0;
    }

    private function calculateLegacyLoanScore(int $loanDay): int
    {
        if (!$this->loan_at || str_contains((string) $this->loan_at, '1970')) return 0;
        $loanDate = Carbon::parse($this->loan_at);
        $daysInPrevMonth = (int) $loanDate->copy()->subDays($loanDate->day)->day;
        if ($loanDay <= $daysInPrevMonth - 5) return 40;
        if ($loanDay > $daysInPrevMonth + 5) return 20;
        return 30;
    }

    private function calculateNewRecordDateScore(): int
    {
        if (!$this->record_at || str_contains((string) $this->record_at, '1970')) return 0;
        $actual = Carbon::parse($this->record_at)->startOfDay();
        $month = $this->scoringMonth()->startOfMonth();
        if ($actual->lt($month->copy()->day(25))) return 17;
        if ($actual->lte($month->copy()->day(28))) return 15;
        if ($actual->lte($month->copy()->endOfMonth())) return 10;
        return 5;
    }

    private function calculateNewRecordCorrectnessScore(): int { return $this->is_recorded ? 5 : 0; }

    private function calculateNewPayDateScore(): int
    {
        if (!$this->pay_at || str_contains((string) $this->pay_at, '1970')) return 0;
        $actual = Carbon::parse($this->pay_at)->startOfDay();
        $nextMonth = $this->scoringMonth()->addMonthNoOverflow()->startOfMonth();
        if ($actual->lte($nextMonth->copy()->day(5))) return 15;
        if ($actual->lte($nextMonth->copy()->day(25))) return 10;
        if ($actual->lte($nextMonth->copy()->endOfMonth())) return 5;
        return 0;
    }

    private function calculateNewPayCorrectnessScore(): int { return $this->is_pay ? 5 : 0; }

    private function calculateNewReceivableScore(): int
    {
        if (!$this->receivable_recovered_at || str_contains((string) $this->receivable_recovered_at, '1970')) return 0;
        $actual = Carbon::parse($this->receivable_recovered_at)->startOfDay();
        $nextMonth = $this->scoringMonth()->addMonthNoOverflow()->startOfMonth();
        if ($actual->lte($nextMonth->copy()->day(15))) return 42;
        if ($actual->lte($nextMonth->copy()->day(25))) return 30;
        return 20;
    }

    private function calculateNewGuaranteeScore(): int
    {
        $received = $this->nullableFloat($this->guarantee_received_amount);
        $receivable = $this->nullableFloat($this->guarantee_receivable_amount);
        if ($received === null || $receivable === null) return 0;
        return $receivable <= $received ? 5 : 2;
    }

    private function calculateVolumeScore(int $volume): int
    {
        if ($volume <= 50) return 5;
        if ($volume <= 100) return 8;
        if ($volume <= 150) return 10;
        if ($volume <= 200) return 12;
        return 15;
    }

    private function scoringMonth(): Carbon
    {
        return Carbon::createFromFormat('Y-m', (string) $this->year_month)->startOfMonth();
    }

    private function daysOverdue($dueAt, $completedAt): ?int
    {
        if (!$dueAt) return null;
        $due = Carbon::parse($dueAt)->startOfDay();
        $end = $completedAt ? Carbon::parse($completedAt)->startOfDay() : $this->calculationCutoff();
        return max(0, $due->diffInDays($end, false));
    }

    private function daysBetween($startAt, $endAt): ?int
    {
        if (!$startAt || !$endAt) return null;
        return max(0, Carbon::parse($startAt)->startOfDay()->diffInDays(Carbon::parse($endAt)->startOfDay(), false));
    }

    private function calculationCutoff(): Carbon
    {
        $monthEnd = Carbon::createFromFormat('Y-m', (string) $this->year_month)->endOfMonth()->startOfDay();
        $today = now()->startOfDay();
        return $monthEnd->isFuture() ? $today : $monthEnd;
    }

    private function nullableFloat($value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
