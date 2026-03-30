<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Thin wrapper around PHPMailer.
 * 
 * In the real CDLI codebase, this would be replaced by CakePHP's
 * built-in Mailer transport — the queue logic stays the same either way.
 */
class EmailSender
{
    private array $smtpConfig;

    public function __construct()
    {
        $config = require __DIR__ . '/../config/config.php';
        $this->smtpConfig = $config['smtp'];
    }

    /**
     * Actually send an email via SMTP.
     * 
     * @throws Exception on failure
     */
    public function send(
        string $toAddress,
        ?string $toName,
        string $subject,
        string $bodyHtml,
        ?string $bodyText = null
    ): bool {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $this->smtpConfig['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->smtpConfig['username'];
            $mail->Password = $this->smtpConfig['password'];
            $mail->SMTPSecure = $this->smtpConfig['encryption'];
            $mail->Port = $this->smtpConfig['port'];

            $mail->setFrom(
                $this->smtpConfig['from_email'],
                $this->smtpConfig['from_name']
            );
            $mail->addAddress($toAddress, $toName ?? '');

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $bodyHtml;

            if ($bodyText) {
                $mail->AltBody = $bodyText;
            }

            $mail->send();
            return true;
        } catch (Exception $e) {
            // Re-throw so the worker can handle it
            throw new \RuntimeException(
                "SMTP send failed: " . $mail->ErrorInfo,
                0,
                $e
            );
        }
    }
}
