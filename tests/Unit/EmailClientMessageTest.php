<?php

namespace Tests\Unit;

use App\Models\Email\EmailClientMessage;
use Tests\TestCase;

class EmailClientMessageTest extends TestCase
{
    public function test_it_decodes_mime_encoded_sender_names(): void
    {
        $message = new EmailClientMessage([
            'from_name' => '=?UTF-8?B?Q2luZXBsZXggRGV1dHNjaGxhbmQ=?=',
        ]);

        $this->assertSame('Cineplex Deutschland', $message->from_name);
    }
}
