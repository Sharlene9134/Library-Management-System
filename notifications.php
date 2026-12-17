<?php
// Ensure connection is available
if (!isset($conn)) {
    include 'conn.php';
}

// 1. Get the count of overdue books
$overdue_count_query = "
    SELECT COUNT(*) as count 
    FROM transaction 
    WHERE Status = 'Ongoing' AND Due_date < CURDATE()
";
$overdue_count_res = mysqli_query($conn, $overdue_count_query);
$overdue_count = mysqli_fetch_assoc($overdue_count_res)['count'] ?? 0;

// 2. Get the details of the overdue books (limit to 5 for the dropdown)
$overdue_details_query = "
    SELECT t.Transaction_ID, t.Due_date, b.Title, br.Name AS Borrower_Name
    FROM transaction t
    LEFT JOIN book b ON t.Book_ID = b.Book_ID
    LEFT JOIN borrower br ON t.Borrower_ID = br.Borrower_ID
    WHERE t.Status = 'Ongoing' AND t.Due_date < CURDATE()
    ORDER BY t.Due_date ASC
    LIMIT 5
";
$overdue_details_res = mysqli_query($conn, $overdue_details_query);
?>

<!-- Embedded CSS for Notifications -->
<style>
    .notification-container {
        position: relative;
        margin-left: auto;
        margin-right: 20px;
    }
    .notification-bell {
        background: transparent;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        position: relative;
        color: #fff;
        transition: transform 0.2s;
    }
    .notification-bell:hover {
        transform: scale(1.1);
    }
    .notification-badge {
        position: absolute;
        top: -5px;
        right: -8px;
        background-color: #dc2626;
        color: white;
        font-size: 0.7rem;
        font-weight: bold;
        padding: 2px 6px;
        border-radius: 50%;
        border: 2px solid #064e3b;
    }
    .notification-dropdown {
        display: none;
        position: absolute;
        top: 45px;
        right: 0;
        width: 340px;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        z-index: 1000;
        border: 1px solid #e5e7eb;
        overflow: hidden;
        text-align: left;
    }
    .notification-dropdown.show {
        display: block;
    }
    .notif-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 15px;
        background: #f9fafb;
        border-bottom: 1px solid #e5e7eb;
    }
    .notif-header h4 {
        margin: 0;
        color: #1f2a37;
        font-size: 0.95rem;
    }
    .notif-header span {
        font-size: 0.8rem;
        color: #dc2626;
        font-weight: bold;
    }
    .notif-body {
        max-height: 300px;
        overflow-y: auto;
    }
    .notif-item {
        display: block;
        padding: 12px 15px;
        text-decoration: none;
        border-bottom: 1px solid #f3f4f6;
        transition: background 0.2s;
        cursor: pointer;
        position: relative;
    }
    .notif-item:hover {
        background: #f9fafb;
    }
    /* NEW: unread highlight */
    .notif-item.unread {
        background: #e0f2fe; /* light blue */
        border-left: 4px solid #0284c7;
    }
    .notif-item.unread:hover {
        background: #bae6fd;
    }
    .notif-new-tag {
        display: inline-block;
        background: #0284c7;
        color: #fff;
        font-size: 0.65rem;
        font-weight: bold;
        padding: 2px 6px;
        border-radius: 4px;
        margin-left: 6px;
        vertical-align: middle;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .notif-title {
        font-weight: 600;
        color: #1f2a37;
        font-size: 0.9rem;
        margin-bottom: 4px;
    }
    .notif-desc {
        font-size: 0.8rem;
        color: #6b7280;
    }
    .notif-empty {
        padding: 20px;
        text-align: center;
        color: #6b7280;
        font-size: 0.9rem;
    }
    .notif-footer {
        text-align: center;
        padding: 10px;
        background: #f9fafb;
    }
    .notif-footer a {
        color: #0a6e52;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
    }
    .notif-footer a:hover {
        text-decoration: underline;
    }

    /* NEW: Popup modal */
    .notif-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.45);
        z-index: 2000;
        align-items: center;
        justify-content: center;
    }
    .notif-modal-overlay.show {
        display: flex;
    }
    .notif-modal {
        background: #fff;
        border-radius: 10px;
        width: 90%;
        max-width: 420px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.25);
        overflow: hidden;
        animation: notifFadeIn 0.2s ease-out;
    }
    @keyframes notifFadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .notif-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 14px 18px;
        background: #0a6e52;
        color: #fff;
    }
    .notif-modal-header h3 {
        margin: 0;
        font-size: 1rem;
    }
    .notif-modal-body {
        padding: 18px;
        color: #1f2a37;
        font-size: 0.92rem;
        line-height: 1.5;
    }
    .notif-modal-body .modal-row {
        margin-bottom: 10px;
    }
    .notif-modal-body .modal-label {
        font-size: 0.75rem;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }
    .notif-modal-body .modal-value {
        font-weight: 600;
        color: #1f2a37;
    }
    .notif-modal-footer {
        padding: 12px 18px;
        background: #f9fafb;
        text-align: right;
        border-top: 1px solid #e5e7eb;
    }
    .notif-modal-close {
        background: #0a6e52;
        color: #fff;
        border: none;
        padding: 8px 18px;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s;
    }
    .notif-modal-close:hover {
        background: #085a43;
    }
