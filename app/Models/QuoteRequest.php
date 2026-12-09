<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use Database\Factories\QuoteRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pedido de orçamento enviado pelo site.
 *
 * @property QuoteStatus $status
 * @property array<string, string>|null $elevator_data
 * @property array<string, string>|null $source
 */
class QuoteRequest extends Model
{
    /** @use HasFactory<QuoteRequestFactory> */
    use HasFactory, SoftDeletes;

    /** Texto do consentimento LGPD exibido no formulário e gravado em cada pedido. */
    public const CONSENT_TEXT = 'Autorizo a Zeus Comandos a usar os dados deste formulário para responder ao meu pedido de orçamento e entrar em contato comigo por e-mail, telefone ou WhatsApp.';

    /** Campos opcionais de dados do elevador (chave => rótulo). */
    public const ELEVATOR_FIELDS = [
        'stops' => 'Número de paradas',
        'speed' => 'Velocidade',
        'motor_type' => 'Tipo de motor',
        'voltage' => 'Tensão',
        'current_brand' => 'Marca do comando atual',
    ];

    protected $fillable = [
        'name',
        'company',
        'document',
        'email',
        'phone',
        'city',
        'state',
        'message',
        'elevator_data',
        'status',
        'assigned_to',
        'internal_notes',
    ];

    protected $attributes = [
        'status' => 'new',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'elevator_data' => 'array',
            'source' => 'array',
            'consent_at' => 'datetime',
        ];
    }

    /** @return HasMany<QuoteItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class);
    }

    /** @return HasMany<QuoteAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(QuoteAttachment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Busca por protocolo, nome, empresa ou e-mail.
     *
     * @param  Builder<QuoteRequest>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $query->where(fn ($q) => $q
            ->where('protocol', 'like', $like)
            ->orWhere('name', 'like', $like)
            ->orWhere('company', 'like', $like)
            ->orWhere('email', 'like', $like));
    }

    /**
     * Dados do elevador com rótulos, só os preenchidos.
     *
     * @return list<array{label: string, value: string}>
     */
    public function elevatorDetails(): array
    {
        return collect(self::ELEVATOR_FIELDS)
            ->filter(fn (string $label, string $key) => filled($this->elevator_data[$key] ?? null))
            ->map(fn (string $label, string $key) => ['label' => $label, 'value' => (string) $this->elevator_data[$key]])
            ->values()
            ->all();
    }
}
