<?php

namespace JeffersonGoncalves\ServiceDesk\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use JeffersonGoncalves\ServiceDesk\Events\AttachmentAdded;
use JeffersonGoncalves\ServiceDesk\Events\AttachmentRemoved;
use JeffersonGoncalves\ServiceDesk\Exceptions\InvalidAttachmentException;
use JeffersonGoncalves\ServiceDesk\Models\Ticket;
use JeffersonGoncalves\ServiceDesk\Models\TicketAttachment;
use JeffersonGoncalves\ServiceDesk\Models\TicketComment;

class AttachmentService
{
    public function store(Ticket $ticket, UploadedFile $file, Model $uploadedBy, ?TicketComment $comment = null): TicketAttachment
    {
        $this->validate(
            (string) $file->getClientOriginalExtension(),
            (int) ceil(($file->getSize() ?: 0) / 1024)
        );

        $disk = config('service-desk.ticket.attachment_disk', 'local');
        $path = config('service-desk.ticket.attachment_path', 'service-desk/attachments');

        $filePath = $file->store(
            $path.'/'.$ticket->uuid,
            $disk
        );

        $attachment = TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'comment_id' => $comment?->id,
            'uploaded_by_type' => $uploadedBy->getMorphClass(),
            'uploaded_by_id' => $uploadedBy->getKey(),
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'disk' => $disk,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);

        event(new AttachmentAdded($ticket, $attachment));

        return $attachment;
    }

    public function storeFromPath(Ticket $ticket, string $filePath, string $fileName, string $mimeType, int $fileSize, Model $uploadedBy, ?TicketComment $comment = null): TicketAttachment
    {
        $this->validate(
            (string) pathinfo($fileName, PATHINFO_EXTENSION),
            (int) ceil($fileSize / 1024)
        );

        $disk = config('service-desk.ticket.attachment_disk', 'local');
        $storagePath = config('service-desk.ticket.attachment_path', 'service-desk/attachments');

        $destination = $storagePath.'/'.$ticket->uuid.'/'.basename($filePath);
        $contents = file_get_contents($filePath);

        if ($contents === false) {
            throw new \RuntimeException("Unable to read file contents from [{$filePath}].");
        }

        Storage::disk($disk)->put($destination, $contents);

        $attachment = TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'comment_id' => $comment?->id,
            'uploaded_by_type' => $uploadedBy->getMorphClass(),
            'uploaded_by_id' => $uploadedBy->getKey(),
            'file_name' => $fileName,
            'file_path' => $destination,
            'disk' => $disk,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ]);

        event(new AttachmentAdded($ticket, $attachment));

        return $attachment;
    }

    /**
     * Stores an attachment from raw bytes already in memory -- for the API
     * transport, which receives a satellite's file as base64 in a JSON
     * payload rather than as an uploaded file or a local path.
     *
     * The file name is untrusted: only its last segment is kept for display,
     * and the stored file gets a generated name, as in store().
     */
    public function storeFromContents(Ticket $ticket, string $contents, string $fileName, string $mimeType, Model $uploadedBy, ?TicketComment $comment = null): TicketAttachment
    {
        // Not basename(): on Linux it keeps backslashes, which Flysystem then treats as separators.
        $fileName = Str::afterLast(str_replace('\\', '/', $fileName), '/');
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);

        $this->validate($extension, (int) ceil(strlen($contents) / 1024));

        $disk = config('service-desk.ticket.attachment_disk', 'local');
        $storagePath = config('service-desk.ticket.attachment_path', 'service-desk/attachments');
        $destination = $storagePath.'/'.$ticket->uuid.'/'.Str::random(40).($extension === '' ? '' : '.'.$extension);

        Storage::disk($disk)->put($destination, $contents);

        $attachment = TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'comment_id' => $comment?->id,
            'uploaded_by_type' => $uploadedBy->getMorphClass(),
            'uploaded_by_id' => $uploadedBy->getKey(),
            'file_name' => $fileName,
            'file_path' => $destination,
            'disk' => $disk,
            'mime_type' => $mimeType,
            'file_size' => strlen($contents),
        ]);

        event(new AttachmentAdded($ticket, $attachment));

        return $attachment;
    }

    public function delete(TicketAttachment $attachment, ?Model $removedBy = null): bool
    {
        Storage::disk($attachment->disk)->delete($attachment->file_path);

        $ticket = $attachment->ticket;

        event(new AttachmentRemoved($ticket, $attachment, $removedBy));

        return (bool) $attachment->delete();
    }

    /**
     * Validate an attachment's extension and size against the configured limits.
     *
     * @throws InvalidAttachmentException
     */
    public function validate(string $extension, int $sizeInKb): void
    {
        $allowed = config('service-desk.ticket.allowed_extensions', []);

        if (! empty($allowed) && ! $this->isAllowedExtension($extension)) {
            throw InvalidAttachmentException::disallowedExtension($extension);
        }

        if (! $this->isWithinSizeLimit($sizeInKb)) {
            throw InvalidAttachmentException::fileTooLarge(
                $sizeInKb,
                (int) config('service-desk.ticket.max_file_size', 10240)
            );
        }
    }

    public function isAllowedExtension(string $extension): bool
    {
        $allowed = config('service-desk.ticket.allowed_extensions', []);

        return in_array(strtolower($extension), $allowed);
    }

    public function isWithinSizeLimit(int $sizeInKb): bool
    {
        $maxSize = config('service-desk.ticket.max_file_size', 10240);

        return $sizeInKb <= $maxSize;
    }
}
