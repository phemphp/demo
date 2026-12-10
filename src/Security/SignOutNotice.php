<?php

namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

final class SignOutNotice
{
    // After the listener of Symfony that empties the session, which has the default priority.
    #[AsEventListener(priority: -16)]
    public function onLogout(LogoutEvent $event): void
    {
        $session = $event->getRequest()->getSession();

        // Phem shows a flash of the info type as a toast on the sign-in page.
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('info', 'You are signed out.');
        }
    }
}
