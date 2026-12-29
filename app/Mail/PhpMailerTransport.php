<?php

namespace App\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;

class PhpMailerTransport extends AbstractTransport
{
    public function __construct(private readonly array $config)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = $message->getOriginalMessage();

        if (! $email instanceof Email) {
            throw new RuntimeException('PHPMailer can only send structured email messages.');
        }

        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = (string) ($this->config['host'] ?? '127.0.0.1');
        $mailer->Port = (int) ($this->config['port'] ?? 587);
        $mailer->SMTPAuth = filled($this->config['username'] ?? null);
        $mailer->Username = (string) ($this->config['username'] ?? '');
        $mailer->Password = (string) ($this->config['password'] ?? '');
        $mailer->Timeout = (int) ($this->config['timeout'] ?? 30);
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->isHTML($email->getHtmlBody() !== null);

        $scheme = strtolower((string) ($this->config['scheme'] ?? ''));
        if (in_array($scheme, ['tls', 'starttls'], true)) {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif (in_array($scheme, ['ssl', 'smtps'], true)) {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        }

        foreach ($email->getFrom() as $address) {
            $mailer->setFrom($address->getAddress(), $address->getName());
        }

        foreach ($email->getTo() as $address) {
            $mailer->addAddress($address->getAddress(), $address->getName());
        }

        foreach ($email->getCc() as $address) {
            $mailer->addCC($address->getAddress(), $address->getName());
        }

        foreach ($email->getBcc() as $address) {
            $mailer->addBCC($address->getAddress(), $address->getName());
        }

        foreach ($email->getReplyTo() as $address) {
            $mailer->addReplyTo($address->getAddress(), $address->getName());
        }

        $mailer->Subject = (string) $email->getSubject();
        $mailer->Body = (string) ($email->getHtmlBody() ?? $email->getTextBody() ?? '');
        $mailer->AltBody = (string) ($email->getTextBody() ?? '');

        foreach ($email->getAttachments() as $attachment) {
            $content = $attachment->bodyToString();
            $name = $attachment->getFilename() ?? 'attachment';

            if ($attachment->getDisposition() === 'inline' && $attachment->hasContentId()) {
                $mailer->addStringEmbeddedImage($content, $attachment->getContentId(), $name, PHPMailer::ENCODING_BASE64, $attachment->getContentType());
            } else {
                $mailer->addStringAttachment($content, $name, PHPMailer::ENCODING_BASE64, $attachment->getContentType());
            }
        }

        if (! $mailer->send()) {
            throw new RuntimeException('PHPMailer could not send the message: '.$mailer->ErrorInfo);
        }
    }

    public function __toString(): string
    {
        return 'phpmailer';
    }
}
