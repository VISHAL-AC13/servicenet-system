<?php
include 'serviceconnection.php';

// Handle flash messages
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// Toggle verification
if (isset($_GET['verify']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $new_status = $_GET['verify'] === 'yes' ? 'yes' : 'no';
    $conn->query("UPDATE users SET verified = '$new_status' WHERE id = $id");
    $_SESSION['flash_message'] = [
        'type' => 'success',
        'message' => 'Provider verification status updated successfully'
    ];
    header("Location: admin_providers.php");
    exit;
}

// Delete provider
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM users WHERE id = $id AND user_type = 'provider'");
    $_SESSION['flash_message'] = [
        'type' => 'success',
        'message' => 'Provider deleted successfully'
    ];
    header("Location: admin_providers.php");
    exit;
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$where = "WHERE user_type = 'provider'";
if (!empty($search)) {
    $search_term = $conn->real_escape_string($search);
    $where .= " AND (name LIKE '%$search_term%' OR email LIKE '%$search_term%' OR phone LIKE '%$search_term%' OR skills LIKE '%$search_term%')";
}

// Pagination
$per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Get total count for pagination
$count_result = $conn->query("SELECT COUNT(*) as total FROM users $where");
$total_rows = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $per_page);

// Fetch providers with pagination
$sql = "SELECT id, name, email, phone, skills, verified, created_at FROM users $where ORDER BY created_at DESC LIMIT $per_page OFFSET $offset";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Service Providers</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4a6fa5;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --success-color: #2ecc71;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --border-radius: 6px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        body {
            background-color: #f5f7fa;
        }
        
        .card {
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border: none;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            border-radius: var(--border-radius) var(--border-radius) 0 0 !important;
        }
        
        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: var(--primary-color);
            color: white;
            border-bottom: none;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(74, 111, 165, 0.1);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.35em 0.65em;
        }
        
        .search-box {
            position: relative;
            max-width: 400px;
        }
        
        .search-box .form-control {
            padding-left: 2.5rem;
            border-radius: 50px;
        }
        
        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .pagination .page-link {
            color: var(--primary-color);
        }
        
        .flash-message {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            animation: slideIn 0.5s, fadeOut 0.5s 3s forwards;
            max-width: 350px;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes fadeOut {
            to {
                opacity: 0;
            }
        }
        
        .skills-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .skill-tag {
            background-color: #e9ecef;
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            font-size: 0.8rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #dee2e6;
        }
        
        .loading {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin-right: 0.5rem;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .action-buttons .btn {
            min-width: 80px;
        }
        
        @media (max-width: 768px) {
            .table-responsive {
                border: 1px solid #dee2e6;
                border-radius: var(--border-radius);
            }
            
            .action-buttons {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .action-buttons .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="h5 mb-0">
                            <i class="bi bi-people-fill me-2"></i>Service Providers
                        </h2>
                        <div class="d-flex gap-2">
                            <form method="get" class="search-box">
                                <i class="bi bi-search"></i>
                                <input type="text" name="search" class="form-control" placeholder="Search providers..." value="<?= htmlspecialchars($search) ?>">
                                <input type="hidden" name="page" value="1">
                            </form>
                            
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body p-0">
                        <?php if ($result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Contact</th>
                                            <th>Skills</th>
                                            <th>Status</th>
                                            <th>Applied On</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($row = $result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $row['id'] ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($row['name']) ?></strong>
                                                    <div class="text-muted small"><?= htmlspecialchars($row['email']) ?></div>
                                                </td>
                                                <td>
                                                    <?= htmlspecialchars($row['phone']) ?>
                                                    <?php if (!empty($row['phone'])): ?>
                                                        <div class="mt-1">
                                                            <a href="tel:<?= htmlspecialchars($row['phone']) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">
                                                                <i class="bi bi-telephone"></i> Call
                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="skills-list">
                                                        <?php 
                                                        $skills = explode(',', $row['skills']);
                                                        foreach ($skills as $skill): 
                                                            if (!empty(trim($skill))):
                                                        ?>
                                                            <span class="skill-tag"><?= htmlspecialchars(trim($skill)) ?></span>
                                                        <?php 
                                                            endif;
                                                        endforeach; 
                                                        ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($row['verified'] === 'yes'): ?>
                                                        <span class="badge bg-success">
                                                            <i class="bi bi-check-circle-fill"></i> Verified
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">
                                                            <i class="bi bi-hourglass-split"></i> Pending
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= date('d M Y', strtotime($row['created_at'])) ?>
                                                    <div class="text-muted small"><?= date('h:i A', strtotime($row['created_at'])) ?></div>
                                                </td>
                                                <td class="action-buttons">
                                                    <div class="d-flex gap-2">
                                                        <?php if ($row['verified'] === 'yes'): ?>
                                                            <a href="?verify=no&id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">
                                                                <i class="bi bi-x-circle"></i> Unverify
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="?verify=yes&id=<?= $row['id'] ?>" class="btn btn-sm btn-success">
                                                                <i class="bi bi-check-circle"></i> Verify
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="?delete=1&id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this provider? This action cannot be undone.');">
                                                            <i class="bi bi-trash"></i> Delete
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                                <nav class="d-flex justify-content-center mt-4">
                                    <ul class="pagination">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>" aria-label="Previous">
                                                    <span aria-hidden="true">&laquo;</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $total_pages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>" aria-label="Next">
                                                    <span aria-hidden="true">&raquo;</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="empty-state py-5">
                                <i class="bi bi-people"></i>
                                <h3 class="h5 mt-3">No Service Providers Found</h3>
                                <p class="text-muted"><?= empty($search) ? 'There are currently no registered service providers.' : 'No providers match your search criteria.' ?></p>
                                <?php if (!empty($search)): ?>
                                    <a href="admin_providers.php" class="btn btn-primary mt-3">
                                        <i class="bi bi-arrow-left"></i> Clear Search
                                    </a>
                                <?php else: ?>
                                    <a href="add_provider.php" class="btn btn-primary mt-3">
                                        <i class="bi bi-plus-lg"></i> Add New Provider
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php if (isset($flash_message)): ?>
        <div class="flash-message alert alert-<?= $flash_message['type'] ?> alert-dismissible fade show" role="alert">
            <i class="bi <?= $flash_message['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i>
            <?= $flash_message['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        
        <script>
            // Remove the flash message after animation completes
            setTimeout(() => {
                document.querySelector('.flash-message').remove();
            }, 3500);
        </script>
    <?php endif; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add loading indicators to buttons when clicked
        document.querySelectorAll('a[href^="?verify"], a[href^="?delete"]').forEach(link => {
            link.addEventListener('click', function(e) {
                if (this.getAttribute('onclick') {
                    if (!confirm(this.getAttribute('onclick').replace('return confirm(', '').replace(');', '').replace(/'/g, ''))) {
                        e.preventDefault();
                        return;
                    }
                }
                
                const originalContent = this.innerHTML;
                this.innerHTML = `<span class="loading"></span> Processing...`;
                this.classList.add('disabled');
                
                setTimeout(() => {
                    this.innerHTML = originalContent;
                    this.classList.remove('disabled');
                }, 3000);
            });
        });
        
        // Auto-submit search form when typing stops
        let searchTimer;
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    this.form.submit();
                }, 800);
            });
        }
    </script>
</body>
</html>