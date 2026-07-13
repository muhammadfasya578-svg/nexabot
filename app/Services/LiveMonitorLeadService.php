<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\ContactActivity;
use App\Models\User;
use Illuminate\Support\Arr;

class LiveMonitorLeadService
{
    public function claim(Contact $contact, User $actor): array
    {
        $canOverride = $this->canOverride($actor, $contact);

        if ($contact->agent_id && $contact->agent_id !== $actor->id && !$canOverride) {
            return ['success' => false, 'message' => 'Lead ini sudah diambil oleh agent lain.'];
        }

        $contact->forceFill([
            'agent_id' => $actor->id,
            'agent_name' => $actor->name,
            'claimed_by' => $actor->id,
            'claimed_at' => now(),
            'released_at' => null,
            'status' => 'claimed',
            'lead_status' => $contact->lead_status ?: 'Sedang Ditangani',
        ])->save();

        $this->logActivity($contact, $actor, 'claim', 'Lead diambil oleh ' . $actor->name);

        return ['success' => true, 'message' => 'Lead berhasil diambil.'];
    }

    public function release(Contact $contact, User $actor): array
    {
        $canOverride = $this->canOverride($actor, $contact);
        if ($contact->agent_id && $contact->agent_id !== $actor->id && !$canOverride) {
            return ['success' => false, 'message' => 'Lead ini hanya bisa dilepas oleh agent yang mengambil atau supervisor/owner.'];
        }

        $contact->forceFill([
            'agent_id' => null,
            'agent_name' => null,
            'claimed_by' => null,
            'claimed_at' => null,
            'released_at' => now(),
            'status' => 'unclaimed',
            'lead_status' => $contact->lead_status === 'Sedang Ditangani' ? 'Belum Ditangani' : ($contact->lead_status ?: 'Belum Ditangani'),
        ])->save();

        $this->logActivity($contact, $actor, 'release', 'Lead dilepas oleh ' . $actor->name);

        return ['success' => true, 'message' => 'Lead berhasil dilepas.'];
    }

