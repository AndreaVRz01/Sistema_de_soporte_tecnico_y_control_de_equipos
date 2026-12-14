<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Roles constantes
     */
    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPERVISOR = 'supervisor';
    public const ROLE_ENCARGADO_ACTIVOS = 'encargado_activos';
    public const ROLE_ENCARGADO_PRESTAMOS = 'encargado_prestamos';
    public const ROLE_TECNICO = 'tecnico';
    public const ROLE_USUARIO = 'usuario';

    /**
     * Tipos de usuarios institucionales (exclusivamente comunidad universitaria)
     */
    public const TYPE_ALUMNO = 'alumno';
    public const TYPE_DOCENTE = 'docente';
    public const TYPE_ADMINISTRATIVO = 'administrativo';

    public const REGISTRATION_PENDING = 'pending';
    public const REGISTRATION_APPROVED = 'approved';
    public const REGISTRATION_REJECTED = 'rejected';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'user_type',
        'institutional_id',
        'career_or_department',
        'phone',
        'status',
        'registration_status',
        'registration_reviewed_by_id',
        'registration_reviewed_at',
        'registration_rejection_reason',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Helpers de rol
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSupervisor(): bool
    {
        return $this->role === self::ROLE_SUPERVISOR;
    }

    public function isEncargadoActivos(): bool
    {
        return $this->role === self::ROLE_ENCARGADO_ACTIVOS;
    }

    public function isEncargadoPrestamos(): bool
    {
        return $this->role === self::ROLE_ENCARGADO_PRESTAMOS;
    }

    public function isTecnico(): bool
    {
        return $this->role === self::ROLE_TECNICO;
    }

    public function isUsuario(): bool
    {
        return $this->role === self::ROLE_USUARIO;
    }

    public function canReceiveSanctions(): bool
    {
        return $this->role === self::ROLE_USUARIO
            && in_array($this->user_type, [self::TYPE_ALUMNO, self::TYPE_DOCENTE], true);
    }

    public function scopeEligibleForSanctions(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_USUARIO)
            ->whereIn('user_type', [self::TYPE_ALUMNO, self::TYPE_DOCENTE]);
    }

    public function canManageSanctions(): bool
    {
        return in_array($this->role, [
            self::ROLE_ADMIN,
            self::ROLE_SUPERVISOR,
            self::ROLE_ENCARGADO_ACTIVOS,
            self::ROLE_ENCARGADO_PRESTAMOS,
        ], true);
    }

    public function canUnlockSanctions(): bool
    {
        return in_array($this->role, [
            self::ROLE_ADMIN,
            self::ROLE_SUPERVISOR,
        ], true);
    }

    public function canReviewDamageReports(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SUPERVISOR], true);
    }

    /**
     * Determina si el usuario actual puede quitar/resolver una sanción individual.
     * - Administrador y Supervisor: cualquier sanción (advertencias, faltas graves y cuentas bloqueadas).
     * - Encargado de préstamos / otros con gestión: solo advertencias no graves de cuentas NO bloqueadas.
     */
    public function canResolveSanction(Sanction $sanction): bool
    {
        if ($this->canUnlockSanctions()) {
            return true;
        }

        if (!$this->canManageSanctions()) {
            return false;
        }

        if ($sanction->isDirectBlock()) {
            return false;
        }

        $targetUser = $sanction->relationLoaded('user') ? $sanction->user : $sanction->user()->first();

        return $targetUser !== null && !$targetUser->isBlockedBySanctions();
    }

    public function isDocente(): bool
    {
        return $this->user_type === self::TYPE_DOCENTE;
    }

    public function isAlumno(): bool
    {
        return $this->user_type === self::TYPE_ALUMNO;
    }

    public function registrationReviewer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'registration_reviewed_by_id');
    }

    public const MAX_ACTIVE_WARNINGS = Sanction::MAX_WARNINGS;

    public function activeWarningsCount(bool $fresh = false): int
    {
        if (!$fresh && array_key_exists('active_warnings_count', $this->attributes)) {
            return (int) $this->attributes['active_warnings_count'];
        }

        return $this->sanctions()->activeWarnings()->count();
    }

    public function hasDirectBlock(bool $fresh = false): bool
    {
        if (!$fresh && array_key_exists('active_direct_blocks_count', $this->attributes)) {
            return (int) $this->attributes['active_direct_blocks_count'] > 0;
        }

        return $this->sanctions()->activeDirectBlocks()->exists();
    }

    public function isBlockedBySanctions(bool $fresh = false): bool
    {
        return $this->status === 'sancionado'
            || $this->hasDirectBlock($fresh)
            || $this->activeWarningsCount($fresh) >= self::MAX_ACTIVE_WARNINGS;
    }

    /**
     * Sincroniza el estatus del usuario ('activo' / 'sancionado') según sus advertencias y bloqueos activos.
     */
    public function syncSanctionStatus(): void
    {
        if (!$this->canReceiveSanctions() || $this->status === 'inactivo') {
            return;
        }

        $shouldBeBlocked = $this->hasDirectBlock(fresh: true)
            || $this->activeWarningsCount(fresh: true) >= self::MAX_ACTIVE_WARNINGS;

        $targetStatus = $shouldBeBlocked ? 'sancionado' : 'activo';

        if ($this->status !== $targetStatus) {
            $this->update(['status' => $targetStatus]);
        }
    }

    /**
     * Etiqueta y nivel visual del contador de advertencias / bloqueo para las vistas.
     *
     * @return array{label: string, tone: string, count: int, blocked: bool}
     */
    public function warningStatusBadge(): array
    {
        $count = $this->activeWarningsCount();
        $hasDirectBlock = $this->hasDirectBlock();
        $blocked = $this->status === 'sancionado' || $hasDirectBlock || $count >= self::MAX_ACTIVE_WARNINGS;

        if ($count >= self::MAX_ACTIVE_WARNINGS) {
            return [
                'label' => "{$count}/" . self::MAX_ACTIVE_WARNINGS . ' - Bloqueado',
                'tone' => 'danger',
                'count' => $count,
                'blocked' => true,
            ];
        }

        if ($hasDirectBlock) {
            return [
                'label' => 'Bloqueo directo',
                'tone' => 'danger',
                'count' => $count,
                'blocked' => true,
            ];
        }

        if ($blocked) {
            return [
                'label' => 'Bloqueado',
                'tone' => 'danger',
                'count' => $count,
                'blocked' => true,
            ];
        }

        if ($count === 3) {
            return [
                'label' => '3/' . self::MAX_ACTIVE_WARNINGS . ' advertencias',
                'tone' => 'orange',
                'count' => $count,
                'blocked' => false,
            ];
        }

        if ($count >= 1) {
            return [
                'label' => "{$count}/" . self::MAX_ACTIVE_WARNINGS . ' advertencias',
                'tone' => 'amber',
                'count' => $count,
                'blocked' => false,
            ];
        }

        return [
            'label' => '0/' . self::MAX_ACTIVE_WARNINGS . ' advertencias',
            'tone' => 'clean',
            'count' => 0,
            'blocked' => false,
        ];
    }

    public function canBorrow(): bool
    {
        return $this->status === 'activo'
            && $this->activeWarningsCount() < self::MAX_ACTIVE_WARNINGS
            && !$this->hasDirectBlock()
            && !$this->paymentTickets()->where('status', 'pendiente')->exists();
    }

    public function hasActiveSanctions(): bool
    {
        return $this->sanctions()->where('status', 'activa')->exists();
    }

    /**
     * Relaciones Eloquent
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'user_id');
    }

    public function authorizedLoans(): HasMany
    {
        return $this->hasMany(Loan::class, 'authorized_by_id');
    }

    public function dispatchedLoans(): HasMany
    {
        return $this->hasMany(Loan::class, 'dispatched_by_id');
    }

    public function receivedLoans(): HasMany
    {
        return $this->hasMany(Loan::class, 'received_by_id');
    }

    public function reportedIncidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'reported_by_id');
    }

    public function reportedDamageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class, 'reported_by_id');
    }

    public function assignedIncidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'assigned_technician_id');
    }

    public function technicianLogs(): HasMany
    {
        return $this->hasMany(IncidentLog::class, 'technician_id');
    }

    public function sanctions(): HasMany
    {
        return $this->hasMany(Sanction::class, 'user_id');
    }

    public function appliedSanctions(): HasMany
    {
        return $this->hasMany(Sanction::class, 'applied_by_id');
    }

    public function paymentTickets(): HasMany
    {
        return $this->hasMany(PaymentTicket::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
