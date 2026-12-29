<?php

declare(strict_types=1);

namespace Mstudio\ContaoRedaktion\EventListener;

use Contao\BackendUser;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * Sendet eine E-Mail-Benachrichtigung, wenn ein News-Beitrag im Contao-Backend gespeichert wird
 * (z. B. zum zeitnahen Korrekturlesen). Eigene Bearbeitungen (ignore_users) werden übersprungen.
 */
final class NewsNotificationListener
{
    /**
     * @param list<string> $ignoreUsers
     */
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly RequestStack $requestStack,
        private readonly Security $security,
        private readonly ?LoggerInterface $logger = null,
        private readonly bool $enabled = false,
        private readonly string $recipient = '',
        private readonly string $sender = '',
        private readonly bool $requireTeaser = true,
        private readonly array $ignoreUsers = ['mschnagl', 'm.engl', 'englm'],
    ) {
    }

    #[AsCallback(table: 'tl_news', target: 'config.onsubmit')]
    public function __invoke(DataContainer $dc): void
    {
        if (!$this->enabled) {
            return;
        }

        $recipients = array_values(array_filter(
            array_map('trim', explode(',', $this->recipient)),
            static fn (string $addr): bool => '' !== $addr
        ));

        if ([] === $recipients) {
            $this->logger?->warning('MSTUDiO NewsNotification: Kein Empfänger konfiguriert.');

            return;
        }

        $record = $dc->getCurrentRecord();
        if (null === $record || empty($record['id'])) {
            return;
        }

        if ($this->requireTeaser && '' === trim(strip_tags((string) ($record['teaser'] ?? '')))) {
            return;
        }

        $user = $this->security->getUser();
        $userLabel = 'Unbekannter Benutzer';

        if ($user instanceof BackendUser) {
            $ignored = array_map(static fn (string $u): string => mb_strtolower(trim($u)), $this->ignoreUsers);
            if (in_array(mb_strtolower((string) $user->username), $ignored, true)) {
                return;
            }

            $userLabel = sprintf('%s (%s)', (string) $user->name, (string) $user->username);
        }

        $request = $this->requestStack->getCurrentRequest();
        $host = $request?->getHost() ?? 'localhost';
        $schemeAndHost = $request?->getSchemeAndHttpHost() ?? ('https://' . $host);

        $sender = '' !== trim($this->sender) ? trim($this->sender) : ('no-reply@' . $host);
        $newsId = (int) $record['id'];
        $headline = trim((string) ($record['headline'] ?? '(ohne Überschrift)'));
        $alias = (string) ($record['alias'] ?? '');
        $status = !empty($record['published']) ? 'veröffentlicht' : 'Entwurf (nicht veröffentlicht)';

        $contentUrl = sprintf('%s/contao?do=news&table=tl_content&id=%d', $schemeAndHost, $newsId);
        $editUrl = sprintf('%s/contao?do=news&table=tl_news&id=%d&act=edit', $schemeAndHost, $newsId);

        $subject = sprintf('[%s] News gespeichert: %s', $host, $headline);

        $body = implode("\n", [
            'Im Contao-Backend wurde ein News-Beitrag gespeichert:',
            '',
            'Titel:    ' . $headline,
            'Status:   ' . $status,
            'Alias:    ' . $alias,
            'ID:       ' . $newsId,
            'Benutzer: ' . $userLabel,
            'Zeit:     ' . date('d.m.Y H:i'),
            '',
            'Direkt im Backend prüfen:',
            '- Inhaltselemente: ' . $contentUrl,
            '- Teaser & Daten:  ' . $editUrl,
        ]);

        $email = (new Email())
            ->from($sender)
            ->to(...$recipients)
            ->subject($subject)
            ->text($body);

        try {
            $this->mailer->send($email);
        } catch (Throwable $e) {
            $this->logger?->error(sprintf('MSTUDiO NewsNotification: Versand fehlgeschlagen – %s', $e->getMessage()));
        }
    }
}
