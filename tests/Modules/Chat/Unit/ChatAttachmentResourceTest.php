<?php

namespace Tests\Modules\Chat\Unit;

use App\Modules\Chat\Presentation\Http\Resources\AttachmentResource;
use App\Modules\Chat\Presentation\Http\Resources\MessageResource;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

final class ChatAttachmentResourceTest extends TestCase
{
    public function test_upload_snapshot_exposes_canonical_and_legacy_attachment_ids(): void
    {
        $resource = new AttachmentResource([
            'attachment_id' => 'attachment-1',
            'file_id' => 42,
            'kind' => 'image',
            'name' => 'proof.png',
            'mime_type' => 'image/png',
            'size_bytes' => 1024,
            'checksum' => 'internal-checksum',
        ]);

        $data = $resource->toArray(Request::create('/api/chat/attachments'));

        self::assertSame('attachment-1', $data['id']);
        self::assertSame('attachment-1', $data['attachment_id']);
        self::assertSame(42, $data['file_id']);
        self::assertArrayNotHasKey('checksum', $data);
    }

    public function test_message_resource_normalizes_embedded_attachment_ids(): void
    {
        $resource = new MessageResource([
            '_id' => 'message-1',
            'status' => 'sent',
            'attachments' => [[
                'attachment_id' => 'attachment-1',
                'file_id' => 42,
                'name' => 'document.pdf',
                'mime_type' => 'application/pdf',
            ]],
        ]);

        $data = $resource->toArray(Request::create('/api/chat/conversations/1/messages'));

        self::assertSame('attachment-1', $data['attachments'][0]['id']);
        self::assertSame('attachment-1', $data['attachments'][0]['attachment_id']);
    }
}
