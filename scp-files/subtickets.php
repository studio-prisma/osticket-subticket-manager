<?php
/**
 * Subticket Manager - Overview Page
 *
 * Shows the parent-child ticket relationships the current agent may see.
 * Children the agent cannot view are left out, parents the agent cannot
 * view are redacted - the same rule as the ticket-view panel.
 */

require('staff.inc.php');

// Check staff permissions
if (!$thisstaff || !$thisstaff->isStaff()) {
    Http::response(403, 'Access Denied');
    exit;
}

// Without the plugin's classes there is no access check: show nothing.
if (!class_exists('\SubticketManager\UI\OverviewFilter')) {
    Http::response(503, 'Subticket Manager is not loaded');
    exit;
}

$overviewFilter = new \SubticketManager\UI\OverviewFilter(
    new \SubticketManager\Security\TicketAccessGuard()
);

// Page title
$nav->setTabActive('tickets');
$ost->addExtraHeader('<style>
.msg_info {
    background: #d9edf7;
    border: 1px solid #bce8f1;
    color: #31708f;
    padding: 10px;
    margin: 10px 0 20px 0;
    border-radius: 4px;
}
table.list {
    width: 100%;
    background: #fff;
}
table.list thead tr {
    background-color: #f5f5f5;
    border-bottom: 2px solid #ddd;
}
table.list th {
    font-weight: bold;
    padding: 8px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}
table.list td {
    padding: 8px;
    border-bottom: 1px solid #eee;
    vertical-align: top;
}
table.list tbody tr:hover {
    background-color: #f9f9f9;
}
</style>');

// Render with admin header
include(STAFFINC_DIR . 'header.inc.php');
?>

<div id="subticket-admin-page">
    <h1>Ticket Hierarchies</h1>

    <p style="margin-bottom: 20px; color: #666;">
        Overview of the parent-child relationships of the tickets you can access.
    </p>

    <?php
    // Fetch linked tickets the agent sees in ticket lists. The rule is part of
    // the query, so the limit counts tickets the agent may see.
    $tickets = Ticket::objects()
        ->filter(array('ticket_pid__gt' => 0))
        ->filter($thisstaff->getTicketsVisibility())
        ->distinct('ticket_id')
        ->order_by('ticket_pid', 'created')
        ->limit(100);

    $rows = array();
    foreach ($tickets as $ticket) {
        $rows[] = array(
            'ticket_id' => $ticket->getId(),
            'ticket_pid' => $ticket->getPid(),
            'number' => $ticket->getNumber(),
            'subject' => $ticket->getSubject(),
            'status' => $ticket->getStatus()->getName(),
            'created' => $ticket->getCreateDate(),
        );
    }

    // Only children the agent may open, grouped by parent
    $subtickets = $overviewFilter->visibleChildren($rows);

    // Parent ticket info, null without access
    $parents = array();
    foreach (array_keys($subtickets) as $parentId) {
        $ticket = $overviewFilter->showParent($parentId) ? Ticket::lookup($parentId) : null;
        $parents[$parentId] = $ticket ? array(
            'number' => $ticket->getNumber(),
            'subject' => $ticket->getSubject(),
            'status' => $ticket->getStatus()->getName(),
        ) : null;
    }
    ?>

    <table class="list" border="0" cellspacing="1" cellpadding="2">
        <thead>
            <tr>
                <th width="10%">Parent ticket</th>
                <th width="20%">Subject</th>
                <th width="10%">Status</th>
                <th width="8%">Count</th>
                <th width="52%">Child tickets</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($subtickets)): ?>
            <tr>
                <td colspan="5" style="text-align: center; padding: 40px;">
                    <em>No ticket hierarchies found.</em>
                </td>
            </tr>
            <?php else: ?>
            <?php foreach ($subtickets as $parentId => $children):
                $parent = $parents[$parentId];
            ?>
            <tr>
                <?php if (!$parent): ?>
                <td colspan="3"><em>Parent ticket you cannot access</em></td>
                <?php else: ?>
                <td>
                    <a href="tickets.php?id=<?php echo (int)$parentId; ?>" target="_blank">
                        #<?php echo Format::htmlchars($parent['number']); ?>
                    </a>
                </td>
                <td><?php echo Format::htmlchars($parent['subject']); ?></td>
                <td><?php echo Format::htmlchars($parent['status']); ?></td>
                <?php endif; ?>
                <td style="text-align: center;"><strong><?php echo count($children); ?></strong></td>
                <td>
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach ($children as $child): ?>
                        <li>
                            <a href="tickets.php?id=<?php echo (int)$child['ticket_id']; ?>" target="_blank">
                                #<?php echo Format::htmlchars($child['number']); ?>
                            </a>
                            - <?php echo Format::htmlchars($child['subject']); ?>
                            (<?php echo Format::htmlchars($child['status']); ?>)
                            <em style="color: #666; font-size: 0.9em;"><?php echo Format::datetime($child['created']); ?></em>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
include(STAFFINC_DIR . 'footer.inc.php');
?>
