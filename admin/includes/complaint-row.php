<?php
// admin/includes/complaint-row.php - Reusable complaint row template

// Determine effective priority
$effective_priority = $comp['priority_override'] ?? $comp['computed_priority'] ?? $comp['category_priority'];
$is_ai_classified = !empty($comp['computed_priority']) && !empty($comp['priority_confidence']);
$is_overridden = !empty($comp['priority_override']);

// Determine row class
$row_class = '';
if ($comp['status'] === 'rejected') {
    $row_class = 'rejected';
} elseif (isset($comp['is_escalated']) && $comp['is_escalated']) {
    $row_class = 'escalated';
} else {
    $row_class = 'priority-' . $effective_priority;
}
?>

<tr class="<?php echo $row_class; ?>">
    <td class="text-center">
        #<?php echo str_pad($comp['id'], 5, '0', STR_PAD_LEFT); ?>
        <?php if (isset($comp['is_old']) && $comp['is_old']): ?>
            <span class="escalation-badge" title="Complaint is <?php echo round($comp['days_old']); ?> days old">7+ DAYS</span>
        <?php endif; ?>
        <?php if ($comp['assigned_to']): ?>
            <span class="forwarded-indicator" title="Forwarded to <?php echo htmlspecialchars($comp['assigned_to_name']); ?>">
                <span class="icon">↗</span> Forwarded
            </span>
        <?php endif; ?>
    </td>
    <td class="text-center"><?php echo htmlspecialchars($comp['user_name']); ?></td>
    <td class="text-center" title="<?php echo htmlspecialchars($comp['title']); ?>">
        <?php echo htmlspecialchars($comp['title']); ?>
        <?php if ($comp['assigned_to']): ?>
            <span class="assigned-to-info">
                → <?php echo htmlspecialchars($comp['assigned_to_name']); ?>
            </span>
        <?php endif; ?>
        <?php if ($comp['is_rejected'] && $comp['rejection_reason']): ?>
            <span class="rejection-info" title="<?php echo htmlspecialchars($comp['rejection_reason']); ?>">
                Reason: <?php echo htmlspecialchars(substr($comp['rejection_reason'], 0, 30)); ?>...
            </span>
        <?php endif; ?>
    </td>
    <td class="text-center"><?php echo htmlspecialchars($comp['category_name']); ?></td>
    <td class="text-center">
        <div class="priority-indicator">
            <?php if ($is_ai_classified): ?>
                <span class="computed-priority-badge computed-priority-<?php echo $comp['computed_priority']; ?>">
                    <?php echo strtoupper($comp['computed_priority']); ?>
                </span>
                <span class="confidence-indicator">
                    <?php echo round($comp['priority_confidence'] * 100); ?>%
                </span>
                <span class="ai-badge" title="AI Classified">AI</span>
                <?php if ($is_overridden): ?>
                    <span class="override-indicator" title="<?php echo htmlspecialchars($comp['override_reason'] ?? 'Manual override'); ?>">
                        ↺ <?php echo strtoupper($comp['priority_override']); ?>
                    </span>
                <?php endif; ?>
            <?php else: ?>
                <span class="computed-priority-badge computed-priority-<?php echo $comp['category_priority']; ?>">
                    <?php echo strtoupper($comp['category_priority']); ?>
                </span>
                <span style="font-size: 0.65rem; color: #9ca3af;">Manual</span>
            <?php endif; ?>
        </div>
    </td>
    <td class="text-center">
        <span class="status-badge status-<?php echo $comp['status']; ?>">
            <?php echo $comp['status_display']; ?>
        </span>
    </td>
    <td class="text-center"><?php echo date('M d, Y', strtotime($comp['created_at'])); ?></td>
    <td class="text-center">
        <a href="view-complaint.php?id=<?php echo $comp['id']; ?>" class="btn-action">View</a>
    </td>
</tr>