    public function transfer(Contact $contact, User $actor, int $targetAgentId): array
    {
        $targetAgent = User::find($targetAgentId);
        if (!$targetAgent) {
            return ['success' => false, 'message' => 'Agent tujuan tidak ditemukan.'];
        }

        $canOverride = $this->canOverride($actor, $contact);
        if ($contact->agent_id && $contact->agent_id !== $actor->id && !$canOverride) {
            return ['success' => false, 'message' => 'Lead ini hanya bisa ditransfer oleh agent yang mengambil atau supervisor/owner.'];
        }

        $contact->forceFill([
            'agent_id' => $contact->agent_id ?? $actor->id,
            'agent_name' => $contact->agent_name ?? $actor->name,
            'claimed_by' => $contact->claimed_by ?? $actor->id,
            'claimed_at' => $contact->claimed_at ?? now(),
            'released_at' => null,
            'status' => 'claimed',
            'lead_status' => $contact->lead_status ?: 'Sedang Ditangani',
            'transfer_by' => $actor->id,
            'transfer_status' => 'pending',
            'transfer_requested_to' => $targetAgent->id,
            'transfer_requested_by' => $actor->id,
            'transfer_requested_at' => now(),
        ])->save();

        $this->logActivity($contact, $actor, 'transfer', 'Transfer lead ke ' . $targetAgent->name . ' menunggu persetujuan.');

        // Send a notification to the target agent
        try {
            \App\Models\Notification::create([
                'user_id' => $targetAgent->id,
                'type' => 'lead_transfer_pending',
                'title' => 'Transfer Lead Masuk: ' . ($contact->name ?? 'Pelanggan') . ' (dari ' . $actor->name . ')',
                'message' => 'Anda menerima permintaan transfer lead "' . ($contact->name ?? 'Pelanggan') . '" dari ' . $actor->name,
                'data' => [
                    'contact_id' => $contact->id,
                    'contact_name' => $contact->name,
                    'transfer_requested_by' => $actor->id,
                    'transfer_requested_by_name' => $actor->name,
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to create transfer notification: ' . $e->getMessage());
        }

        return ['success' => true, 'message' => 'Transfer lead dikirim dan menunggu persetujuan agent penerima.'];
    }

    public function approveTransfer(Contact $contact, User $actor): array
    {
        if (!$contact->transfer_status || $contact->transfer_status !== 'pending') {
            return ['success' => false, 'message' => 'Tidak ada transfer yang menunggu persetujuan.'];
        }

        if ($contact->transfer_requested_to && (int) $contact->transfer_requested_to !== (int) $actor->id) {
            return ['success' => false, 'message' => 'Hanya agent penerima yang bisa menyetujui transfer ini.'];
        }

        $requesterId = $contact->transfer_requested_by;

        $contact->forceFill([
            'agent_id' => $actor->id,
            'agent_name' => $actor->name,
            'claimed_by' => $actor->id,
            'claimed_at' => now(),
            'released_at' => null,
            'status' => 'claimed',
            'lead_status' => $contact->lead_status ?: 'Sedang Ditangani',
            'transfer_status' => null,
            'transfer_requested_to' => null,
            'transfer_requested_by' => null,
            'transfer_requested_at' => null,
        ])->save();

        $this->logActivity($contact, $actor, 'transfer_approved', 'Transfer lead disetujui oleh ' . $actor->name);

        // Send a notification to the requester
        if ($requesterId) {
            try {
                \App\Models\Notification::create([
                    'user_id' => $requesterId,
                    'type' => 'lead_transfer_approved',
                    'title' => 'Transfer Lead Disetujui: ' . ($contact->name ?? 'Pelanggan') . ' (oleh ' . $actor->name . ')',
                    'message' => 'Permintaan transfer lead "' . ($contact->name ?? 'Pelanggan') . '" telah disetujui oleh ' . $actor->name,
                    'data' => [
                        'contact_id' => $contact->id,
                        'contact_name' => $contact->name,
                        'transfer_approved_by' => $actor->id,
                        'transfer_approved_by_name' => $actor->name,
                    ]
                ]);
            } catch (\Exception $e) {
                \Log::error('Failed to create transfer approval notification: ' . $e->getMessage());
            }
        }

        return ['success' => true, 'message' => 'Transfer lead disetujui.'];
    }

    public function rejectTransfer(Contact $contact, User $actor): array
    {
        if (!$contact->transfer_status || $contact->transfer_status !== 'pending') {
            return ['success' => false, 'message' => 'Tidak ada transfer yang menunggu persetujuan.'];
        }

        if ($contact->transfer_requested_to && (int) $contact->transfer_requested_to !== (int) $actor->id) {
            return ['success' => false, 'message' => 'Hanya agent penerima yang bisa menolak transfer ini.'];
        }

        $requesterId = $contact->transfer_requested_by;

        $contact->forceFill([
            'transfer_status' => null,
            'transfer_requested_to' => null,
            'transfer_requested_by' => null,
            'transfer_requested_at' => null,
        ])->save();

        $this->logActivity($contact, $actor, 'transfer_rejected', 'Transfer lead ditolak oleh ' . $actor->name);

        // Send a notification to the requester
        if ($requesterId) {
            try {
                \App\Models\Notification::create([
                    'user_id' => $requesterId,
                    'type' => 'lead_transfer_rejected',
                    'title' => 'Transfer Lead Ditolak: ' . ($contact->name ?? 'Pelanggan') . ' (oleh ' . $actor->name . ')',
                    'message' => 'Permintaan transfer lead "' . ($contact->name ?? 'Pelanggan') . '" telah ditolak oleh ' . $actor->name,
                    'data' => [
                        'contact_id' => $contact->id,
                        'contact_name' => $contact->name,
                        'transfer_rejected_by' => $actor->id,
                        'transfer_rejected_by_name' => $actor->name,
                    ]
                ]);
            } catch (\Exception $e) {
                \Log::error('Failed to create transfer rejection notification: ' . $e->getMessage());
            }
        }

        return ['success' => true, 'message' => 'Transfer lead ditolak.'];
    }

    public function updateStatus(Contact $contact, User $actor, string $status): array
    {
        $contact->forceFill([
            'lead_status' => $status,
        ])->save();

        $this->logActivity($contact, $actor, 'status_change', 'Status diubah menjadi ' . $status);

        return ['success' => true, 'message' => 'Status berhasil diperbarui.'];
    }

    public function updateLabel(Contact $contact, User $actor, ?string $label): array
    {
        $contact->forceFill([
            'lead_label' => $label,
        ])->save();

        $this->logActivity($contact, $actor, 'label_change', $label ? 'Label diubah menjadi ' . $label : 'Label dihapus');

        return ['success' => true, 'message' => 'Label berhasil diperbarui.'];
    }

    protected function logActivity(Contact $contact, User $actor, string $type, string $description): void
    {
        ContactActivity::create([
            'contact_id' => $contact->id,
            'user_id' => $actor->id,
            'activity_type' => $type,
            'description' => $description,
        ]);
    }

    protected function canOverride(User $actor, Contact $contact): bool
    {
        $role = $this->resolveRole($actor);

        return in_array($role, ['owner', 'supervisor', 'admin'], true);
    }

    protected function resolveRole(User $actor): string
    {
        if ($actor->id === optional($actor->activeSubscription())->user_id ?? null) {
            return 'owner';
        }

        if (class_exists('App\\Models\\WorkspaceMember')) {
            $member = \App\Models\WorkspaceMember::where('email', $actor->email)->where('status', 'active')->first();
            if ($member) {
                $role = strtolower($member->role ?? '');
                if (str_contains($role, 'supervisor')) {
                    return 'supervisor';
                }
                if (str_contains($role, 'admin')) {
                    return 'admin';
                }
            }
        }

        return 'cs';
    }
}
