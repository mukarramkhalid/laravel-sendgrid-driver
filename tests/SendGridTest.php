<?php

declare(strict_types=1);

use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Messages\MailMessage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sichikawa\LaravelSendgridDriver\SendGrid;
use Sichikawa\LaravelSendgridDriver\Transport\SendgridTransport;
use Symfony\Component\Mime\Email;

class SendGridTest extends TestCase
{
    use SendGrid;

    const PARAMS = [
        'personalizations' => [
            [
                'to' => [
                    'email' => 'foo@sink.sendgrid.net',
                    'name' => 'foo',
                ],
            ],
        ],
    ];

    const STR_PARAMS = '{"personalizations":[{"to":{"email":"foo@sink.sendgrid.net","name":"foo"}}]}';

    /**
     * @return array<string, array{array<string, mixed>|string, string}>
     */
    public static function providerTestSgEncode(): array
    {
        return [
            'array' => [self::PARAMS, self::STR_PARAMS],
            'string' => [self::STR_PARAMS, self::STR_PARAMS],
        ];
    }

    /**
     * @param  array<string, mixed>|string  $params
     */
    #[DataProvider('providerTestSgEncode')]
    public function testSgEncode(array|string $params, string $expected): void
    {
        $result = self::sgEncode($params);
        self::assertSame($expected, $result);
    }

    /**
     * @return array<string, array{string|array<string, mixed>, array<string, mixed>}>
     */
    public static function providerTestSgDecode(): array
    {
        return [
            'string' => [self::STR_PARAMS, self::PARAMS],
            'array' => [self::PARAMS, self::PARAMS],
        ];
    }

    /**
     * @param  string|array<string, mixed>  $str
     * @param  array<string, mixed>  $expected
     */
    #[DataProvider('providerTestSgDecode')]
    public function testSgDecode(string|array $str, array $expected): void
    {
        $result = self::sgDecode($str);
        self::assertSame($expected, $result);
    }

    public function testSendgridUsesMailerSetOnMailable(): void
    {
        $mailable = new class extends Mailable
        {
            use SendGrid;
        };

        $mailable->mailer('sendgrid')->sendgrid(self::PARAMS);

        self::assertSame(self::STR_PARAMS, $this->embeddedParams($mailable->callbacks));
    }

    public function testSendgridUsesMailerSetOnMailMessage(): void
    {
        $message = new class extends MailMessage
        {
            use SendGrid;
        };

        $message->mailer('sendgrid');
        $message->sendgrid(self::PARAMS);

        self::assertSame(self::STR_PARAMS, $this->embeddedParams($message->callbacks));
    }

    public function testSendgridIsSkippedWhenMailableUsesAnotherMailer(): void
    {
        $mailable = new class extends Mailable
        {
            use SendGrid;
        };

        $mailable->mailer('ses')->sendgrid(self::PARAMS);

        self::assertSame([], $mailable->callbacks);
    }

    /**
     * @param  array<int, callable(Email): mixed>  $callbacks
     */
    private function embeddedParams(array $callbacks): ?string
    {
        $email = new Email;
        foreach ($callbacks as $callback) {
            $callback($email);
        }

        foreach ($email->getAttachments() as $attachment) {
            if ($attachment->getPreparedHeaders()->getHeaderParameter('Content-Disposition', 'filename') === SendgridTransport::REQUEST_BODY_PARAMETER) {
                return $attachment->getBody();
            }
        }

        return null;
    }
}
