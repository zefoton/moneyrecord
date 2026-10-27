<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SharedBookInvitation extends Model
{
    use HasFactory, HasUuids;

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'shared_book_id',
        'inviter_id',
        'invitee_id',
        'status',
        'role',
    ];

    protected static function booted(): void
    {
        static::created(function (SharedBookInvitation $invitation) {
            $invitation->sendInvitationEmail();
        });
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(SharedBook::class, 'shared_book_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inviter_id');
    }

    public function invitee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invitee_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Kirim notifikasi email undangan ke pengguna target.
     */
    public function sendInvitationEmail(): void
    {
        try {
            $invitee = $this->invitee;
            $inviter = $this->inviter;
            $book = $this->book;
            if (!$invitee || !$invitee->email || !$book) return;

            $inviterName = $inviter?->nama_lengkap ?: $inviter?->username ?: 'Seseorang';
            $inviteeName = $invitee->nama_lengkap ?: $invitee->username ?: 'Pengguna';
            $subject = "Undangan Bergabung ke Catatan Bersama: {$book->name}";

            $url = url('/shared-books');
            $bodyHtml = "<div style=\"font-family: sans-serif; color: #1E293B; line-height: 1.6;\">"
                . "<h2 style=\"color: #0F172A;\">Undangan Catat Bersama</h2>"
                . "<p>Halo <strong>" . e($inviteeName) . "</strong>,</p>"
                . "<p><strong>" . e($inviterName) . "</strong> mengundang Anda untuk bergabung ke buku kas bersama <strong>\"" . e($book->name) . "\"</strong> di Money Record.</p>"
                . "<p>Dengan bergabung, Anda dapat mencatat dan memantau pemasukan serta pengeluaran secara transparan bersama-sama.</p>"
                . "<p style=\"margin: 24px 0;\"><a href=\"" . e($url) . "\" style=\"background-color: #3B82F6; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;\">Buka & Tanggapi Undangan</a></p>"
                . "<p style=\"color: #64748B; font-size: 13px;\">Anda juga dapat membuka aplikasi mobile Money Record untuk menerima undangan ini.</p>"
                . "</div>";

            app(\App\Services\MailService::class)->sendToUser($invitee, $subject, $bodyHtml, 'shared_book_invitation');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Gagal mengirim email undangan shared book: " . $e->getMessage());
        }
    }
}