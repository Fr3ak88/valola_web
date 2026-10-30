<?php

namespace App\Console\Commands;

use App\Models\Crm\Customer;
use App\Models\Support\SupportMessage;
use App\Models\Support\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\SupportTicketActivity;
use App\Traits\Encryptable;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpImap\Mailbox;

class FetchSupportEmails extends Command
{
    use Encryptable;

    protected $signature = 'support:fetch-emails {--tenant= : Tenant-ID für einen manuellen Abruf} {--from= : E-Mails ab diesem Datum (YYYY-MM-DD) abrufen}';

    protected $description = 'IMAP-Polling: Support-Tickets aus E-Mails erstellen';

    public function handle(): int
    {
        $fromDate = $this->option('from');

        if ($fromDate) {
            try {
                $fromDate = Carbon::createFromFormat('Y-m-d', $fromDate)->startOfDay();
            } catch (\Throwable) {
                $this->error('Das Datum muss das Format YYYY-MM-DD haben.');

                return self::FAILURE;
            }
        }

        $tenants = Tenant::query()
            ->when($this->option('tenant'), fn ($query, $tenantId) => $query->whereKey($tenantId), function ($query) {
                $query->where('imap_active', true);
            })
            ->whereNotNull('imap_host')
            ->whereNotNull('imap_username')
            ->get();

        if ($this->option('tenant') && $tenants->isEmpty()) {
            $this->error('Für diesen Mandanten wurde keine IMAP-Konfiguration gefunden.');

            return self::FAILURE;
        }

        $summary = ['found' => 0, 'imported' => 0, 'skipped' => 0, 'failed' => 0];

        foreach ($tenants as $tenant) {
            $result = $tenant->run(fn () => $this->processTenant($tenant, $fromDate));

            foreach ($summary as $key => $value) {
                $summary[$key] += $result[$key];
            }
        }

        $this->line('IMPORT_SUMMARY:'.implode(':', $summary));

        return $summary['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    protected function processTenant(Tenant $tenant, ?Carbon $fromDate = null): array
    {
        $summary = ['found' => 0, 'imported' => 0, 'skipped' => 0, 'failed' => 0];

        try {
            $imapPath = sprintf(
                '{%s:%d/imap/%s}%s',
                $tenant->imap_host,
                $tenant->imap_port ?? 993,
                $tenant->imap_encryption ?? 'ssl',
                $tenant->imap_folder ?? 'INBOX'
            );

            $attachmentsDir = storage_path('app/tenant_'.$tenant->id.'/support_attachments');
            if (! is_dir($attachmentsDir)) {
                mkdir($attachmentsDir, 0755, true);
            }

            $mailbox = new Mailbox(
                $imapPath,
                $tenant->imap_username,
                $this->decryptIfPresent($tenant->imap_password),
                $attachmentsDir,
                'UTF-8'
            );

            $mailIds = $mailbox->searchMailbox(
                $fromDate ? 'SINCE '.$fromDate->format('d-M-Y') : 'UNSEEN'
            );

            if (empty($mailIds)) {
                $tenant->update(['imap_last_check' => now()]);

                return $summary;
            }

            $this->info("Tenant {$tenant->name}: ".count($mailIds).' E-Mails gefunden');
            $summary['found'] = count($mailIds);

            foreach ($mailIds as $mailId) {
                try {
                    if ($this->processEmail($tenant, $mailbox, $mailId)) {
                        $summary['imported']++;
                    } else {
                        $summary['skipped']++;
                    }
                } catch (\Throwable $e) {
                    Log::error("IMAP: Fehler bei E-Mail {$mailId} für Tenant {$tenant->id}: ".$e->getMessage());
                    $summary['failed']++;
                }
            }

            $tenant->update(['imap_last_check' => now()]);

            return $summary;
        } catch (\Throwable $e) {
            Log::error("IMAP: Verbindungsfehler für Tenant {$tenant->id} ({$tenant->name}): ".$e->getMessage());
            $this->error("Tenant {$tenant->name}: ".$e->getMessage());
            $summary['failed']++;

            return $summary;
        }
    }

    protected function processEmail(Tenant $tenant, Mailbox $mailbox, int $mailId): bool
    {
        $mail = $mailbox->getMail($mailId);
        $messageId = trim((string) ($mail->messageId ?? ''));

        if ($messageId && (SupportTicket::where('email_message_id', $messageId)->exists()
            || SupportMessage::where('email_message_id', $messageId)->exists())) {
            $mailbox->markMailAsRead($mailId);

            return false;
        }

        $fromEmail = strtolower($mail->fromAddress ?? '');
        $subject = trim($mail->subject ?? '(kein Betreff)');
        $body = $this->cleanBody($mail->textPlain ?? $mail->textHtml ?? '');
        $attachments = $mail->getAttachments();

        if (empty($fromEmail)) {
            $mailbox->markMailAsRead($mailId);

            return false;
        }

        $customer = Customer::where('tenant_id', $tenant->id)
            ->where('email', $fromEmail)
            ->first();

        if (! $customer) {
            $customer = Customer::create([
                'tenant_id' => $tenant->id,
                'email' => $fromEmail,
                'name' => $mail->fromName ?? $fromEmail,
            ]);
        }

        $ticketId = $this->extractTicketId($subject);

        if ($ticketId) {
            $ticket = SupportTicket::where('tenant_id', $tenant->id)
                ->where('id', $ticketId)
                ->first();
        } else {
            $ticket = null;
        }

        $attachmentsDir = storage_path('app/tenant_'.$tenant->id.'/support_attachments');

        if ($ticket) {
            $this->addReplyToTicket($tenant, $ticket, $customer, $body, $attachments, $attachmentsDir, $messageId);
            $this->info("  → Reply zu Ticket #{$ticket->id}: {$subject}");
        } else {
            $ticket = $this->createTicketFromEmail($tenant, $customer, $subject, $body, $attachments, $attachmentsDir, $messageId);
            $this->info("  → Neues Ticket #{$ticket->id}: {$subject}");
        }

        $mailbox->markMailAsRead($mailId);

        return true;
    }

    protected function extractTicketId(string $subject): ?int
    {
        if (preg_match('/(?:\[\s*)?(?:support[-\s]*)?ticket\s*#\s*(\d+)(?:\s*\])?/i', $subject, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    protected function createTicketFromEmail(
        Tenant $tenant,
        Customer $customer,
        string $subject,
        string $body,
        array $attachments,
        string $attachmentsDir,
        string $messageId
    ): SupportTicket {
        $ticket = SupportTicket::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'customer_email' => $customer->email,
            'subject' => $subject,
            'message' => $body,
            'category' => 'general',
            'status' => 'open',
            'priority' => 'medium',
            'email_message_id' => $messageId ?: null,
        ]);

        $savedAttachments = $this->saveAttachments($tenant, $attachments, $attachmentsDir);

        // The ticket already stores the initial email body. Only create an empty
        // message when needed to retain attachments for the opening request.
        if (! empty($savedAttachments)) {
            SupportMessage::create([
                'support_ticket_id' => $ticket->id,
                'customer_id' => $customer->id,
                'message' => '',
                'attachments' => $savedAttachments,
                'email_message_id' => $messageId ?: null,
            ]);
        }

        User::where('tenant_id', $tenant->id)
            ->each(fn (User $user) => $user->notify(new SupportTicketActivity(
                $ticket,
                "Neue Support-Anfrage von {$customer->name}: {$ticket->subject}",
            )));

        return $ticket;
    }

    protected function addReplyToTicket(
        Tenant $tenant,
        SupportTicket $ticket,
        Customer $customer,
        string $body,
        array $attachments,
        string $attachmentsDir,
        string $messageId
    ): void {
        $savedAttachments = $this->saveAttachments($tenant, $attachments, $attachmentsDir);

        SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'customer_id' => $customer->id,
            'message' => $body,
            'attachments' => $savedAttachments ?: null,
            'email_message_id' => $messageId ?: null,
        ]);

        if ($ticket->status === 'closed') {
            $ticket->update(['status' => 'open']);
        } elseif ($ticket->status === 'open') {
            $ticket->update(['status' => 'in_progress']);
        }
    }

    protected function saveAttachments(Tenant $tenant, array $attachments, string $basePath): array
    {
        $saved = [];

        foreach ($attachments as $attachment) {
            if (empty($attachment->filePath) || ! file_exists($attachment->filePath)) {
                continue;
            }

            $filename = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '_', $attachment->name);
            $relativePath = 'tenant_'.$tenant->id.'/support_attachments/'.$filename;

            $fullDest = storage_path('app/'.$relativePath);
            if (! is_dir(dirname($fullDest))) {
                mkdir(dirname($fullDest), 0755, true);
            }

            copy($attachment->filePath, $fullDest);

            $saved[] = [
                'name' => $attachment->name,
                'path' => $relativePath,
                'size' => filesize($fullDest),
                'mime' => mime_content_type($fullDest) ?: 'application/octet-stream',
            ];
        }

        return $saved;
    }

    protected function cleanBody(string $text): string
    {
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }
}
