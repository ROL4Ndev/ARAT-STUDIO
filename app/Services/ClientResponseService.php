<?php

namespace App\Services;

use App\Models\ClientGrant;
use App\Models\Quotation;
use App\Models\ServiceRequest;
use App\Models\WorkIntent;
use App\Policies\ServiceRequestPolicy;
use Illuminate\Support\Facades\DB;

class ClientResponseService
{
    public function __construct(private AuditService $audit) {}

    public function respond(Quotation $record, ClientGrant $grant, array $data): Quotation
    {
        return DB::transaction(function () use ($record, $grant, $data) {
            $request = ServiceRequest::whereKey($record->service_request_id)->lockForUpdate()->firstOrFail();
            $quote = Quotation::whereKey($record->id)->lockForUpdate()->firstOrFail();
            abort_unless(app(ServiceRequestPolicy::class)->clientView($grant, $request), 403);

            $decision = $data['decision'];
            if (in_array($quote->status, ['aceptada', 'rechazada'], true)) {
                abort_unless($quote->status === $decision, 409, 'Ya existe una respuesta diferente.');
                abort_unless($request->current_quotation_id === $quote->id, 409, 'Esta versión ya no es la propuesta actual.');

                return $quote;
            }

            $this->ensureRespondable($request, $quote, (int) $data['lock_version']);
            abort_if($decision === 'rechazada' && trim($data['reason'] ?? '') === '', 422, 'Indica el motivo del rechazo.');

            $before = $quote->toArray();
            $quote->update([
                'status' => $decision, 'response_reason' => $data['reason'] ?? null,
                'responded_at' => now('UTC'), 'lock_version' => $quote->lock_version + 1,
            ]);
            if ($decision === 'aceptada') {
                $this->closeAcceptedRequest($request, $quote, $grant);
            } else {
                $request->increment('lock_version');
            }
            $request->histories()->create([
                'action' => 'client_response', 'client_grant_id' => $grant->id, 'quotation_id' => $quote->id,
                'metadata' => ['lock_version' => $quote->lock_version], 'previous_status' => 'aprobado',
                'new_status' => $request->status, 'is_public' => true,
                'observation' => 'Cotización '.$quote->id.' '.$decision.'. '.($data['reason'] ?? ''),
            ]);
            $this->audit->record($quote, 'client_response', $decision, $before, $quote->toArray(), $grant);

            return $quote;
        }, 3);
    }

    private function ensureRespondable(ServiceRequest $request, Quotation $quote, int $expectedVersion): void
    {
        $current = $request->status === 'aprobado' && $request->current_quotation_id === $quote->id;
        $available = $quote->status === 'emitida' && $quote->pdf_status === 'ready' && ! $quote->isExpired();
        abort_unless($current && $available && $quote->lock_version === $expectedVersion, 409, 'La propuesta cambió, venció o no puede responderse.');
        abort_if($request->quotations()->where('status', 'aceptada')->exists(), 409, 'Ya existe una aceptación.');
    }

    private function closeAcceptedRequest(ServiceRequest $request, Quotation $accepted, ClientGrant $grant): void
    {
        $others = $request->quotations()->where('id', '<>', $accepted->id)
            ->whereIn('status', ['borrador', 'preparando', 'emitida'])->orderBy('id')->lockForUpdate()->get();
        foreach ($others as $other) {
            $before = $other->toArray();
            $other->update(['status' => 'anulada', 'lock_version' => $other->lock_version + 1]);
            WorkIntent::where('key', 'pdf:'.$other->id)->whereIn('status', ['pending', 'processing', 'failed'])->update(['status' => 'cancelled']);
            $this->audit->record($other, 'annulled', 'Se aceptó otra versión', $before, $other->toArray(), $grant);
        }
        $request->update([
            'status' => 'cerrada', 'closure_outcome' => 'aceptada', 'closed_at' => now('UTC'),
            'closure_reason' => 'Aceptación verificada de la cotización '.$accepted->id,
            'lock_version' => $request->lock_version + 1,
        ]);
    }
}
