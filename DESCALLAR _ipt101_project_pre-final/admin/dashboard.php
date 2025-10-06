<?php
session_start();
include '../includes/db.php';
$messages = include '../languages/en.php';

// Check if user is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

// Fetch messages
$sql = "SELECT * FROM email ORDER BY sent_at DESC";
$result = $conn->query($sql);

// Get stats for dashboard
$total_messages = $conn->query("SELECT COUNT(*) as total FROM email")->fetch_assoc()['total'];
$today_messages = $conn->query("SELECT COUNT(*) as today FROM email WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['today'];


// Delete message
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM email WHERE id = $delete_id");
    echo "<script>alert('Message deleted successfully!'); window.location='dashboard.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | Message Center</title>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    /* ---------- GLOBAL STYLES ---------- */
    :root {
      --primary: #6366f1;
      --primary-dark: #4f46e5;
      --secondary: #f8fafc;
      --accent: #10b981;
      --danger: #ef4444;
      --warning: #f59e0b;
      --dark: #1e293b;
      --light: #f8fafc;
      --gray: #64748b;
      --border: #e2e8f0;
      --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
      --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
      background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
      color: var(--dark);
      line-height: 1.6;
      min-height: 100vh;
    }

    /* ---------- LAYOUT ---------- */
    .dashboard-container {
      display: flex;
      min-height: 100vh;
    }

    /* ---------- SIDEBAR ---------- */
    .sidebar {
      width: 280px;
      background: linear-gradient(180deg, var(--dark) 0%, #0f172a 100%);
      color: white;
      padding: 0;
      position: fixed;
      top: 0;
      left: 0;
      bottom: 0;
      transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      z-index: 1000;
      box-shadow: var(--shadow-lg);
    }

    .sidebar-header {
      padding: 30px 25px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      background: rgba(255, 255, 255, 0.05);
    }

    .sidebar-header h2 {
      font-size: 1.5rem;
      font-weight: 700;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .sidebar-header h2 i {
      color: var(--accent);
    }

    .admin-info {
      margin-top: 15px;
      padding: 12px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 10px;
      font-size: 0.9rem;
    }

    .admin-info .admin-name {
      font-weight: 600;
      color: var(--accent);
    }

    .nav-links {
      padding: 25px 0;
    }

    .nav-links a {
      display: flex;
      align-items: center;
      gap: 15px;
      text-decoration: none;
      color: #cbd5e1;
      padding: 15px 25px;
      transition: all 0.3s ease;
      border-left: 4px solid transparent;
      font-weight: 500;
    }

    .nav-links a:hover {
      background: rgba(255, 255, 255, 0.1);
      color: white;
      border-left-color: var(--accent);
    }

    .nav-links a.active {
      background: rgba(99, 102, 241, 0.2);
      color: white;
      border-left-color: var(--primary);
    }

    .nav-links a i {
      width: 20px;
      text-align: center;
      font-size: 1.1rem;
    }

    /* ---------- MAIN CONTENT ---------- */
    .main-content {
      flex: 1;
      margin-left: 280px;
      padding: 30px;
      transition: margin-left 0.3s ease;
    }

    .sidebar.collapsed + .main-content {
      margin-left: 80px;
    }

    /* ---------- HEADER ---------- */
    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
      padding-bottom: 20px;
      border-bottom: 2px solid var(--border);
    }

    .header h1 {
      font-size: 2.25rem;
      font-weight: 800;
      background: linear-gradient(135deg, var(--primary), var(--accent));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .header-actions {
      display: flex;
      gap: 15px;
      align-items: center;
    }

    /* ---------- STATS CARDS ---------- */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .stat-card {
      background: white;
      padding: 25px;
      border-radius: 16px;
      box-shadow: var(--shadow);
      border-left: 5px solid var(--primary);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow-lg);
    }

    .stat-card.unread {
      border-left-color: var(--warning);
    }

    .stat-card.today {
      border-left-color: var(--accent);
    }

    .stat-card.total {
      border-left-color: var(--primary);
    }

    .stat-icon {
      width: 50px;
      height: 50px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      margin-bottom: 15px;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: white;
    }

    .stat-card.unread .stat-icon {
      background: linear-gradient(135deg, var(--warning), #d97706);
    }

    .stat-card.today .stat-icon {
      background: linear-gradient(135deg, var(--accent), #059669);
    }

    .stat-card.total .stat-icon {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    }

    .stat-number {
      font-size: 2rem;
      font-weight: 800;
      color: var(--dark);
      margin-bottom: 5px;
    }

    .stat-label {
      color: var(--gray);
      font-weight: 500;
    }

    /* ---------- TABLE STYLES ---------- */
    .table-container {
      background: white;
      border-radius: 16px;
      box-shadow: var(--shadow);
      overflow: hidden;
      margin-top: 20px;
    }

    .table-header {
      padding: 25px;
      border-bottom: 1px solid var(--border);
      display: flex;
      justify-content: between;
      align-items: center;
    }

    .table-header h3 {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--dark);
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    table th {
      background: #f8fafc;
      padding: 18px 20px;
      text-align: left;
      font-weight: 600;
      color: var(--dark);
      border-bottom: 2px solid var(--border);
      text-transform: uppercase;
      font-size: 0.85rem;
      letter-spacing: 0.5px;
    }

    table td {
      padding: 18px 20px;
      border-bottom: 1px solid var(--border);
      vertical-align: top;
    }

    table tr {
      transition: background-color 0.2s ease;
    }

    table tr:hover {
      background: #f8fafc;
    }

    table tr:last-child td {
      border-bottom: none;
    }

    /* ---------- ACTION BUTTONS ---------- */
    .actions {
      display: flex;
      gap: 8px;
    }

    .action-btn {
      border: none;
      cursor: pointer;
      padding: 10px;
      border-radius: 10px;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.9rem;
    }

    .view-btn {
      background: var(--primary);
      color: white;
    }

    .view-btn:hover {
      background: var(--primary-dark);
      transform: scale(1.05);
    }

    .delete-btn {
      background: var(--danger);
      color: white;
    }

    .delete-btn:hover {
      background: #dc2626;
      transform: scale(1.05);
    }

    /* ---------- MODAL STYLES ---------- */
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      backdrop-filter: blur(5px);
      z-index: 2000;
      align-items: center;
      justify-content: center;
    }

    .modal-content {
      background: white;
      border-radius: 20px;
      padding: 30px;
      max-width: 600px;
      width: 90%;
      max-height: 80vh;
      overflow-y: auto;
      box-shadow: var(--shadow-lg);
      animation: modalSlideIn 0.3s ease;
    }

    @keyframes modalSlideIn {
      from {
        opacity: 0;
        transform: translateY(-50px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .modal-header {
      display: flex;
      justify-content: between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 15px;
      border-bottom: 2px solid var(--border);
    }

    .modal-header h3 {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--dark);
    }

    .close-modal {
      background: none;
      border: none;
      font-size: 1.5rem;
      cursor: pointer;
      color: var(--gray);
      padding: 5px;
    }

    .close-modal:hover {
      color: var(--danger);
    }

    .message-detail {
      margin-bottom: 15px;
    }

    .message-detail label {
      font-weight: 600;
      color: var(--dark);
      display: block;
      margin-bottom: 5px;
    }

    .message-detail .value {
      background: #f8fafc;
      padding: 12px;
      border-radius: 8px;
      border-left: 4px solid var(--primary);
    }

    /* ---------- TOGGLE BUTTON ---------- */
    .toggle-sidebar {
      display: none;
      background: var(--primary);
      color: white;
      border: none;
      padding: 12px;
      border-radius: 10px;
      cursor: pointer;
      font-size: 1.2rem;
      transition: all 0.3s ease;
    }

    .toggle-sidebar:hover {
      background: var(--primary-dark);
      transform: scale(1.05);
    }

    /* ---------- RESPONSIVE DESIGN ---------- */
    @media (max-width: 1024px) {
      .sidebar {
        width: 250px;
      }
      .main-content {
        margin-left: 250px;
        padding: 20px;
      }
    }

    @media (max-width: 768px) {
      .toggle-sidebar {
        display: block;
      }

      .sidebar {
        transform: translateX(-100%);
      }

      .sidebar.active {
        transform: translateX(0);
      }

      .main-content {
        margin-left: 0;
        padding: 15px;
      }

      .stats-grid {
        grid-template-columns: 1fr;
      }

      .header {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
      }

      .header h1 {
        font-size: 1.75rem;
      }

      table {
        font-size: 0.9rem;
      }

      table th, table td {
        padding: 12px 8px;
      }
    }

    @media (max-width: 480px) {
      .main-content {
        padding: 10px;
      }

      .stat-card {
        padding: 20px;
      }

      .table-header {
        padding: 15px;
      }

      .actions {
        flex-direction: column;
        gap: 5px;
      }

      .action-btn {
        padding: 8px;
      }
    }
  </style>
</head>
<body>
  <div class="dashboard-container">
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
      <div class="sidebar-header">
        <h2><i class="fas fa-shield-alt"></i> Admin Panel</h2>
        <div class="admin-info">
          <div class="admin-name"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></div>
          <div>Last login: <?= date('M j, Y g:i A'); ?></div>
        </div>
      </div>
      
      <div class="nav-links">
        <a href="dashboard.php" class="active">
          <i class="fas fa-envelope"></i>
          <span>Messages</span>
          <?php if(1 > 0): ?>
            <span class="badge">0</span>
          <?php endif; ?>
        </a>
        <a href="../index.php">
          <i class="fas fa-home"></i>
          <span>Back to Website</span>
        </a>
        <a href="logout.php">
          <i class="fas fa-sign-out-alt"></i>
          <span>Logout</span>
        </a>
      </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
      <div class="header">
        <div>
          <h1>Message Center</h1>
          <p>Manage and review all incoming messages</p>
        </div>
        <div class="header-actions">
          <button class="toggle-sidebar" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
          </button>
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="stats-grid">
        <div class="stat-card total">
          <div class="stat-icon">
            <i class="fas fa-envelope-open-text"></i>
          </div>
          <div class="stat-number"><?= $total_messages; ?></div>
          <div class="stat-label">Total Messages</div>
        </div>
        
        <div class="stat-card today">
          <div class="stat-icon">
            <i class="fas fa-calendar-day"></i>
          </div>
          <div class="stat-number"><?= $today_messages; ?></div>
          <div class="stat-label">Today's Messages</div>
        </div>
        
        <div class="stat-card unread">
          <div class="stat-icon">
            <i class="fas fa-envelope"></i>
          </div>
          <div class="stat-number">0</div>
          <div class="stat-label">Unread Messages</div>
        </div>
      </div>

      <!-- Messages Table -->
      <div class="table-container">
        <div class="table-header">
          <h3>Recent Messages</h3>
        </div>
        
        <table>
          <thead>
            <tr>
              <th>From</th>
              <th>Subject</th>
              <th>Message Preview</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td>
                  <strong><?= htmlspecialchars($row['recipient_email']); ?></strong>
                </td>
                <td><?= htmlspecialchars($row['subject']); ?></td>
                <td><?= htmlspecialchars(substr($row['messages'], 0, 50)); ?>...</td>
                <td>
                  <small><?= date('M j, Y', strtotime($row['created_at'])); ?></small>
                  <br>
                  <small class="text-muted"><?= date('g:i A', strtotime($row['created_at'])); ?></small>
                </td>
                <td class="actions">
                  <button class="action-btn view-btn" onclick="viewMessage(
                    '<?= htmlspecialchars($row['recipient_email']); ?>',
                    '<?= htmlspecialchars($row['subject']); ?>',
                    `<?= htmlspecialchars($row['messages']); ?>`,
                    '<?= htmlspecialchars($row['created_at']); ?>'
                  )">
                    <i class="fas fa-eye"></i>
                  </button>
                  
                  <a class="action-btn delete-btn" 
                     href="../delete_message.php?id=<?= $row['id']; ?>"
                     onclick="return confirm('Are you sure you want to delete this message?');">
                    <i class="fas fa-trash"></i>
                  </a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Message Detail Modal -->
  <div class="modal" id="messageModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Message Details</h3>
        <button class="close-modal" onclick="closeModal()">&times;</button>
      </div>
      <div id="modalBody">
        <!-- Dynamic content will be inserted here -->
      </div>
    </div>
  </div>

  <script>
    // Toggle sidebar for mobile
    function toggleSidebar() {
      document.getElementById('sidebar').classList.toggle('active');
    }

    // View message in modal
    function viewMessage(name, subject, message, date) {
      const modalBody = document.getElementById('modalBody');
      modalBody.innerHTML = `
        <div class="message-detail">
          <label>From:</label>
          <div class="value">${name}</div>
        </div>
        <div class="message-detail">
          <label>Subject:</label>
          <div class="value">${subject}</div>
        </div>
        <div class="message-detail">
          <label>Date:</label>
          <div class="value">${new Date(date).toLocaleString()}</div>
        </div>
        <div class="message-detail">
          <label>Message:</label>
          <div class="value" style="white-space: pre-wrap; background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #10b981;">${message}</div>
        </div>
      `;
      
      document.getElementById('messageModal').style.display = 'flex';
    }

    // Close modal
    function closeModal() {
      document.getElementById('messageModal').style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
      const modal = document.getElementById('messageModal');
      if (event.target === modal) {
        closeModal();
      }
    }

    // Auto-hide sidebar on mobile after navigation
    document.querySelectorAll('.nav-links a').forEach(link => {
      link.addEventListener('click', () => {
        if (window.innerWidth <= 768) {
          toggleSidebar();
        }
      });
    });
  </script>
</body>
</html>