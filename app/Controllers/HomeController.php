<?php

declare(strict_types=1);

/**
 * Handles the home / dashboard overview page.
 */
class HomeController
{
    /** @var TicketRepository */
    private $tickets;

    public function __construct()
    {
        $this->tickets = new TicketRepository();
    }

    public function index(): void
    {
        if (!Auth::check()) {
            View::render('home/welcome', [
                'pageTitle' => 'Client Software Support Portal',
                'activeNav' => 'home',
            ]);
            return;
        }

        $ownerScope = Auth::isStaff() ? null : Auth::clientId();
        $stats = $this->tickets->getStatistics($ownerScope);
        $recentTickets = array_slice($this->tickets->filter('', '', '', $ownerScope), 0, 4);

        $pageTitle = 'My Support Dashboard';
        if (Auth::isAdmin()) {
            $pageTitle = 'Help Desk Administration Dashboard';
        } elseif (Auth::isTechnician()) {
            $pageTitle = 'Technician Support Dashboard';
        }

        View::render('home/index', [
            'pageTitle' => $pageTitle,
            'activeNav' => 'home',
            'stats' => $stats,
            'recentTickets' => $recentTickets,
        ]);
    }
}
