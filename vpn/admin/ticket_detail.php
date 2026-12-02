<?php
// admin/ticket_detail.php
require_once '../includes/db.php';

$active_page = 'tickets';
$header_title = 'Support Conversation';
$header_subtitle = 'Read and respond to customer technical issues';

include 'layout/header.php';

$admin_id = $_SESSION['admin_id'];
$ticket_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';

// 1. Fetch Ticket details with customer information
$stmt = $db->prepare("
    SELECT t.*, c.name as customer_name, c.phone as customer_phone 
    FROM vpn_support_tickets t 
    JOIN vpn_customers c ON t.customer_id = c.id 
    WHERE t.id = :id
");
$stmt->execute([':id' => $ticket_id]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    echo "
    <div class='table-container' style='text-align: center; padding: 4rem 1rem;'>
        <i class='fas fa-exclamation-triangle' style='font-size: 3rem; color: var(--danger); margin-bottom: 1.5rem;'></i>
        <h3 style='font-weight: 700; color: white; margin-bottom: 0.5rem;'>Ticket Not Found</h3>
        <p style='color: var(--text-muted);'>The support ticket you are looking for does not exist or you do not have administrative permission to view it.</p>
        <a href='tickets.php' class='btn btn-primary' style='display: inline-block; margin-top: 1.5rem; text-decoration: none;'>Back to Tickets Dashboard</a>
    </div>
    ";
    include 'layout/footer.php';
    exit;
}

$now = date('Y-m-d H:i:s');

// 2. Process Admin Reply Post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_reply'])) {
    $reply_msg = trim($_POST['message'] ?? '');

    if (empty($reply_msg)) {
        $error = 'Reply message cannot be empty.';
    } else {
        try {
            $db->beginTransaction();

            // Insert Message
            $stmt_msg = $db->prepare("INSERT INTO vpn_support_messages (ticket_id, sender_type, sender_id, message, created_at) VALUES (:ticket_id, 'admin', :sender_id, :message, :created_at)");
            $stmt_msg->execute([
                ':ticket_id' => $ticket_id,
                ':sender_id' => $admin_id,
                ':message' => $reply_msg,
                ':created_at' => $now
            ]);

            // Update ticket status to 'replied' and update time
            $stmt_ticket = $db->prepare("UPDATE vpn_support_tickets SET status = 'replied', updated_at = :updated_at WHERE id = :id");
            $stmt_ticket->execute([
                ':id' => $ticket_id,
                ':updated_at' => $now
            ]);

            $db->commit();
            header("Location: ticket_detail.php?id=" . $ticket_id . "&msg=Admin reply posted successfully!");
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Failed to post reply: ' . $e->getMessage();
        }
    }
}

// 3. Process Status Toggle Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status_action'])) {
    $target_status = $_POST['target_status'] ?? 'closed';
    try {
        $stmt_ticket = $db->prepare("UPDATE vpn_support_tickets SET status = :status, updated_at = :updated_at WHERE id = :id");
        $stmt_ticket->execute([
            ':id' => $ticket_id,
            ':status' => $target_status,
            ':updated_at' => $now
        ]);
        header("Location: ticket_detail.php?id=" . $ticket_id . "&msg=Support ticket status changed to " . ucfirst($target_status));
        exit;
    } catch (Exception $e) {
        $error = 'Failed to update ticket status: ' . $e->getMessage();
    }
}