</style>

<!-- HTML for the Bell -->
<div class="notification-container">
    <button class="notification-bell" id="notifBell">
        🔔
        <?php if ($overdue_count > 0): ?>
            <span class="notification-badge" id="notifBadge"><?= $overdue_count ?></span>
        <?php endif; ?>
    </button>

    <div class="notification-dropdown" id="notifDropdown">
        <div class="notif-header">
            <h4>Overdue Books</h4>
            <span><?= $overdue_count ?> Total</span>
        </div>
        <div class="notif-body">
            <?php if ($overdue_count == 0): ?>
                <div class="notif-empty">No overdue books. Great job!</div>
            <?php else: ?>
                <?php while($row = mysqli_fetch_assoc($overdue_details_res)): ?>
                    <?php
                        // Determine if this notification is unread.
                        // We use localStorage on the client side keyed by Transaction_ID.
                        // By default, all items render as unread; JS will remove the
                        // unread state if it was already read in this browser.
                    ?>
                    <div class="notif-item unread"
                         data-id="<?= htmlspecialchars($row['Transaction_ID']) ?>"
                         data-title="<?= htmlspecialchars($row['Title']) ?>"
                         data-borrower="<?= htmlspecialchars($row['Borrower_Name']) ?>"
                         data-due="<?= htmlspecialchars($row['Due_date']) ?>">
                        <div class="notif-title">
                            <?= htmlspecialchars($row['Title']) ?>
                            <span class="notif-new-tag">New</span>
                        </div>
                        <div class="notif-desc">
                            <strong><?= htmlspecialchars($row['Borrower_Name']) ?></strong><br>
                            Due: <?= htmlspecialchars($row['Due_date']) ?>
                        </div>
                    </div>
                <?php endwhile; ?>
                <?php if ($overdue_count > 5): ?>
                    <div class="notif-footer">
                        <a href="reports.php?status=Ongoing">View all overdue</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- NEW: Notification Popup Modal -->
<div class="notif-modal-overlay" id="notifModalOverlay">
    <div class="notif-modal">
        <div class="notif-modal-header">
            <h3>📚 Overdue Book Notification</h3>
        </div>
        <div class="notif-modal-body" id="notifModalBody">
            <!-- Filled by JS -->
        </div>
        <div class="notif-modal-footer">
            <button class="notif-modal-close" id="notifModalClose">Close</button>
        </div>
    </div>
</div>

