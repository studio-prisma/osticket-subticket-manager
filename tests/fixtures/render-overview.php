<?php
/**
 * Renders scp/subtickets.php for an agent with access to the departments
 * given as first argument, e.g. "1,2". Prints the HTML.
 *
 * The ticket query returns every linked ticket, whatever the filters say, so
 * the output shows what the page itself holds back.
 */

class Http
{
    public static function response($code, $message)
    {
        echo "$code $message";
        exit;
    }
}

class Format
{
    public static function htmlchars($text)
    {
        return htmlspecialchars((string)$text);
    }

    public static function datetime($time)
    {
        return $time;
    }
}

/**
 * Stands for the $nav and $ost objects of osTicket
 */
class Page
{
    public function __call($name, $arguments)
    {
    }
}

/**
 * Accepts every call of osTicket's query builder
 */
class LinkedTickets extends ArrayObject
{
    public function __call($name, $arguments)
    {
        return $this;
    }
}

class Ticket
{
    const PERM_LINK = 'ticket.link';

    /** @var array<int, Ticket> */
    public static $tickets = [];
    private $id;
    private $parent;
    private $dept;

    public function __construct($id, $parent, $dept)
    {
        $this->id = $id;
        $this->parent = $parent;
        $this->dept = $dept;
    }

    public static function lookup($id)
    {
        return self::$tickets[$id] ?? null;
    }

    public static function objects()
    {
        return new LinkedTickets(array_filter(self::$tickets, function ($ticket) {
            return $ticket->getPid() > 0;
        }));
    }

    public function checkStaffPerm($staff, $perm = null)
    {
        return $staff->canAccessDept(new Dept($this->dept));
    }

    public function getId()
    {
        return $this->id;
    }

    public function getPid()
    {
        return $this->parent;
    }

    public function getNumber()
    {
        return '10000' . $this->id;
    }

    public function getSubject()
    {
        return 'Subject ' . $this->id;
    }

    public function getStatus()
    {
        return new TicketStatus('Open');
    }

    public function getCreateDate()
    {
        return '2026-01-01 10:00:00';
    }
}

require dirname(__DIR__) . '/bootstrap.php';

// id => [parent, department]
foreach ([1 => [0, 1], 2 => [1, 1], 3 => [8, 1], 8 => [0, 2], 9 => [1, 2]] as $id => [$parent, $dept]) {
    Ticket::$tickets[$id] = new Ticket($id, $parent, $dept);
}

$GLOBALS['__test_staff_permission'] = true;
$thisstaff = new Staff(array_map('intval', explode(',', $argv[1])));
$nav = $ost = new Page();

// The page loads staff.inc.php of osTicket, scp/ has a replacement
define('STAFFINC_DIR', __DIR__ . '/scp/');
set_include_path(STAFFINC_DIR);
require dirname(__DIR__, 2) . '/scp-files/subtickets.php';