// 4. Fetch Conversation Messages
$stmt_messages = $db->prepare("SELECT * FROM vpn_support_messages WHERE ticket_id = :ticket_id ORDER BY id ASC");
$stmt_messages->execute([':ticket_id' => $ticket_id]);
$messages = $stmt_messages->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    .ticket-header-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1.5rem;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        padding-bottom: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .badge {
        padding: 0.35rem 0.75rem;
        border-radius: 0.75rem;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        display: inline-block;
    }
    .badge-open {
        background: rgba(245, 158, 11, 0.1);
        color: #f59e0b;
        border: 1px solid rgba(245, 158, 11, 0.2);
    }
    .badge-replied {
        background: rgba(59, 130, 246, 0.1);
        color: #3b82f6;
        border: 1px solid rgba(59, 130, 246, 0.2);
    }
    .badge-closed {
        background: rgba(239, 68, 68, 0.1);
        color: #ef4444;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }

    /* Messaging Thread UI */
    .chat-box {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        background: rgba(15, 23, 42, 0.3);
        border: 1px solid rgba(255, 255, 255, 0.05);
        border-radius: 1.25rem;
        padding: 2rem;
        max-height: 500px;
        overflow-y: auto;
        margin-bottom: 2rem;
        scroll-behavior: smooth;
    }
    
    .chat-bubble-wrapper {
        display: flex;
        flex-direction: column;
        width: 100%;
    }
    
    .chat-bubble-wrapper.right {
        align-items: flex-end;
    }
    
    .chat-bubble-wrapper.left {
        align-items: flex-start;
    }
    
    .chat-bubble {
        max-width: 70%;
        padding: 1.1rem 1.4rem;
        border-radius: 1.25rem;
        font-size: 0.95rem;
        line-height: 1.5;
        white-space: pre-wrap;
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }
    
    .chat-bubble-wrapper.right .chat-bubble {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%);
        color: white;
        border-bottom-right-radius: 0.25rem;
    }
    
    .chat-bubble-wrapper.left .chat-bubble {
        background: rgba(255, 255, 255, 0.05);
        color: #f1f5f9;
        border: 1px solid rgba(255, 255, 255, 0.05);
        border-bottom-left-radius: 0.25rem;
    }
    
    .chat-meta {
        font-size: 0.75rem;
        color: var(--text-muted);
        margin-top: 0.4rem;
        font-weight: 500;
    }
    
    .chat-bubble-wrapper.left .chat-meta {
        margin-left: 0.25rem;
    }
    
    .chat-bubble-wrapper.right .chat-meta {
        margin-right: 0.25rem;
    }
</style>

<div style="margin-bottom: 1.5rem;">
    <a href="tickets.php" style="color: var(--text-muted); text-decoration: none; display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; transition: color 0.2s;" onmouseover="this.style.color='white'" onmouseout="this.style.color='var(--text-muted)'">
        <i class="fas fa-arrow-left"></i> Back to Tickets List
    </a>
</div>