<!-- JavaScript to toggle the dropdown and handle notifications -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const bell = document.getElementById('notifBell');
        const dropdown = document.getElementById('notifDropdown');
        const modalOverlay = document.getElementById('notifModalOverlay');
        const modalBody = document.getElementById('notifModalBody');
        const modalClose = document.getElementById('notifModalClose');
        const STORAGE_KEY = 'read_notifications';

        // Helper: read the list of read notification IDs from localStorage
        function getReadIds() {
            try {
                return JSON.parse(localStorage.getItem(STORAGE_KEY)) || [];
            } catch (e) {
                return [];
            }
        }

        // Helper: save the list of read notification IDs
        function saveReadIds(ids) {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(ids));
        }

        // Recalculate the unread badge count based on items still marked .unread
        function updateBadge() {
            const badge = document.getElementById('notifBadge');
            const bell = document.getElementById('notifBell');
            const unreadItems = document.querySelectorAll('.notif-item.unread').length;

            if (badge) {
                if (unreadItems > 0) {
                    badge.textContent = unreadItems;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none'; // hide badge when 0
                }
            }
        }

        // On page load, hide the "New" tag / unread highlight for items
        // that were already read in this browser.
        const readIds = getReadIds();
        document.querySelectorAll('.notif-item').forEach(function(item) {
            const id = item.getAttribute('data-id');
            if (readIds.includes(id)) {
                item.classList.remove('unread');
                const tag = item.querySelector('.notif-new-tag');
                if (tag) tag.remove();
            }
        });

        updateBadge(); // Update badge count on load

        // Toggle dropdown
        if (bell && dropdown) {
            bell.addEventListener('click', function(e) {
                e.stopPropagation();
                dropdown.classList.toggle('show');
            });

            document.addEventListener('click', function(e) {
                if (!dropdown.contains(e.target) && e.target !== bell) {
                    dropdown.classList.remove('show');
                }
            });
        }

        // Handle clicking a notification item -> open popup
        document.querySelectorAll('.notif-item').forEach(function(item) {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const id = item.getAttribute('data-id');
                const title = item.getAttribute('data-title');
                const borrower = item.getAttribute('data-borrower');
                const due = item.getAttribute('data-due');

                // Build popup content
                modalBody.innerHTML =
                    '<div class="modal-row">' +
                        '<div class="modal-label">Book Title</div>' +
                        '<div class="modal-value">' + escapeHtml(title) + '</div>' +
                    '</div>' +
                    '<div class="modal-row">' +
                        '<div class="modal-label">Borrower</div>' +
                        '<div class="modal-value">' + escapeHtml(borrower) + '</div>' +
                    '</div>' +
                    '<div class="modal-row">' +
                        '<div class="modal-label">Due Date</div>' +
                        '<div class="modal-value">' + escapeHtml(due) + '</div>' +
                    '</div>' +
                    '<div class="modal-row">' +
                        '<div class="modal-label">Message</div>' +
                        '<div class="modal-value">This book is overdue. Please follow up with the borrower.</div>' +
                    '</div>';

                // Store the id so the Close button knows which item to mark read
                modalOverlay.setAttribute('data-current-id', id);

                // Show the modal
                modalOverlay.classList.add('show');

                // Close dropdown while modal is open
                dropdown.classList.remove('show');
            });
        });

        // Close the popup -> mark notification as read
        if (modalClose) {
            modalClose.addEventListener('click', function() {
                const id = modalOverlay.getAttribute('data-current-id');

                if (id) {
                    // Mark as read in localStorage
                    const ids = getReadIds();
                    if (!ids.includes(id)) {
                        ids.push(id);
                        saveReadIds(ids);
                    }

                    // Update the item in the list: remove highlight + "New" tag
                    const item = document.querySelector('.notif-item[data-id="' + id + '"]');
                    if (item) {
                        item.classList.remove('unread');
                        const tag = item.querySelector('.notif-new-tag');
                        if (tag) tag.remove();
                    }
                }

                // Hide modal
                modalOverlay.classList.remove('show');
                modalOverlay.removeAttribute('data-current-id');

                updateBadge(); // Update badge count after marking read
            });
        }

        // Close modal if clicking on the overlay (optional)
        if (modalOverlay) {
            modalOverlay.addEventListener('click', function(e) {
                if (e.target === modalOverlay) {
                    modalClose.click();
                }
            });
        }

        // Small helper to prevent HTML injection in the popup
        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    });
</script>