<?php if (!empty($msg)): ?>
    <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid var(--accent); color: var(--accent); padding: 1.25rem; border-radius: 0.8rem; margin-bottom: 2rem; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-check-circle" style="font-size: 1.25rem;"></i>
        <span><?= htmlspecialchars($msg) ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); padding: 1.25rem; border-radius: 0.8rem; margin-bottom: 2rem; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-exclamation-circle" style="font-size: 1.25rem;"></i>
        <span><?= htmlspecialchars($error) ?></span>
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 0; padding: 2rem;">
    <!-- Ticket Header -->
    <div class="ticket-header-container">
        <div>
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <h2 style="font-size: 1.4rem; font-weight: 800; color: white;"><?= htmlspecialchars($ticket['subject']) ?></h2>
                <span class="badge <?= $ticket['status'] === 'open' ? 'badge-open' : ($ticket['status'] === 'replied' ? 'badge-replied' : 'badge-closed') ?>">
                    <?= ucfirst($ticket['status']) ?>
                </span>
            </div>
            
            <div style="display: flex; align-items: center; gap: 10px; margin-top: 10px; flex-wrap: wrap;">
                <div style="font-size: 0.85rem; color: var(--text-muted);">
                    Ticket: <strong style="color: var(--primary);">#<?= str_pad($ticket['id'], 5, '0', STR_PAD_LEFT) ?></strong>
                </div>
                <div style="color: rgba(255,255,255,0.1);">|</div>
                <div style="font-size: 0.85rem; color: var(--text-muted);">
                    Customer: <a href="customers.php" style="color: white; font-weight: 700; text-decoration: none; border-bottom: 1px dashed rgba(255,255,255,0.3);"><?= htmlspecialchars($ticket['customer_name']) ?></a> 
                    <span style="font-size: 0.8rem; color: var(--text-muted);"> (<?= htmlspecialchars($ticket['customer_phone']) ?>)</span>
                </div>
                <div style="color: rgba(255,255,255,0.1);">|</div>
                <div style="font-size: 0.85rem; color: var(--text-muted);">
                    Opened: <?= date('M d, Y H:i', strtotime($ticket['created_at'])) ?>
                </div>
            </div>
        </div>
        
        <div>
            <?php if ($ticket['status'] !== 'closed'): ?>
                <form method="POST" action="">
                    <input type="hidden" name="toggle_status_action" value="1">
                    <input type="hidden" name="target_status" value="closed">
                    <button type="submit" class="btn btn-outline" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.2); background: rgba(239, 68, 68, 0.05); padding: 0.6rem 1.25rem; font-size: 0.85rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fas fa-check-double"></i> Mark Resolved
                    </button>
                </form>
            <?php else: ?>
                <form method="POST" action="">
                    <input type="hidden" name="toggle_status_action" value="1">
                    <input type="hidden" name="target_status" value="open">
                    <button type="submit" class="btn btn-outline" style="color: #f59e0b; border-color: rgba(245, 158, 11, 0.2); background: rgba(245, 158, 11, 0.05); padding: 0.6rem 1.25rem; font-size: 0.85rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fas fa-envelope-open"></i> Re-open Ticket
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Chat Box -->
    <div class="chat-box" id="chatBox">
        <?php foreach ($messages as $m): 
            $isAdmin = ($m['sender_type'] === 'admin');
            $bubbleAlign = $isAdmin ? 'right' : 'left';
            $metaText = $isAdmin ? 'You (Support)' : htmlspecialchars($ticket['customer_name']);
            $timeText = date('M d - H:i', strtotime($m['created_at']));
        ?>
        <div class="chat-bubble-wrapper <?= $bubbleAlign ?>">
            <div class="chat-bubble">
                <?= htmlspecialchars($m['message']) ?>
            </div>
            <div class="chat-meta">
                <?php if ($isAdmin): ?>
                    <i class="fas fa-user-shield" style="color: var(--primary); font-size: 0.7rem; margin-right: 2px;"></i>
                <?php else: ?>
                    <i class="fas fa-user" style="color: #10b981; font-size: 0.7rem; margin-right: 2px;"></i>
                <?php endif; ?>
                <strong><?= $metaText ?></strong> • <span style="font-size: 0.7rem;"><?= $timeText ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Message Input / Reply Form -->
    <form method="POST" action="">
        <input type="hidden" name="post_reply" value="1">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label" style="font-weight: 700;">Reply to Customer</label>
            <textarea name="message" class="form-control" rows="4" placeholder="Type your response here..." style="resize: none; background: rgba(15, 23, 42, 0.5); border-color: rgba(255,255,255,0.08);" required></textarea>
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.25rem; flex-wrap: wrap; gap: 1rem;">
                <div style="font-size: 0.8rem; color: var(--text-muted);">
                    <?php if ($ticket['status'] === 'closed'): ?>
                        <span style="color: #ef4444; font-weight: 600;"><i class="fas fa-lock"></i> Ticket is CLOSED. Sending a reply will not automatically re-open it unless changed above.</span>
                    <?php else: ?>
                        <span style="color: #10b981; font-weight: 600;"><i class="fas fa-info-circle"></i> Replying will automatically change status to "Replied".</span>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 8px;">
                    <i class="fas fa-paper-plane"></i> Send Message
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    // Automatically scroll to the bottom of the chat box
    window.addEventListener('DOMContentLoaded', () => {
        const chatBox = document.getElementById('chatBox');
        if (chatBox) {
            chatBox.scrollTop = chatBox.scrollHeight;
        }
    });
</script>

<?php include 'layout/footer.php'; ?>
